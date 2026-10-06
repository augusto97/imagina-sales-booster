<?php
/**
 * Sales Counter Module
 *
 * Shows "1,247 people already bought this" using WooCommerce total_sales.
 * Reads settings from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Sales_Counter {

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'message'       => __( '{count} customers bought this product', 'wsb-pro' ),
            'message_one'   => __( '1 customer bought this product', 'wsb-pro' ),
            'format'        => 'friendly',
            // orders = distinct orders (customers) · units = WooCommerce total_sales
            'count_basis'   => 'orders',
            'base_offset'   => 0,
            'min_to_show'   => 1,
            'icon'          => 'check',
            'show_icon'     => true,
            'size'          => 'medium',
            'width'         => 'auto',
            'margin_top'    => 6,
            'margin_bottom' => 6,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'text_color'    => '#166534',
            'icon_color'    => '#22C55E',
            'bg_color'      => '#F0FDF4',
            'border'        => 'none',
            'border_color'  => '#BBF7D0',
            'border_radius' => '6',
            'font_size'     => '13',
            'font_weight'   => '600',
            'padding'       => '6px 10px',
        ) );

        $real = 'units' === $s['count_basis'] ? (int) $product->get_total_sales() : self::order_count( $product->get_id() );

        /**
         * Filter the real sales figure (before any configured offset).
         * Used by the admin preview to show a sample figure.
         *
         * @param int        $real    Orders or units sold.
         * @param WC_Product $product Product.
         */
        $real  = (int) apply_filters( 'wsb/sales_counter/count', $real, $product );
        $total = $real + absint( $s['base_offset'] );
        if ( $total < absint( $s['min_to_show'] ) ) {
            return;
        }

        $formatted = $this->format_count( $total, $s['format'] );
        $message   = 1 === $total && '' !== trim( (string) $s['message_one'] )
            ? str_replace( '{count}', '1', $s['message_one'] )
            : str_replace( '{count}', $formatted, $s['message'] );

        $icons = array(
            'check'  => '✅',
            'bag'    => '🛍️',
            'people' => '👥',
            'star'   => '⭐',
            'fire'   => '🔥',
        );
        $icon = ( $s['show_icon'] ?? true ) ? ( $icons[ $s['icon'] ] ?? '' ) : '';

        $size_class = 'wsb-sales-counter--size-' . sanitize_html_class( $s['size'] );
        $width_css  = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );
        $border_css = 'none' !== $d['border'] ? '1px ' . esc_attr( $d['border'] ) . ' ' . esc_attr( $d['border_color'] ) : 'none';

        $css = sprintf(
            '--wsb-slc-text:%s;--wsb-slc-icon:%s;--wsb-slc-bg:%s;font-size:%spx;font-weight:%s;border:%s;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['text_color'] ),
            esc_attr( $d['icon_color'] ),
            esc_attr( $d['bg_color'] ),
            absint( $d['font_size'] ),
            esc_attr( $d['font_weight'] ),
            $border_css,
            absint( $d['border_radius'] ),
            esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css
        );

        ?>
        <div class="wsb-sales-counter <?php echo esc_attr( $size_class ); ?>"
             data-wsb-module="sales_counter"
             style="<?php echo esc_attr( $css ); ?>"
             role="status">

            <?php if ( ! empty( $icon ) ) : ?>
            <span class="wsb-sales-counter__icon" aria-hidden="true"><?php echo $icon; ?></span>
            <?php endif; ?>

            <span class="wsb-sales-counter__text"><?php echo esc_html( $message ); ?></span>
        </div>
        <?php
    }

    public function has_content( $product, array $config ): bool {
        $s    = $this->settings( $config );
        $real = 'units' === $s['count_basis'] ? (int) $product->get_total_sales() : self::order_count( $product->get_id() );
        $real = (int) apply_filters( 'wsb/sales_counter/count', $real, $product );
        return $real + absint( $s['base_offset'] ) >= absint( $s['min_to_show'] );
    }

    public function get_ajax_data( $product ): array {
        return array( 'count' => (int) $product->get_total_sales() );
    }

    public function is_critical(): bool {
        return true;
    }

    /**
     * Distinct completed/processing orders containing the product (its
     * variations included). One indexed query on WooCommerce's order lookup
     * table, cached 6 hours; falls back to total_sales without that table.
     */
    public static function order_count( int $product_id ): int {
        global $wpdb;
        $key    = 'wsb_slc_' . $product_id;
        $cached = get_transient( $key );
        if ( false !== $cached ) {
            return (int) $cached;
        }

        $lookup = $wpdb->prefix . 'wc_order_product_lookup';
        $stats  = $wpdb->prefix . 'wc_order_stats';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup ) ) === $lookup ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $count = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT COUNT(DISTINCT l.order_id)
                 FROM {$lookup} l
                 INNER JOIN {$stats} st ON st.order_id = l.order_id
                 WHERE l.product_id = %d AND st.status IN ('wc-completed','wc-processing')",
                $product_id
            ) );
        } else {
            $p     = wc_get_product( $product_id );
            $count = $p ? (int) $p->get_total_sales() : 0;
        }

        set_transient( $key, $count, 6 * HOUR_IN_SECONDS );
        return $count;
    }

    /**
     * Never rounds up: a shop with 247 sales does not claim "250+".
     */
    private function format_count( int $count, string $format ): string {
        if ( 'rounded' === $format ) {
            if ( $count >= 1000000 ) return number_format_i18n( floor( $count / 100000 ) / 10, 1 ) . 'M';
            if ( $count >= 1000 ) return number_format_i18n( floor( $count / 100 ) / 10, 1 ) . 'K';
            if ( $count >= 100 ) return number_format_i18n( (int) floor( $count / 10 ) * 10 ) . '+';
            return (string) $count;
        }
        if ( 'friendly' === $format ) {
            return number_format_i18n( $count ); // 1,247 / 1.247 per the site language
        }
        return (string) $count;
    }
}
