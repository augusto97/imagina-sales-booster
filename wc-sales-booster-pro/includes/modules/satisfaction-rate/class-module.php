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

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'formula'           => 'percentage_4plus',
            'message'           => __( '{rate}% buyer satisfaction', 'wsb-pro' ),
            'min_reviews'       => 3,
            'show_bar'          => true,
            'show_review_count' => true,
            'count_text'        => __( 'Based on {count} reviews', 'wsb-pro' ),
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

        $product_id   = $product->get_id();
        $review_count = $product->get_review_count();

        // Try real data first.
        $rate = null;
        if ( $review_count >= absint( $s['min_reviews'] ) ) {
            $rate = $this->calculate_rate( $product_id, $s['formula'] );
        }

        // Preview mode: use configured values when no real data.
        if ( null === $rate ) {
            if ( $s['preview_mode'] ) {
                $rate         = absint( $s['preview_rate'] );
                $review_count = absint( $s['preview_count'] );
            } else {
                return;
            }
        }

        $message    = str_replace( '{rate}', $rate, $s['message'] );
        $count_text = str_replace( '{count}', $review_count, $s['count_text'] );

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
             style="<?php echo $css; ?>"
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

    public function get_ajax_data( $product ): array {
        return array( 'rate' => $this->calculate_rate( $product->get_id(), 'percentage_4plus' ) );
    }

    public function is_critical(): bool {
        return true;
    }

    private function calculate_rate( int $product_id, string $formula ): ?int {
        // Keyed by formula too: both are cached independently. Cleared when the
        // product's review count changes (see WSB_Cron_Manager).
        $cache_key = 'wsb_satisfaction_' . $product_id . '_' . ( 'average_converted' === $formula ? 'avg' : 'pct' );
        $cached    = get_transient( $cache_key );
        if ( false !== $cached ) {
            return (int) $cached;
        }

        global $wpdb;

        if ( 'average_converted' === $formula ) {
            $avg = $wpdb->get_var( $wpdb->prepare(
                "SELECT AVG(CAST(cm.meta_value AS DECIMAL(3,2)))
                 FROM {$wpdb->comments} c
                 INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id AND cm.meta_key = 'rating'
                 WHERE c.comment_post_ID = %d AND c.comment_approved = '1' AND c.comment_type = 'review'",
                $product_id
            ) );
            $rate = null !== $avg ? (int) round( ( (float) $avg / 5 ) * 100 ) : null;
        } else {
            $row = $wpdb->get_row( $wpdb->prepare(
                "SELECT COUNT(*) AS total, SUM(CASE WHEN cm.meta_value >= 4 THEN 1 ELSE 0 END) AS positive
                 FROM {$wpdb->comments} c
                 INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id AND cm.meta_key = 'rating'
                 WHERE c.comment_post_ID = %d AND c.comment_approved = '1' AND c.comment_type = 'review'",
                $product_id
            ) );
            $rate = ( $row && (int) $row->total > 0 ) ? (int) round( ( (int) $row->positive / (int) $row->total ) * 100 ) : null;
        }

        if ( null !== $rate ) {
            set_transient( $cache_key, $rate, 6 * HOUR_IN_SECONDS );
        }

        return $rate;
    }
}
