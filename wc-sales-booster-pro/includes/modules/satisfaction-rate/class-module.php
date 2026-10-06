<?php
/**
 * Satisfaction Rate Module
 *
 * Transforms reviews into "95% buyer satisfaction" with visual bar.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Satisfaction_Rate {

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'formula'           => 'percentage_4plus',
            'message'           => __( '{rate}% buyer satisfaction', 'wsb-pro' ),
            'min_reviews'       => 3,
            'show_bar'          => true,
            'show_review_count' => true,
            'count_text'        => __( 'Based on {count} reviews', 'wsb-pro' ),
            'count_text_one'    => __( 'Based on 1 review', 'wsb-pro' ),
            'show_icon'         => true,
            'icon'              => 'thumbsup',
            'size'              => 'medium',
            'width'             => 'auto',
            'margin_top'        => 8,
            'margin_bottom'     => 8,
            'preview_mode'      => false,
            'preview_rate'      => 95,
            'preview_count'     => 48,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'card',
            'bar_color'     => '#10B981',
            'text_color'    => '#065F46',
            'bg_color'      => '#ECFDF5',
            'bar_bg_color'  => '#D1FAE5',
            'count_color'   => '#6B7280',
            'bar_height'    => '6',
            'border'        => 'none',
            'border_color'  => '#A7F3D0',
            'border_radius' => '8',
            'font_size'     => '14',
            'font_weight'   => '600',
            'padding'       => '10px 14px',
        ) );

        $product_id = $product->get_id();

        // Rate and count from the same set: approved reviews with a rating.
        $stats        = $this->calculate( $product_id, $s['formula'] );
        $rate         = $stats['rate'];
        $review_count = $stats['total'];
        if ( null !== $rate && $review_count < max( 1, absint( $s['min_reviews'] ) ) ) {
            $rate = null;
        }

        /**
         * Whether sample values may stand in for missing reviews. Only the
         * admin preview turns this on: shoppers never see invented figures.
         *
         * @param bool $sample Default false.
         */
        if ( null === $rate ) {
            if ( apply_filters( 'wsb/satisfaction_rate/sample', false ) ) {
                $rate         = min( 100, absint( $s['preview_rate'] ) );
                $review_count = absint( $s['preview_count'] );
            } else {
                return;
            }
        }

        $message    = str_replace( '{rate}', $rate, $s['message'] );
        $count_text = 1 === $review_count && '' !== trim( (string) $s['count_text_one'] )
            ? $s['count_text_one']
            : str_replace( '{count}', number_format_i18n( $review_count ), $s['count_text'] );

        // Icons.
        $icons = array(
            'thumbsup' => '👍',
            'check'    => '✅',
            'star'     => '⭐',
            'heart'    => '❤️',
        );
        $icon = ( $s['show_icon'] ?? true ) ? ( $icons[ $s['icon'] ] ?? '👍' ) : '';

        $size_class  = 'wsb-satisfaction-rate--size-' . sanitize_html_class( $s['size'] );
        $style_class = 'wsb-satisfaction-rate--style-' . sanitize_html_class( $d['style'] ?? 'card' );
        $width_css   = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );
        $border_css = 'none' !== $d['border'] ? '1px ' . esc_attr( $d['border'] ) . ' ' . esc_attr( $d['border_color'] ) : 'none';

        $css = sprintf(
            '--wsb-sr-text:%s;--wsb-sr-bg:%s;--wsb-sr-bar:%s;--wsb-sr-bar-bg:%s;--wsb-sr-count:%s;--wsb-sr-height:%spx;font-size:%spx;font-weight:%s;border:%s;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['text_color'] ),
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['bar_color'] ),
            esc_attr( $d['bar_bg_color'] ),
            esc_attr( $d['count_color'] ),
            absint( $d['bar_height'] ),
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
        <div class="wsb-satisfaction-rate <?php echo esc_attr( $size_class . ' ' . $style_class ); ?>"
             data-wsb-module="satisfaction_rate"
             style="<?php echo esc_attr( $css ); ?>"
             role="status">

            <div class="wsb-satisfaction-rate__header">
                <?php if ( ! empty( $icon ) ) : ?>
                <span class="wsb-satisfaction-rate__icon" aria-hidden="true"><?php echo $icon; ?></span>
                <?php endif; ?>
                <span class="wsb-satisfaction-rate__value"><?php echo esc_html( $message ); ?></span>
            </div>

            <?php if ( $s['show_bar'] ) : ?>
            <div class="wsb-satisfaction-rate__bar">
                <div class="wsb-satisfaction-rate__fill" style="width:<?php echo esc_attr( $rate ); ?>%;"></div>
            </div>
            <?php endif; ?>

            <?php if ( $s['show_review_count'] ) : ?>
            <span class="wsb-satisfaction-rate__count"><?php echo esc_html( $count_text ); ?></span>
            <?php endif; ?>
        </div>
        <?php
    }

    /** Enough real reviews to show a rate. */
    public function has_content( $product, array $config ): bool {
        $s     = $this->settings( $config );
        $stats = $this->calculate( $product->get_id(), $s['formula'] );
        return null !== $stats['rate'] && $stats['total'] >= max( 1, absint( $s['min_reviews'] ) );
    }

    public function get_ajax_data( $product ): array {
        return $this->calculate( $product->get_id(), 'percentage_4plus' );
    }

    public function is_critical(): bool {
        return true;
    }

    /**
     * Satisfaction rate and the number of rated reviews behind it.
     *
     * @return array{rate: ?int, total: int}
     */
    private function calculate( int $product_id, string $formula ): array {
        // Keyed by formula; cleared when the product's reviews change
        // (wp_update_comment_count, see WSB_Cron_Manager).
        $cache_key = 'wsb_satisfaction_' . $product_id . '_' . ( 'average_converted' === $formula ? 'avg' : 'pct' );
        $cached    = get_transient( $cache_key );
        if ( is_array( $cached ) && array_key_exists( 'rate', $cached ) ) {
            return $cached;
        }

        global $wpdb;
        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        $row = $wpdb->get_row( $wpdb->prepare(
            "SELECT COUNT(*) AS total,
                    SUM(CASE WHEN CAST(cm.meta_value AS UNSIGNED) >= 4 THEN 1 ELSE 0 END) AS positive,
                    AVG(CAST(cm.meta_value AS DECIMAL(3,2))) AS average
             FROM {$wpdb->comments} c
             INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id AND cm.meta_key = 'rating'
             WHERE c.comment_post_ID = %d AND c.comment_approved = '1' AND c.comment_type = 'review'
               AND CAST(cm.meta_value AS UNSIGNED) BETWEEN 1 AND 5",
            $product_id
        ) );

        $total = $row ? (int) $row->total : 0;
        $rate  = null;
        if ( $total > 0 ) {
            $rate = 'average_converted' === $formula
                ? (int) round( (float) $row->average / 5 * 100 )
                : (int) round( (int) $row->positive / $total * 100 );
        }

        $out = array( 'rate' => $rate, 'total' => $total );
        set_transient( $cache_key, $out, 6 * HOUR_IN_SECONDS );
        return $out;
    }
}
