<?php
/**
 * Sticky Add to Cart Module
 *
 * Fixed bar that appears when user scrolls past the original add-to-cart button.
 * Platform-accurate styles: Amazon (top bar, dual pill buttons), Temu (bottom,
 * orange pill, discount badge), AliExpress (dual red buttons, outlined+filled),
 * MercadoLibre (blue + light-blue stacked-feel buttons).
 *
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Sticky_Add_To_Cart {

    const MODULE_ID = 'sticky_add_to_cart';

    /** Looks inspired by the large marketplaces; the first two use the colours chosen. */
    const PALETTES = array(
        'default'      => array(),
        'minimal'      => array(),
        'dark'         => array( 'bg_color' => '#111827', 'text_color' => '#F9FAFB', 'price_color' => '#FFFFFF', 'border_color' => '#2B3444', 'button_bg' => '#FFFFFF', 'button_text' => '#111827' ),
        'amazon'       => array( 'bg_color' => '#FFFFFF', 'text_color' => '#0F1111', 'price_color' => '#0F1111', 'border_color' => '#D5D9D9', 'button_bg' => '#FFD814', 'button_text' => '#0F1111', 'button_radius' => 24 ),
        'temu'         => array( 'bg_color' => '#FFFFFF', 'text_color' => '#222222', 'price_color' => '#C2410C', 'border_color' => '#F0E6E3', 'button_bg' => '#C2410C', 'button_text' => '#FFFFFF', 'button_radius' => 24 ),
        'aliexpress'   => array( 'bg_color' => '#FFFFFF', 'text_color' => '#191919', 'price_color' => '#C81E10', 'border_color' => '#E8E8E8', 'button_bg' => '#C81E10', 'button_text' => '#FFFFFF', 'button_radius' => 24 ),
        'mercadolibre' => array( 'bg_color' => '#FFFFFF', 'text_color' => '#333333', 'price_color' => '#333333', 'border_color' => '#E6E6E6', 'button_bg' => '#2968C8', 'button_text' => '#FFFFFF', 'button_radius' => 6 ),
    );

    /**
     * "Buy now" submits the real product form (so variations, quantity and
     * WooCommerce's validation all apply) with this flag; on success
     * WooCommerce is told to continue to checkout (or cart).
     */
    public static function register_hooks(): void {
        add_filter( 'woocommerce_add_to_cart_redirect', static function ( $url ) {
            // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- WooCommerce's own add-to-cart request.
            $dest = isset( $_REQUEST['wsb_buy_now'] ) ? sanitize_key( wp_unslash( $_REQUEST['wsb_buy_now'] ) ) : '';
            if ( 'checkout' === $dest ) return wc_get_checkout_url();
            if ( 'cart' === $dest ) return wc_get_cart_url();
            return $url;
        }, 99 );
    }

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'position'          => 'bottom',
            'show_image'        => true,
            'show_name'         => true,
            'show_price'        => true,
            'show_rating'       => false,
            'show_quantity'     => true,
            'show_variations'   => true,
            'show_buy_now'      => false,
            'buy_now_url'       => 'checkout',
            'button_text'       => __( 'Add to Cart', 'wsb-pro' ),
            'button_text_var'   => __( 'Add to Cart', 'wsb-pro' ),
            'choose_text'       => __( 'Choose options', 'wsb-pro' ),
            'options_notice'    => __( 'Please choose the product options first.', 'wsb-pro' ),
            'buy_now_text'      => __( 'Buy Now', 'wsb-pro' ),
            'show_discount_badge' => false,
            'show_shipping_hint'  => false,
            'shipping_hint_text'  => __( 'Free shipping', 'wsb-pro' ),
            'hide_desktop'      => false,
            'hide_tablet'       => false,
            'hide_mobile'       => false,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'          => 'default',
            'bg_color'       => '#FFFFFF',
            'text_color'     => '#111827',
            'price_color'    => '#111827',
            'button_bg'      => WSB_UI::accent(),
            'button_text'    => WSB_UI::on_accent(),
            'border_color'   => '#E5E7EB',
            'shadow'         => 'medium',
            'button_radius'  => WSB_UI::radius(),
        ) );
        $style = array_key_exists( $d['style'], self::PALETTES ) ? $d['style'] : 'default';
        $d     = array_merge( $d, self::PALETTES[ $style ] );

        // Nothing to buy: out of stock, not purchasable, or a variable product
        // without any available variation.
        if ( ! $product->is_purchasable() && ! $product->is_type( array( 'external', 'grouped' ) ) ) return;
        if ( ! $product->is_in_stock() ) return;
        if ( $product->is_type( 'variable' ) && ! $product->get_available_variations( 'objects' ) ) return;

        $product_id   = $product->get_id();
        $product_name = $product->get_name();
        $product_type = $product->get_type();
        $price_html   = $product->get_price_html();
        $is_variable  = 'variable' === $product_type;

        $position = 'top' === $s['position'] ? 'top' : 'bottom';
        $classes  = array( 'wsb-satc', 'wsb-satc--' . $position, 'wsb-satc--' . $style );
        foreach ( array( 'desktop', 'tablet', 'mobile' ) as $device ) {
            if ( $s[ 'hide_' . $device ] ) $classes[] = 'wsb-satc--hide-' . $device;
        }
        $shadows = array( 'none' => 'none', 'small' => '0 0 4px rgba(17,24,39,.08)', 'medium' => '0 0 24px rgba(17,24,39,.12)', 'large' => '0 0 44px rgba(17,24,39,.2)' );
        $css     = WSB_UI::vars( 'wsb-satc', array(
            'bg'       => $d['bg_color'],
            'text'     => $d['text_color'],
            'price'    => $d['price_color'],
            'btn-bg'   => $d['button_bg'],
            'btn-text' => $d['button_text'],
            'border'   => $d['border_color'],
        ) ) . '--wsb-satc-shadow:' . ( $shadows[ $d['shadow'] ] ?? $shadows['medium'] ) . ';--wsb-satc-radius:' . absint( $d['button_radius'] ) . 'px;';

        $image = $s['show_image'] && $product->get_image_id() ? (string) wp_get_attachment_image_url( $product->get_image_id(), 'woocommerce_gallery_thumbnail' ) : '';
        $off   = $s['show_discount_badge'] ? WSB_Products::discount_percent( $product ) : 0;
        $avg   = $s['show_rating'] && $product->get_review_count() > 0 ? (float) $product->get_average_rating() : 0;

        // Colour and size as buttons, in a panel that opens over the bar. They
        // drive the product form of the page and follow it.
        $picker = '';
        if ( $is_variable ) {
            ob_start();
            WSB_Picker::render( $product, array( 'form' => true, 'size' => 'medium' ) );
            $picker = trim( (string) ob_get_clean() );
        }

        // Button text: external products keep their own label; grouped ones
        // send the shopper to the form (quantities are chosen per child).
        $btn_text = $is_variable ? $s['button_text_var'] : $s['button_text'];
        if ( $product->is_type( 'external' ) ) {
            $btn_text = $product->single_add_to_cart_text();
        }
        $show_qty  = $s['show_quantity'] && ! $product->is_type( array( 'grouped', 'external' ) ) && ! $product->is_sold_individually();
        $show_buy  = $s['show_buy_now'] && ! $product->is_type( array( 'grouped', 'external' ) );
        $buy_dest  = 'cart' === $s['buy_now_url'] ? 'cart' : 'checkout';

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) . ( $show_buy ? ' wsb-satc--two' : '' ) ); ?>"
             data-wsb-module="sticky_add_to_cart"
             data-wsb-sticky-atc
             data-product-id="<?php echo esc_attr( $product_id ); ?>"
             data-product-type="<?php echo esc_attr( $product_type ); ?>"
             data-text-add="<?php echo esc_attr( $s['button_text'] ); ?>"
             data-text-var="<?php echo esc_attr( $s['button_text_var'] ); ?>"
             data-buy-dest="<?php echo esc_attr( $buy_dest ); ?>"
             style="<?php echo esc_attr( $css ); ?>"
             aria-hidden="true"
             inert
             role="complementary"
             aria-label="<?php esc_attr_e( 'Quick add to cart', 'wsb-pro' ); ?>">

            <?php if ( $picker ) : ?>
            <div class="wsb-satc__panel" id="wsb-satc-panel" data-wsb-satc-panel hidden>
                <div class="wsb-satc__panel-head">
                    <span><?php echo esc_html( $s['choose_text'] ); ?></span>
                    <button type="button" class="wsb-satc__close" data-wsb-satc-close aria-label="<?php esc_attr_e( 'Close', 'wsb-pro' ); ?>"><?php echo WSB_UI::icon( 'close', '', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
                </div>
                <?php echo $picker; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in WSB_Picker::render(). ?>
            </div>
            <?php endif; ?>

            <div class="wsb-satc__inner">
                <?php if ( $image ) : ?>
                    <img class="wsb-satc__thumb" src="<?php echo esc_url( $image ); ?>" data-wsb-satc-img alt="" width="52" height="52" loading="lazy">
                <?php endif; ?>

                <div class="wsb-satc__info">
                    <?php if ( $s['show_name'] ) : ?>
                        <span class="wsb-satc__name"><?php echo esc_html( $product_name ); ?></span>
                    <?php endif; ?>
                    <span class="wsb-satc__meta">
                        <?php if ( $s['show_price'] ) : ?>
                            <span class="wsb-satc__price" data-wsb-satc-price><?php echo wp_kses_post( $price_html ); ?></span>
                        <?php endif; ?>
                        <?php if ( $off > 0 ) : ?><span class="wsb-satc__discount">-<?php echo (int) $off; ?>%</span><?php endif; ?>
                        <?php if ( $avg > 0 ) : ?>
                            <?php /* translators: 1: average rating, 2: number of reviews */ ?>
                            <span class="wsb-satc__rating" role="img" aria-label="<?php echo esc_attr( sprintf( __( 'Rated %1$s out of 5 (%2$s reviews)', 'wsb-pro' ), number_format_i18n( $avg, 1 ), number_format_i18n( $product->get_review_count() ) ) ); ?>"><?php echo WSB_Picker::stars( $avg ) . '<span aria-hidden="true">' . esc_html( number_format_i18n( $avg, 1 ) ) . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
                        <?php endif; ?>
                        <?php if ( $s['show_shipping_hint'] && '' !== $s['shipping_hint_text'] ) : ?>
                            <span class="wsb-satc__shipping"><?php echo WSB_UI::icon( 'truck', '', 15 ) . esc_html( $s['shipping_hint_text'] ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
                        <?php endif; ?>
                    </span>
                </div>

                <?php if ( $picker && $s['show_variations'] ) : ?>
                    <button type="button" class="wsb-satc__choice" data-wsb-satc-choice aria-expanded="false" aria-controls="wsb-satc-panel">
                        <span class="wsb-satc__dot" data-wsb-satc-dot hidden></span>
                        <span data-wsb-satc-chosen data-empty="<?php echo esc_attr( $s['choose_text'] ); ?>"><?php echo esc_html( $s['choose_text'] ); ?></span>
                        <?php echo WSB_UI::icon( 'chevron', 'wsb-satc__chevron', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                    </button>
                <?php endif; ?>

                <?php if ( $show_qty ) : ?>
                    <div class="wsb-satc__qty">
                        <button type="button" class="wsb-satc__qty-btn" data-wsb-satc-qty-minus aria-label="<?php esc_attr_e( 'Decrease', 'wsb-pro' ); ?>">−</button>
                        <input type="number" class="wsb-satc__qty-input" data-wsb-satc-qty
                               value="1" min="1"
                               max="<?php echo esc_attr( $product->get_max_purchase_quantity() > 0 ? $product->get_max_purchase_quantity() : '' ); ?>"
                               step="1" aria-label="<?php esc_attr_e( 'Quantity', 'wsb-pro' ); ?>" />
                        <button type="button" class="wsb-satc__qty-btn" data-wsb-satc-qty-plus aria-label="<?php esc_attr_e( 'Increase', 'wsb-pro' ); ?>">+</button>
                    </div>
                <?php endif; ?>

                <div class="wsb-satc__actions<?php echo $show_buy ? ' wsb-satc__actions--two' : ''; ?>">
                    <button type="button" class="wsb-satc__btn wsb-satc__btn--primary" data-wsb-satc-add>
                        <?php echo esc_html( $btn_text ); ?>
                    </button>
                    <?php if ( $show_buy ) : ?>
                        <button type="button" class="wsb-satc__btn wsb-satc__btn--secondary" data-wsb-satc-buy>
                            <?php echo esc_html( $s['buy_now_text'] ); ?>
                        </button>
                    <?php endif; ?>
                </div>

                <p class="wsb-satc__notice" data-wsb-satc-notice role="alert" hidden><?php echo esc_html( $s['options_notice'] ); ?></p>

            </div>
        </div>
        <?php
    }

    public function has_content( $product, array $config ): bool {
        if ( ! $product->is_purchasable() && ! $product->is_type( array( 'external', 'grouped' ) ) ) return false;
        if ( ! $product->is_in_stock() ) return false;
        return true;
    }

    public function get_ajax_data( $product ) {
        return array(
            'in_stock'   => $product->is_in_stock(),
            'price_html' => $product->get_price_html(),
        );
    }

    public function is_critical() {
        return false;
    }
}
