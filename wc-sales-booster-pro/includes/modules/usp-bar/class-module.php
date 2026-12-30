<?php
/**
 * USP Bar Module
 *
 * Horizontal strip of 3-4 key benefits with icons.
 * Supports merge tags: {rating}, {stock}, {sold_count}.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Usp_Bar {

    const MODULE_ID = 'usp_bar';

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'texts_ok'         => false,
            'items_count'      => 4,
            'item1_icon'       => 'truck',
            'item1_text'       => __( 'Free shipping over {free_shipping_min}', 'wsb-pro' ),
            'item2_icon'       => 'return',
            'item2_text'       => __( 'Easy returns', 'wsb-pro' ),
            'item3_icon'       => 'star',
            'item3_text'       => __( '{rating}/5 Stars', 'wsb-pro' ),
            'item4_icon'       => 'lock',
            'item4_text'       => __( 'Secure Payment', 'wsb-pro' ),
            'separator'        => 'pipe',
            'layout'           => 'horizontal',
            'size'             => 'medium',
            'mobile'           => 'grid',
            'width'            => 'full',
            'margin_top'       => 12,
            'margin_bottom'    => 12,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'        => 'bordered',
            'bg_color'     => '#FFFFFF',
            'text_color'   => '#111827',
            'icon_color'   => WSB_UI::accent(),
            'sep_color'    => '#E5E7EB',
            'border_color' => '#E5E7EB',
            'border_radius' => WSB_UI::radius(),
            'icon_size'    => 18,
        ) );

        $items = $this->build_items( $product, $s );

        if ( empty( $items ) ) return;

        $style  = sanitize_html_class( $d['style'] );
        $mobile = in_array( $s['mobile'], array( 'grid', 'scroll', 'list' ), true ) ? $s['mobile'] : 'grid';
        $n      = count( $items );
        $css    = WSB_UI::vars( 'wsb-usp', array(
            'bg'      => $d['bg_color'],
            'text'    => $d['text_color'],
            'icon'    => $d['icon_color'],
            'sep'     => $d['sep_color'],
            'border'  => $d['border_color'],
            'on-icon' => sanitize_hex_color( $d['icon_color'] ) ? WSB_UI::on( $d['icon_color'] ) : '',
        ) ) . sprintf(
            '--wsb-usp-n:%d;--wsb-usp-radius:%dpx;--wsb-usp-size:%dpx;margin-top:%dpx;margin-bottom:%dpx;',
            $n, absint( $d['border_radius'] ), max( 12, absint( $d['icon_size'] ) ), absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
        );

        $classes = array(
            'wsb-usp', 'wsb-usp--' . $style, 'wsb-usp--' . sanitize_html_class( $s['layout'] ), 'wsb-usp--sep-' . sanitize_html_class( $s['separator'] ),
            'wsb-usp--size-' . sanitize_html_class( $s['size'] ), 'wsb-usp--n' . $n, 'wsb-usp--m-' . $mobile,
        );
        if ( 'full' !== $s['width'] ) $classes[] = 'wsb-usp--fit';

        ?>
        <div class="wsb-usp-wrap">
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="usp_bar"
             data-wsb-usp-bar
             style="<?php echo esc_attr( $css ); ?>"
             role="list"
             aria-label="<?php esc_attr_e( 'Product benefits', 'wsb-pro' ); ?>">
            <?php foreach ( $items as $item ) : ?>
                <div class="wsb-usp__item" role="listitem">
                    <?php $icon = self::render_icon( (string) $item['icon'] ); ?>
                    <?php if ( $icon ) : ?><span class="wsb-usp__icon" aria-hidden="true"><?php echo $icon; // phpcs:ignore -- escaped in render_icon(). ?></span><?php endif; ?>
                    <span class="wsb-usp__text"><?php echo esc_html( $item['text'] ); ?></span>
                </div>
            <?php endforeach; ?>
        </div>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) {
        return array(
            'rating'     => $product->get_average_rating(),
            'stock'      => $product->get_stock_quantity(),
            'sold_count' => $product->get_total_sales(),
        );
    }

    public function is_critical() {
        return true;
    }

    /** Items to show (text + icon), merge tags filled; none for empty ones. */
    private function build_items( $product, array $s ): array {
            // Promises made in the store's name: not shown until confirmed.
            if ( ! $s['texts_ok'] ) return array();
            $count = min( 4, max( 2, absint( $s['items_count'] ) ) );
            $merge_tags = $this->build_merge_tags( $product );
            $items = array();

            for ( $i = 1; $i <= $count; $i++ ) {
                $text = trim( (string) ( $s[ "item{$i}_text" ] ?? '' ) );
                if ( '' === $text ) continue;
                // An item built on a merge tag with no real value is left out
                // ("0.0/5 stars" with no reviews, "0 sold", no free shipping...).
                foreach ( $merge_tags as $tag => $value ) {
                    if ( false !== strpos( $text, $tag ) && null === $value ) continue 2;
                }
                // Never claim an encrypted checkout on a site served over http.
                if ( ! is_ssl() && preg_match( '/\b(ssl|encrypt|cifrad)/i', $text ) ) continue;
                $text = strtr( $text, array_filter( $merge_tags, 'is_string' ) );
                $items[] = array(
                    'icon' => $s[ "item{$i}_icon" ] ?? '',
                    'text' => $text,
                );
            }
        return $items;
    }

    public function has_content( $product, array $config ): bool {
        return (bool) $this->build_items( $product, $this->settings( $config ) );
    }

    /** Merge tag values; null = no real value (the item is not shown). */
    private function build_merge_tags( $product ) {
        $rating  = (float) $product->get_average_rating();
        $reviews = (int) $product->get_review_count();
        $stock   = $product->managing_stock() && $product->is_in_stock() ? (int) $product->get_stock_quantity() : 0;
        $sold    = (int) $product->get_total_sales();

        // Shopper's free-shipping minimum (cached; shared with the Guarantee Box).
        require_once WSB_PLUGIN_DIR . 'includes/modules/guarantee-box/class-module.php';
        $fs  = WSB_Module_Guarantee_Box::free_shipping_min();
        $min = null !== $fs && $fs > 0 ? html_entity_decode( wp_strip_all_tags( wc_price( $fs ) ), ENT_QUOTES, 'UTF-8' ) : null;

        return array(
            '{rating}'            => $reviews > 0 && $rating > 0 ? number_format_i18n( $rating, 1 ) : null,
            '{review_count}'      => $reviews > 0 ? number_format_i18n( $reviews ) : null,
            '{stock}'             => $stock > 0 ? number_format_i18n( $stock ) : null,
            '{sold_count}'        => $sold > 0 ? number_format_i18n( $sold ) : null,
            '{free_shipping_min}' => $min,
        );
    }

    /** An icon of the set; anything else saved by hand (an emoji) as text. */
    private static function render_icon( string $icon ): string {
        return WSB_UI::icon( $icon ) ?: ( preg_match( '/^[\w-]*$/', $icon ) ? '' : esc_html( $icon ) );
    }
}
