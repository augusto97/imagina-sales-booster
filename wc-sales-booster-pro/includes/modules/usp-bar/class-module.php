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

    private $icon_map = array(
        'local_shipping' => '<path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9 1.96 2.5H17V9.5h2.5zM18 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>',
        'replay'         => '<path d="M12 5V1L7 6l5 5V7c3.31 0 6 2.69 6 6s-2.69 6-6 6-6-2.69-6-6H4c0 4.42 3.58 8 8 8s8-3.58 8-8-3.58-8-8-8z"/>',
        'star'           => '<path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>',
        'lock'           => '<path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1s3.1 1.39 3.1 3.1v2z"/>',
        'shield'         => '<path d="M12 1 3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/>',
        'verified'       => '<path d="m23 12-2.44-2.79.34-3.69-3.61-.82-1.89-3.2L12 2.96 8.6 1.5 6.71 4.69 3.1 5.5l.34 3.7L1 12l2.44 2.79-.34 3.7 3.61.82L8.6 22.5 12 21.04l3.4 1.46 1.89-3.19 3.61-.82-.34-3.69L23 12zm-12.91 4.72-3.8-3.8 1.48-1.48 2.32 2.33 5.85-5.87 1.48 1.48-7.33 7.34z"/>',
        'thumb_up'       => '<path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.59 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/>',
        'schedule'       => '<path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/>',
        'support_agent'  => '<path d="M21 12.22C21 6.73 16.74 3 12 3c-4.69 0-9 3.65-9 9.28-.6.34-1 .98-1 1.72v2c0 1.1.9 2 2 2h1v-6.1c0-3.87 3.13-7 7-7s7 3.13 7 7V19h-8v2h8c1.1 0 2-.9 2-2v-1.22c.59-.31 1-.92 1-1.64v-2.3c0-.7-.41-1.31-1-1.62z"/><circle cx="9" cy="13" r="1"/><circle cx="15" cy="13" r="1"/><path d="M18 11.03A6.04 6.04 0 0 0 12.05 6c-3.03 0-6.29 2.51-6.03 6.45a8.08 8.08 0 0 0 4.86-5.89c1.31 2.63 4 4.44 7.12 4.47z"/>',
        'headset_mic'    => '<path d="M12 1c-4.97 0-9 4.03-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7c0-4.97-4.03-9-9-9z"/>',
        'heart'          => '<path d="M12 21.35l-1.45-1.32C5.4 15.36 2 12.28 2 8.5 2 5.42 4.42 3 7.5 3c1.74 0 3.41.81 4.5 2.09C13.09 3.81 14.76 3 16.5 3 19.58 3 22 5.42 22 8.5c0 3.78-3.4 6.86-8.55 11.54L12 21.35z"/>',
        'award'          => '<path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15-5-5 1.41-1.41L10 14.17l7.59-7.59L19 8l-9 9z"/>',
        'gift'           => '<path d="M20 6h-2.18c.11-.31.18-.65.18-1a2.996 2.996 0 0 0-5.5-1.65l-.5.67-.5-.68C10.96 2.54 10.05 2 9 2 7.34 2 6 3.34 6 5c0 .35.07.69.18 1H4c-1.11 0-1.99.89-1.99 2L2 19c0 1.11.89 2 2 2h16c1.11 0 2-.89 2-2V8c0-1.11-.89-2-2-2zm-5-2c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zM9 4c.55 0 1 .45 1 1s-.45 1-1 1-1-.45-1-1 .45-1 1-1zm11 15H4v-2h16v2zm0-5H4V8h5.08L7 10.83 8.62 12 12 7.4l3.38 4.6L17 10.83 14.92 8H20v6z"/>',
    );

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'items_count'      => 4,
            'item1_icon'       => 'local_shipping',
            'item1_text'       => __( 'Free shipping over {free_shipping_min}', 'wsb-pro' ),
            'item2_icon'       => 'replay',
            'item2_text'       => __( 'Easy returns', 'wsb-pro' ),
            'item3_icon'       => 'star',
            'item3_text'       => __( '{rating}/5 Stars', 'wsb-pro' ),
            'item4_icon'       => 'lock',
            'item4_text'       => __( 'Secure Payment', 'wsb-pro' ),
            'separator'        => 'pipe',
            'layout'           => 'horizontal',
            'size'             => 'medium',
            'width'            => 'auto',
            'margin_top'       => 10,
            'margin_bottom'    => 10,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'        => 'bordered',
            'bg_color'     => '#F9FAFB',
            'text_color'   => '#374151',
            'icon_color'   => '#4F46E5',
            'sep_color'    => '#D1D5DB',
            'border_color' => '#E5E7EB',
            'border_radius' => '6',
        ) );

        $items = $this->build_items( $product, $s );

        if ( empty( $items ) ) return;

        $style      = sanitize_html_class( $d['style'] );
        $layout     = sanitize_html_class( $s['layout'] );
        $sep        = sanitize_html_class( $s['separator'] );
        $size_class = 'wsb-usp--size-' . sanitize_html_class( $s['size'] );
        $width_css  = 'full' === $s['width'] ? '' : 'width:fit-content;max-width:100%;';

        $css = sprintf(
            '--wsb-usp-bg:%s;--wsb-usp-text:%s;--wsb-usp-icon:%s;--wsb-usp-sep:%s;--wsb-usp-border:%s;--wsb-usp-radius:%spx;margin-top:%dpx;margin-bottom:%dpx;%s',
            $d['bg_color'],
            $d['text_color'],
            $d['icon_color'],
            $d['sep_color'],
            $d['border_color'],
            (int) $d['border_radius'],
            (int) $s['margin_top'],
            (int) $s['margin_bottom'],
            $width_css
        );

        $classes = array( 'wsb-usp', 'wsb-usp--' . $style, 'wsb-usp--' . $layout, 'wsb-usp--sep-' . $sep, $size_class, 'wsb-usp--n' . count( $items ) );

        ?>
        <div class="wsb-usp-wrap">
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="usp_bar"
             data-wsb-usp-bar
             style="<?php echo esc_attr( $css ); ?>"
             role="list"
             aria-label="<?php esc_attr_e( 'Product benefits', 'wsb-pro' ); ?>">

            <?php foreach ( $items as $idx => $item ) : ?>
                <div class="wsb-usp__item" role="listitem">
                    <?php if ( ! empty( $item['icon'] ) ) : ?>
                        <span class="wsb-usp__icon" aria-hidden="true">
                            <?php echo $this->render_icon( $item['icon'] ); // phpcs:ignore ?>
                        </span>
                    <?php endif; ?>
                    <span class="wsb-usp__text"><?php echo esc_html( $item['text'] ); ?></span>
                </div>
                <?php if ( 'none' !== $s['separator'] && $idx < count( $items ) - 1 ) : ?>
                    <span class="wsb-usp__sep" aria-hidden="true"></span>
                <?php endif; ?>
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

    /**
     * Merge tag values; null = no real value (the item is not shown).
     */
    /** Items to show (text + icon), merge tags filled; none for empty ones. */
    private function build_items( $product, array $s ): array {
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

    private function render_icon( $icon ) {
        if ( isset( $this->icon_map[ $icon ] ) ) {
            return '<svg class="wsb-usp__svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24" aria-hidden="true">' . $this->icon_map[ $icon ] . '</svg>';
        }
        return esc_html( $icon );
    }
}
