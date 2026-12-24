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
            // customers = distinct buyers · orders = distinct orders · units = units sold
            'count_basis'   => 'customers',
            'period'        => 'all',
            'base_offset'   => 0,
            'min_to_show'   => 1,
            'icon'          => 'bag',
            'show_icon'     => true,
            'size'          => 'medium',
            'width'         => 'auto',
            'margin_top'    => 12,
            'margin_bottom' => 12,
        ) );
    }

    public function render( $product, array $config ): void {
        $s     = $this->settings( $config );
        $style = self::style( (array) ( $config['design'] ?? array() ) );
        $d     = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'line',
            'text_color'    => '#374151',
            'number_color'  => '#111827',
            'icon_color'    => '#5B6270',
            'bg_color'      => '#F6F7F8',
            'font_size'     => '14',
            'font_weight'   => '400',
            'border'        => 'none',
            'border_color'  => '#E5E7EB',
            'border_radius' => WSB_UI::radius(),
            'padding'       => '6px 10px',
        ) );

        $total = $this->total( $product, $s );
        if ( $total < absint( $s['min_to_show'] ) ) {
            return;
        }

        $message = 1 === $total && '' !== trim( (string) $s['message_one'] )
            ? self::markup( (string) $s['message_one'], '1' )
            : self::markup( (string) $s['message'], $this->format_count( $total, $s['format'] ) );

        $icon = $s['show_icon'] ? ( WSB_UI::icon( (string) $s['icon'] ) ?: WSB_UI::icon( 'bag' ) ) : '';
        ?>
        <div class="wsb-sales-counter wsb-sales-counter--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="sales_counter"
             style="<?php echo esc_attr( self::css( $s, $d, $style ) ); ?>"
             role="status">
            <?php if ( $icon ) : ?>
            <span class="wsb-sales-counter__icon" aria-hidden="true"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput -- own SVG ?></span>
            <?php endif; ?>
            <span class="wsb-sales-counter__text"><?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in markup() ?></span>
        </div>
        <?php
    }

    /** The message, escaped, with its figure emphasised. */
    private static function markup( string $message, string $count ): string {
        $tag = '<strong class="wsb-sales-counter__num">';
        return false !== strpos( $message, '{count}' )
            ? str_replace( '{count}', $tag . esc_html( $count ) . '</strong>', esc_html( $message ) )
            : (string) preg_replace( '/^\d+/', $tag . '$0</strong>', esc_html( $message ) );
    }

    /** Box, colours and type of the line, as inline CSS (escaped by the caller). */
    private static function css( array $s, array $d, string $style ): string {
        $size = array( 'small' => -1, 'large' => 2 )[ $s['size'] ] ?? 0;
        $font = max( 10, absint( $d['font_size'] ) ?: 14 ) + $size;
        $css  = WSB_UI::vars( 'wsb-slc', array(
            'text'   => $d['text_color'],
            'number' => $d['number_color'],
            'icon'   => $d['icon_color'],
            'bg'     => 'line' === $style ? '' : $d['bg_color'],
        ) )
            . sprintf(
                '--wsb-slc-ico:%dpx;font-size:%dpx;font-weight:%d;margin-top:%dpx;margin-bottom:%dpx;',
                18 + $size, $font, absint( $d['font_weight'] ) ?: 400, absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
            );
        if ( 'full' === $s['width'] ) {
            $css .= 'width:100%;';
        } elseif ( preg_match( '/^\d+px$/', (string) $s['width'] ) ) {
            $css .= 'max-width:' . $s['width'] . ';';
        }
        if ( 'line' !== $style ) {
            $pad  = trim( (string) $d['padding'] );
            $css .= 'padding:' . ( preg_match( '/^(\d+(\.\d+)?(px|em|rem)?\s*){1,4}$/', $pad ) ? $pad : '6px 10px' ) . ';'
                . 'border-radius:' . ( 'pill' === $style ? 22 : absint( $d['border_radius'] ) ) . 'px;';
            if ( in_array( $d['border'], array( 'solid', 'dashed' ), true ) ) {
                $css .= 'border:1px ' . $d['border'] . ' ' . ( sanitize_hex_color( $d['border_color'] ) ?: '#E5E7EB' ) . ';';
            }
        }
        return $css;
    }

    /**
     * Style of the block. Designs saved before the style setting existed:
     * a background or border means the box.
     */
    private static function style( array $design ): string {
        if ( in_array( $design['style'] ?? '', array( 'line', 'box', 'pill' ), true ) ) {
            return $design['style'];
        }
        $boxed = ! in_array( $design['bg_color'] ?? '', array( '', 'transparent' ), true ) || ! in_array( $design['border'] ?? '', array( '', 'none' ), true );
        return $boxed ? 'box' : 'line';
    }

    /** Figure shown: the real one, plus the configured offset. */
    private function total( $product, array $s ): int {
        $basis  = in_array( $s['count_basis'], array( 'customers', 'orders', 'units' ), true ) ? $s['count_basis'] : 'customers';
        $period = in_array( (string) $s['period'], array( '7', '30', '90', '365' ), true ) ? (int) $s['period'] : 0;
        $real   = 'units' === $basis && ! $period ? (int) $product->get_total_sales() : self::order_count( $product->get_id(), $basis, $period );

        /**
         * Filter the real sales figure (before any configured offset).
         * Used by the admin preview to show a sample figure.
         *
         * @param int        $real    Customers, orders or units sold.
         * @param WC_Product $product Product.
         */
        return (int) apply_filters( 'wsb/sales_counter/count', $real, $product ) + absint( $s['base_offset'] );
    }

    public function has_content( $product, array $config ): bool {
        $s = $this->settings( $config );
        return $this->total( $product, $s ) >= absint( $s['min_to_show'] );
    }

    public function get_ajax_data( $product ): array {
        return array( 'count' => (int) $product->get_total_sales() );
    }

    public function is_critical(): bool {
        return true;
    }

    /**
     * Distinct buyers or orders, or units, of the completed/processing orders
     * containing the product (its variations included). One indexed query on
     * WooCommerce's order lookup table, cached 6 hours (one transient per
     * product, emptied when an order changes); falls back to total_sales
     * without that table — or to nothing when a period is asked for.
     *
     * @param int    $product_id Product.
     * @param string $basis      customers|orders|units.
     * @param int    $days       Last N days; 0 = always.
     */
    public static function order_count( int $product_id, string $basis = 'orders', int $days = 0 ): int {
        global $wpdb;
        $key    = 'wsb_slc_' . $product_id;
        $which  = $basis . ':' . $days;
        $cached = get_transient( $key );
        $cached = is_array( $cached ) ? $cached : array();
        if ( isset( $cached[ $which ] ) ) {
            return (int) $cached[ $which ];
        }

        $lookup = $wpdb->prefix . 'wc_order_product_lookup';
        $stats  = $wpdb->prefix . 'wc_order_stats';
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup ) ) === $lookup ) {
            // An order without a known customer counts as one buyer.
            $what = array(
                'customers' => 'COUNT(DISTINCT COALESCE(NULLIF(st.customer_id, 0), -1 * CAST(l.order_id AS SIGNED)))',
                'units'     => 'SUM(l.product_qty)',
            )[ $basis ] ?? 'COUNT(DISTINCT l.order_id)';
            $since = $days ? $wpdb->prepare( ' AND l.date_created >= %s', gmdate( 'Y-m-d H:i:s', time() + (int) ( (float) get_option( 'gmt_offset' ) * HOUR_IN_SECONDS ) - $days * DAY_IN_SECONDS ) ) : '';
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $count = (int) $wpdb->get_var( $wpdb->prepare(
                "SELECT {$what}
                 FROM {$lookup} l
                 INNER JOIN {$stats} st ON st.order_id = l.order_id
                 WHERE l.product_id = %d AND st.status IN ('wc-completed','wc-processing')",
                $product_id
            ) . $since );
        } else {
            $p     = $days ? null : wc_get_product( $product_id );
            $count = $p ? (int) $p->get_total_sales() : 0;
        }

        $cached[ $which ] = $count;
        set_transient( $key, $cached, 6 * HOUR_IN_SECONDS );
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
