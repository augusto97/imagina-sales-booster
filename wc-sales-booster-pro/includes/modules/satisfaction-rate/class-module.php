<?php
/**
 * Satisfaction Rate Module
 *
 * Turns the reviews into "95% buyer satisfaction", with a thin bar and a
 * link to the reviews behind it.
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
            'link_reviews'      => true,
            'min_rate'          => 0,
            'show_icon'         => true,
            'icon'              => 'like',
            'size'              => 'medium',
            'width'             => 'auto',
            'margin_top'        => 12,
            'margin_bottom'     => 12,
            'preview_mode'      => false,
            'preview_rate'      => 95,
            'preview_count'     => 48,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'inline',
            'text_color'    => '#374151',
            'number_color'  => '#111827',
            'icon_color'    => '#0B7A4B',
            'bg_color'      => '#F6F7F8',
            'bar_color'     => '#0B7A4B',
            'bar_bg_color'  => '#E5E7EB',
            'count_color'   => '#5B6270',
            'bar_height'    => '4',
            'border'        => 'none',
            'border_color'  => '#E5E7EB',
            'border_radius' => WSB_UI::radius(),
            'font_size'     => '14',
            'font_weight'   => '400',
            'padding'       => '10px 14px',
        ) );

        $product_id = $product->get_id();

        // Rate and count from the same set: approved reviews with a rating.
        $stats        = $this->calculate( $product_id, $s['formula'] );
        $rate         = $stats['rate'];
        $review_count = $stats['total'];
        if ( null !== $rate && ( $review_count < max( 1, absint( $s['min_reviews'] ) ) || $rate < absint( $s['min_rate'] ) ) ) {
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

        $message = (string) preg_replace( '/\{rate\}(\s?%)?/', '<strong class="wsb-satisfaction-rate__num">' . (int) $rate . '$1</strong>', esc_html( $s['message'] ) );
        $count_text = 1 === $review_count && '' !== trim( (string) $s['count_text_one'] )
            ? $s['count_text_one']
            : str_replace( '{count}', number_format_i18n( $review_count ), $s['count_text'] );

        $icon  = $s['show_icon'] ? ( WSB_UI::icon( (string) $s['icon'] ) ?: WSB_UI::icon( 'like' ) ) : '';
        $style = in_array( $d['style'], array( 'inline', 'clean', 'card', 'bordered', 'pill' ), true ) ? $d['style'] : 'inline';
        $size  = array( 'small' => -1, 'large' => 2 )[ $s['size'] ] ?? 0;
        $boxed = in_array( $style, array( 'card', 'bordered', 'pill' ), true );

        $css = WSB_UI::vars( 'wsb-sr', array(
            'text'   => $d['text_color'],
            'number' => $d['number_color'],
            'icon'   => $d['icon_color'],
            'bg'     => $boxed ? ( 'bordered' === $style && ! isset( $config['design']['bg_color'] ) ? '#FFFFFF' : $d['bg_color'] ) : '',
            'bar'    => $d['bar_color'],
            'bar-bg' => $d['bar_bg_color'],
            'count'  => $d['count_color'],
        ) ) . sprintf(
            '--wsb-sr-height:%dpx;--wsb-sr-ico:%dpx;font-size:%dpx;font-weight:%d;margin-top:%dpx;margin-bottom:%dpx;',
            absint( $d['bar_height'] ) ?: 4, 18 + $size, max( 10, absint( $d['font_size'] ) ?: 14 ) + $size, absint( $d['font_weight'] ) ?: 400, absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
        );
        if ( 'full' === $s['width'] ) {
            $css .= 'width:100%;';
        } elseif ( preg_match( '/^\d+px$/', (string) $s['width'] ) ) {
            $css .= 'width:100%;max-width:' . $s['width'] . ';';
        }
        if ( $boxed ) {
            $pad  = trim( (string) $d['padding'] );
            $css .= 'border-radius:' . ( 'pill' === $style ? 22 : absint( $d['border_radius'] ) ) . 'px;';
            // The pill keeps its own slim padding unless one was chosen.
            if ( 'pill' !== $style || isset( $config['design']['padding'] ) ) {
                $css .= 'padding:' . ( preg_match( '/^(\d+(\.\d+)?(px|em|rem)?\s*){1,4}$/', $pad ) ? $pad : '10px 14px' ) . ';';
            }
            if ( 'solid' === $d['border'] || 'bordered' === $style ) {
                $css .= 'border:1px solid ' . ( sanitize_hex_color( $d['border_color'] ) ?: '#E5E7EB' ) . ';';
            }
        }

        ?>
        <div class="wsb-satisfaction-rate wsb-satisfaction-rate--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="satisfaction_rate"
             style="<?php echo esc_attr( $css ); ?>">
            <?php if ( $icon ) : ?>
            <span class="wsb-satisfaction-rate__icon" aria-hidden="true"><?php echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput -- own SVG ?></span>
            <?php endif; ?>
            <div class="wsb-satisfaction-rate__body">
                <span class="wsb-satisfaction-rate__value"><?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped above ?></span>
                <?php if ( ( $s['show_bar'] && 'pill' !== $style ) || $s['show_review_count'] ) : ?>
                <span class="wsb-satisfaction-rate__meta">
                <?php if ( $s['show_bar'] && 'pill' !== $style ) : ?>
                <span class="wsb-satisfaction-rate__bar" aria-hidden="true"><span class="wsb-satisfaction-rate__fill" style="width:<?php echo (int) $rate; ?>%"></span></span>
                <?php endif; ?>
                <?php if ( $s['show_review_count'] ) : ?>
                    <?php if ( $s['link_reviews'] ) : ?>
                <a class="wsb-satisfaction-rate__count" href="#reviews" data-wsb-sr-link><?php echo esc_html( $count_text ); ?></a>
                    <?php else : ?>
                <span class="wsb-satisfaction-rate__count"><?php echo esc_html( $count_text ); ?></span>
                    <?php endif; ?>
                <?php endif; ?>
                </span>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    /** Enough real reviews to show a rate. */
    public function has_content( $product, array $config ): bool {
        $s     = $this->settings( $config );
        $stats = $this->calculate( $product->get_id(), $s['formula'] );
        return null !== $stats['rate'] && $stats['total'] >= max( 1, absint( $s['min_reviews'] ) ) && $stats['rate'] >= absint( $s['min_rate'] );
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
