<?php
/**
 * Added to Cart Popup Module
 *
 * Modal/slide-in/notification after adding to cart.
 * Platform styles: Amazon, Temu, AliExpress, MercadoLibre, Shopify.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Added_To_Cart_Popup {

    const MODULE_ID = 'added_to_cart_popup';

    /** Endpoint (wc-ajax) used by the product form when the popup is active. */
    const ENDPOINT = 'wsb_add_to_cart';

    /** @var array Cart item keys added during this request => quantity added. */
    private static $added = array();

    /**
     * The product form is posted to ?wc-ajax=wsb_add_to_cart. WooCommerce's
     * own form handler adds the item on `wp_loaded` exactly as for a normal
     * submit (variations, grouped, add-ons plugins…), then this endpoint
     * answers with JSON instead of rendering the whole product page.
     */
    public static function register_hooks(): void {
        add_action( 'wc_ajax_' . self::ENDPOINT, array( __CLASS__, 'ajax_add_to_cart' ) );

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- routing only.
        if ( isset( $_GET['wc-ajax'] ) && self::ENDPOINT === $_GET['wc-ajax'] ) {
            // Never redirect this request (cart redirect option, plugins).
            add_filter( 'woocommerce_add_to_cart_redirect', '__return_false', PHP_INT_MAX );
            add_filter( 'pre_option_woocommerce_cart_redirect_after_add', static function () { return 'no'; } );
            add_action( 'woocommerce_add_to_cart', static function ( $key, $product_id, $quantity ) {
                self::$added[ $key ] = ( self::$added[ $key ] ?? 0 ) + (int) $quantity;
            }, 10, 3 );
        }
    }

    public static function ajax_add_to_cart(): void {
        $errors = function_exists( 'wc_get_notices' ) ? wc_get_notices( 'error' ) : array();
        wc_clear_notices(); // the popup replaces WooCommerce's notices

        if ( $errors || ! self::$added || ! WC()->cart ) {
            $messages = array();
            foreach ( $errors as $notice ) {
                $messages[] = trim( html_entity_decode( wp_strip_all_tags( is_array( $notice ) ? ( $notice['notice'] ?? '' ) : (string) $notice ), ENT_QUOTES, 'UTF-8' ) );
            }
            if ( ! $messages ) {
                $messages[] = __( 'The product could not be added to your cart.', 'wsb-pro' );
            }
            wp_send_json( array( 'success' => false, 'messages' => array_values( array_filter( $messages ) ) ) );
        }

        $items = array();
        foreach ( self::$added as $key => $qty ) {
            $item = WC()->cart->get_cart_item( $key );
            if ( $item ) {
                $items[] = self::describe_item( $item, $qty );
                do_action( 'woocommerce_ajax_added_to_cart', $item['product_id'] );
            }
        }

        wp_send_json( array_merge( array( 'success' => true, 'items' => $items ), self::cart_summary( true ) ) );
    }

    /**
     * One cart line as the popup shows it. Prices follow the store's
     * "display prices incl./excl. tax" setting, like the cart page.
     *
     * @param array    $item Cart item.
     * @param int|null $qty  Quantity to describe (defaults to the line's).
     */
    public static function describe_item( array $item, $qty = null ): array {
        $product = $item['data'];
        $qty     = null === $qty ? (int) $item['quantity'] : (int) $qty;
        // A variation: the product's name, with the choice on its own line.
        $meta = $product->is_type( 'variation' ) ? wp_strip_all_tags( wc_get_formatted_variation( $product, true, false, false ) ) : '';
        $name = wp_strip_all_tags( $meta ? $product->get_title() : $product->get_name() );

        return array(
            'key'          => $item['key'] ?? '',
            'product_id'   => (int) $item['product_id'],
            'variation_id' => (int) ( $item['variation_id'] ?? 0 ),
            'name'         => $name,
            'meta'         => str_replace( ', ', ' / ', $meta ),
            'qty'          => $qty,
            'price'        => self::plain_price( WC()->cart->get_product_subtotal( $product, $qty ) ),
            'unit'         => (float) wc_get_price_to_display( $product ),
            'image'        => wp_get_attachment_image_url( $product->get_image_id() ?: ( wc_get_product( $item['product_id'] ) ? wc_get_product( $item['product_id'] )->get_image_id() : 0 ), 'woocommerce_gallery_thumbnail' ) ?: wc_placeholder_img_src( 'woocommerce_gallery_thumbnail' ),
            'url'          => $product->get_permalink(),
            'max'          => (int) $product->get_max_purchase_quantity(),
            'single'       => $product->is_sold_individually(),
        );
    }

    /**
     * Count, subtotal and — optionally — WooCommerce cart fragments, so mini
     * cart widgets update without the extra request WooCommerce would make.
     */
    public static function cart_summary( bool $with_fragments = false ): array {
        $cart = WC()->cart;
        $out  = array(
            'count'    => $cart->get_cart_contents_count(),
            'subtotal' => self::plain_price( $cart->get_cart_subtotal() ),
        );
        if ( $with_fragments ) {
            ob_start();
            woocommerce_mini_cart();
            $mini = ob_get_clean();
            $out['fragments'] = apply_filters( 'woocommerce_add_to_cart_fragments', array(
                'div.widget_shopping_cart_content' => '<div class="widget_shopping_cart_content">' . $mini . '</div>',
            ) );
            $out['cart_hash'] = $cart->get_cart_hash();
        }
        return $out;
    }

    private static function plain_price( string $html ): string {
        return trim( html_entity_decode( wp_strip_all_tags( $html ), ENT_QUOTES, 'UTF-8' ) );
    }

    /** Looks inspired by the large marketplaces: layout and colours. */
    const PALETTES = array(
        'default'      => array(),
        'amazon'       => array( 'style' => 'slide-in', 'text_color' => '#0F1111', 'success_color' => '#067D62', 'checkout_bg' => '#FFD814', 'checkout_text' => '#0F1111', 'border_radius' => 24 ),
        'temu'         => array( 'style' => 'slide-in', 'text_color' => '#222222', 'success_color' => '#C2410C', 'checkout_bg' => '#C2410C', 'checkout_text' => '#FFFFFF', 'border_radius' => 24 ),
        'aliexpress'   => array( 'style' => 'slide-in', 'text_color' => '#191919', 'success_color' => '#C81E10', 'checkout_bg' => '#C81E10', 'checkout_text' => '#FFFFFF', 'border_radius' => 24 ),
        'mercadolibre' => array( 'style' => 'modal', 'text_color' => '#333333', 'success_color' => '#00754A', 'checkout_bg' => '#2968C8', 'checkout_text' => '#FFFFFF', 'border_radius' => 6 ),
        'shopify'      => array( 'style' => 'slide-in', 'text_color' => '#121212', 'success_color' => '#121212', 'checkout_bg' => '#121212', 'checkout_text' => '#FFFFFF', 'border_radius' => 0 ),
    );

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'style'              => 'modal',
            'show_image'         => true,
            'show_subtotal'      => true,
            'show_item_count'    => true,
            'show_cross_sells'   => true,
            'cross_sell_count'   => 3,
            'auto_close'         => 8,
            'show_auto_close'    => true,
            'success_message'    => __( 'Added to cart!', 'wsb-pro' ),
            'cart_title'         => __( 'Your cart', 'wsb-pro' ),
            'empty_text'         => __( 'Your cart is empty.', 'wsb-pro' ),
            'subtotal_label'     => __( 'Cart subtotal', 'wsb-pro' ),
            'item_count_text'    => '({count})',
            'continue_text'      => __( 'Continue Shopping', 'wsb-pro' ),
            'checkout_text'      => __( 'Checkout', 'wsb-pro' ),
            'view_cart_text'     => __( 'View Cart', 'wsb-pro' ),
            'cross_sell_title'   => __( 'You might also like', 'wsb-pro' ),
            'show_view_cart'     => false,
            'checkout_dest'      => 'checkout',
            'show_on'            => 'all',
            'show_floating_cart'  => false,
            'floating_action'    => 'open_popup',
            'floating_position'  => 'bottom-right',
            'floating_size'      => 'medium',
            'floating_icon'      => 'cart',
            'floating_bg'        => WSB_UI::accent(),
            'floating_icon_color' => WSB_UI::on_accent(),
            'floating_badge_color' => '#D92D20',
            'floating_offset_x'  => 24,
            'floating_offset_y'  => 24,
            'floating_cart_text' => '',
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'platform_style'     => 'default',
            'overlay_color'      => 'rgba(17, 24, 39, 0.5)',
            'bg_color'           => '#FFFFFF',
            'text_color'         => '#111827',
            'success_color'      => '#0B7A4B',
            'continue_bg'        => '#FFFFFF',
            'continue_text'      => '#111827',
            'checkout_bg'        => WSB_UI::accent(),
            'checkout_text'      => WSB_UI::on_accent(),
            'progress_color'     => '#0B7A4B',
            'border_radius'      => WSB_UI::radius(),
            'width'              => 440,
        ) );
        $platform_style = array_key_exists( $d['platform_style'], self::PALETTES ) ? $d['platform_style'] : 'default';
        $d              = array_merge( $d, self::PALETTES[ $platform_style ] );
        $style          = $d['style'] ?? $s['style']; // the marketplace looks bring their layout
        if ( ! in_array( $style, array( 'modal', 'slide-in', 'notification' ), true ) ) {
            $style = 'modal';
        }

        // Without a product (home, shop, blog…) the script fills in what was added.
        $product_id = $product ? $product->get_id() : 0;

        $css = WSB_UI::vars( 'wsb-atc', array(
            'overlay'    => $d['overlay_color'],
            'bg'         => $d['bg_color'],
            'text'       => $d['text_color'],
            'success'    => $d['success_color'],
            'cont-bg'    => $d['continue_bg'],
            'cont-text'  => $d['continue_text'],
            'check-bg'   => $d['checkout_bg'],
            'check-text' => $d['checkout_text'],
            'progress'   => 'default' === $platform_style ? $d['progress_color'] : $d['success_color'],
        ) ) . sprintf( '--wsb-atc-radius:%dpx;--wsb-atc-width:%dpx;', absint( $d['border_radius'] ), absint( $d['width'] ) );

        // Cross-sell products.
        $cross_sells = array();
        if ( $s['show_cross_sells'] && $product ) {
            $cross_sells = $this->get_cross_sell_products( $product, absint( $s['cross_sell_count'] ) );
        }

        // Checkout destination.
        $checkout_url = 'cart' === $s['checkout_dest'] ? wc_get_cart_url() : wc_get_checkout_url();

        // Data for JS.
        $popup_data = wp_json_encode( array(
            'productId'      => $product_id,
            'autoClose'      => absint( $s['auto_close'] ),
            'style'          => $style,
            'checkoutUrl'    => $checkout_url,
            'cartUrl'        => wc_get_cart_url(),
            'showAutoClose'  => (bool) $s['show_auto_close'],
            'endpoint'       => WC_AJAX::get_endpoint( self::ENDPOINT ),
            'successText'    => $s['success_message'],
            'cartTitle'      => $s['cart_title'],
            'emptyText'      => $s['empty_text'],
            'countText'      => $s['item_count_text'],
            'showImage'      => (bool) $s['show_image'],
            'labels'         => array(
                'less'   => __( 'One less', 'wsb-pro' ),
                'more'   => __( 'One more', 'wsb-pro' ),
                'remove' => __( 'Remove', 'wsb-pro' ),
            ),
        ) );

        ?>
        <div class="wsb-atc-popup wsb-atc-popup--<?php echo esc_attr( $style . ( 'default' === $platform_style ? '' : ' wsb-atc-popup--' . $platform_style ) ); ?>"
             data-wsb-module="added_to_cart_popup"
             data-wsb-atc-popup
             data-wsb-product="<?php echo esc_attr( $product_id ); ?>"
             data-wsb-atc-config="<?php echo esc_attr( $popup_data ); ?>"
             style="<?php echo esc_attr( $css ); ?>"
             role="dialog"
             aria-modal="<?php echo 'notification' === $style ? 'false' : 'true'; ?>"
             aria-labelledby="wsb-atc-title"
             aria-hidden="true"
             hidden>

            <div class="wsb-atc-popup__overlay" data-wsb-atc-overlay></div>

            <div class="wsb-atc-popup__content">
                <?php if ( $s['show_auto_close'] && $s['auto_close'] > 0 ) : ?>
                    <div class="wsb-atc-popup__progress"><div class="wsb-atc-popup__progress-bar" data-wsb-atc-progress></div></div>
                <?php endif; ?>

                <div class="wsb-atc-popup__header">
                    <span class="wsb-atc-popup__check" aria-hidden="true"><?php echo WSB_UI::icon( 'check', '', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
                    <span class="wsb-atc-popup__success-text" id="wsb-atc-title" data-wsb-atc-title><?php echo esc_html( $s['success_message'] ); ?></span>
                    <button class="wsb-atc-popup__close" data-wsb-atc-close type="button" aria-label="<?php esc_attr_e( 'Close', 'wsb-pro' ); ?>"><?php echo WSB_UI::icon( 'close', '', 20 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
                </div>

                <div class="wsb-atc-popup__body">
                    <div class="wsb-atc-popup__added" data-wsb-atc-added>
                    <?php if ( $product ) : ?>
                        <div class="wsb-atc-popup__product">
                            <?php if ( $s['show_image'] ) : ?>
                                <div class="wsb-atc-popup__image" data-wsb-atc-image><?php echo $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'wsb-atc-popup__img', 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
                            <?php endif; ?>
                            <div class="wsb-atc-popup__details">
                                <span class="wsb-atc-popup__name" data-wsb-atc-name><?php echo esc_html( $product->get_name() ); ?></span>
                                <span class="wsb-atc-popup__price" data-wsb-atc-price><?php echo wp_kses_post( wc_price( wc_get_price_to_display( $product ) ) ); ?></span>
                            </div>
                        </div>
                    <?php endif; ?>
                    </div>

                    <div class="wsb-atc-popup__cart-items" data-wsb-atc-cart-list hidden></div>

                    <?php
                    $manager = WSB_Module_Manager::current();
                    echo $manager ? $manager->popup_shipping_bar( $product ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the module.
                    ?>

                    <?php if ( ! empty( $cross_sells ) ) : ?>
                        <div class="wsb-atc-popup__cross-sells">
                            <span class="wsb-atc-popup__cross-sells-title"><?php echo esc_html( $s['cross_sell_title'] ); ?></span>
                            <ul class="wsb-atc-popup__cross-sells-grid">
                                <?php foreach ( $cross_sells as $cs ) :
                                    $cs_name = wp_strip_all_tags( $cs->get_name() );
                                    ?>
                                    <li class="wsb-atc-popup__cross-sell">
                                        <span class="wsb-atc-popup__cross-sell-image"><?php echo $cs->get_image( 'woocommerce_thumbnail', array( 'class' => 'wsb-atc-popup__cross-sell-img', 'alt' => '', 'loading' => 'lazy' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
                                        <a class="wsb-atc-popup__cross-sell-name" href="<?php echo esc_url( $cs->get_permalink() ); ?>"><?php echo esc_html( $cs_name ); ?></a>
                                        <span class="wsb-atc-popup__cross-sell-price"><?php
                                            $from = wc_price( wc_get_price_to_display( $cs ) );
                                            /* translators: %s: lowest price of a product with variations */
                                            echo wp_kses_post( $cs->is_type( 'variable' ) && $cs->get_variation_price( 'min' ) !== $cs->get_variation_price( 'max' ) ? sprintf( __( 'From %s', 'wsb-pro' ), $from ) : $from );
                                        ?></span>
                                        <?php if ( WSB_Picker::can_quick( $cs ) ) : ?>
                                            <a class="wsb-atc-popup__plus" role="button" href="<?php echo esc_url( $cs->get_permalink() ); ?>" data-wsb-quick="<?php echo esc_attr( $cs->get_id() ); ?>" data-wsb-quick-src="added_to_cart_popup"
                                                aria-label="<?php echo esc_attr( __( 'Choose options', 'wsb-pro' ) . ': ' . $cs_name ); ?>"><?php echo WSB_UI::icon( 'plus', '', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></a>
                                        <?php elseif ( $cs->is_purchasable() && $cs->supports( 'ajax_add_to_cart' ) ) : ?>
                                            <button type="button" class="wsb-atc-popup__plus" data-wsb-atc-more="<?php echo esc_attr( $cs->get_id() ); ?>"
                                                aria-label="<?php echo esc_attr( __( 'Add to cart', 'wsb-pro' ) . ': ' . $cs_name ); ?>"><?php echo WSB_UI::icon( 'plus', '', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></button>
                                        <?php endif; ?>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>

                <div class="wsb-atc-popup__footer">
                    <?php if ( $s['show_subtotal'] ) : ?>
                        <div class="wsb-atc-popup__subtotal">
                            <span class="wsb-atc-popup__subtotal-label"><?php echo esc_html( $s['subtotal_label'] ); ?>
                                <?php if ( $s['show_item_count'] ) : ?>
                                    <span class="wsb-atc-popup__item-count" data-wsb-atc-count><?php echo esc_html( str_replace( '{count}', (string) ( WC()->cart ? WC()->cart->get_cart_contents_count() : 0 ), $s['item_count_text'] ) ); ?></span>
                                <?php endif; ?>
                            </span>
                            <span class="wsb-atc-popup__subtotal-value" data-wsb-atc-subtotal><?php echo wp_kses_post( WC()->cart ? WC()->cart->get_cart_subtotal() : '' ); ?></span>
                        </div>
                    <?php endif; ?>
                    <div class="wsb-atc-popup__actions">
                        <a class="wsb-atc-popup__btn wsb-atc-popup__btn--checkout" data-wsb-atc-checkout href="<?php echo esc_url( $checkout_url ); ?>"><?php echo esc_html( $s['checkout_text'] ); ?></a>
                        <?php if ( $s['show_view_cart'] ) : ?>
                            <a class="wsb-atc-popup__btn wsb-atc-popup__btn--continue" href="<?php echo esc_url( wc_get_cart_url() ); ?>"><?php echo esc_html( $s['view_cart_text'] ); ?></a>
                        <?php endif; ?>
                        <button class="wsb-atc-popup__btn wsb-atc-popup__btn--continue" data-wsb-atc-continue type="button"><?php echo esc_html( $s['continue_text'] ); ?></button>
                    </div>
                </div>
            </div>
        </div>

        <?php if ( $s['show_floating_cart'] ) :
            $cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
            $cart_url   = wc_get_cart_url();

            $float_icon = in_array( $s['floating_icon'], array( 'cart', 'bag', 'basket' ), true ) ? $s['floating_icon'] : 'cart';
            $float_css  = WSB_UI::vars( 'wsb-float', array(
                'bg'       => $s['floating_bg'],
                'icon'     => $s['floating_icon_color'],
                'badge'    => $s['floating_badge_color'],
                'badge-on' => WSB_UI::on( $s['floating_badge_color'] ),
            ) ) . sprintf( '--wsb-float-x:%dpx;--wsb-float-y:%dpx;', absint( $s['floating_offset_x'] ), absint( $s['floating_offset_y'] ) );

            // Hidden while the cart is empty.
            $float_hidden = $cart_count <= 0 ? ' wsb-atc-float--hidden' : '';
        ?>
        <div class="wsb-atc-float wsb-atc-float--<?php echo esc_attr( $s['floating_position'] ); ?> wsb-atc-float--<?php echo esc_attr( $s['floating_size'] ); ?><?php echo esc_attr( $float_hidden ); ?>"
             style="<?php echo esc_attr( $float_css ); ?>"
             data-wsb-atc-float
             data-wsb-float-action="<?php echo esc_attr( $s['floating_action'] ); ?>"
             data-wsb-cart-url="<?php echo esc_attr( $cart_url ); ?>">
            <button type="button" class="wsb-atc-float__btn" data-wsb-atc-float-btn aria-label="<?php esc_attr_e( 'View cart', 'wsb-pro' ); ?>">
                <?php echo WSB_UI::icon( $float_icon, '', 22 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
                <span class="wsb-atc-float__count" data-wsb-atc-float-count><?php echo esc_html( $cart_count ); ?></span>
                <?php if ( ! empty( $s['floating_cart_text'] ) ) : ?>
                    <span class="wsb-atc-float__text"><?php echo esc_html( $s['floating_cart_text'] ); ?></span>
                <?php endif; ?>
            </button>
        </div>
        <?php endif; ?>

        <?php
    }

    public function get_ajax_data( $product ) {
        $cart = WC()->cart;
        return array(
            'cart_subtotal'   => $cart ? html_entity_decode( wp_strip_all_tags( wc_price( $cart->get_subtotal() ) ) ) : '',
            'cart_item_count' => $cart ? $cart->get_cart_contents_count() : 0,
        );
    }

    public function is_critical() {
        return false;
    }

    /** IDs the cross-sell row will use (loaded together with the other blocks'). */
    public function related_ids( $product, array $config ): array {
        $s = $config['settings'] ?? array();
        if ( isset( $s['show_cross_sells'] ) && ! $s['show_cross_sells'] ) return array();
        $count = absint( $s['cross_sell_count'] ?? 3 );
        $ids   = array_slice( $product->get_cross_sell_ids(), 0, $count );
        return count( $ids ) < $count ? array_merge( $ids, $this->related( $product, $count - count( $ids ) ) ) : $ids;
    }

    /** WooCommerce picks related products at random: keep one pick per request. */
    private function related( $product, int $count ): array {
        static $memo = array();
        $k = $product->get_id() . ':' . $count;
        if ( ! isset( $memo[ $k ] ) ) {
            $memo[ $k ] = wc_get_related_products( $product->get_id(), $count, array_merge( array( $product->get_id() ), $product->get_cross_sell_ids() ) );
        }
        return $memo[ $k ];
    }

    private function get_cross_sell_products( $product, $count ) {
        $cross_sell_ids = $product->get_cross_sell_ids();
        $products       = array();
        WSB_Products::prime( array_slice( $cross_sell_ids, 0, $count ) );

        if ( ! empty( $cross_sell_ids ) ) {
            foreach ( array_slice( $cross_sell_ids, 0, $count ) as $id ) {
                $p = wc_get_product( $id );
                if ( $p && $p->is_visible() && $p->is_in_stock() ) {
                    $products[] = $p;
                }
            }
        }

        if ( count( $products ) < $count ) {
            $remaining   = $count - count( $products );
            $related     = $this->related( $product, $remaining );
            WSB_Products::prime( $related );
            foreach ( $related as $id ) {
                $p = wc_get_product( $id );
                if ( $p && $p->is_visible() && $p->is_in_stock() ) {
                    $products[] = $p;
                }
            }
        }

        return array_slice( $products, 0, $count );
    }
}
