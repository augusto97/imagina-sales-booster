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
        $name    = wp_strip_all_tags( $product->get_name() );

        // Variations with many attributes are named after the parent only.
        if ( $product->is_type( 'variation' ) && false === strpos( $name, ' - ' ) ) {
            $attrs = wc_get_formatted_variation( $product, true, false, false );
            if ( $attrs ) {
                $name .= ' - ' . wp_strip_all_tags( $attrs );
            }
        }

        return array(
            'key'          => $item['key'] ?? '',
            'product_id'   => (int) $item['product_id'],
            'variation_id' => (int) ( $item['variation_id'] ?? 0 ),
            'name'         => $name,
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

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'style'              => 'modal',
            'show_image'         => true,
            'show_subtotal'      => true,
            'show_item_count'    => true,
            'show_cross_sells'   => true,
            'cross_sell_count'   => 3,
            'auto_close'         => 5,
            'show_auto_close'    => true,
            'success_message'    => __( 'Added to cart!', 'wsb-pro' ),
            'cart_title'         => __( 'Your cart', 'wsb-pro' ),
            'empty_text'         => __( 'Your cart is empty.', 'wsb-pro' ),
            'subtotal_label'     => __( 'Cart subtotal', 'wsb-pro' ),
            'item_count_text'    => __( '({count} items)', 'wsb-pro' ),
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
            'floating_bg'        => '#111827',
            'floating_icon_color' => '#FFFFFF',
            'floating_badge_color' => '#EF4444',
            'floating_offset_x'  => 24,
            'floating_offset_y'  => 24,
            'floating_cart_text' => '',
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'platform_style'     => 'default',
            'overlay_color'      => 'rgba(0, 0, 0, 0.5)',
            'bg_color'           => '#FFFFFF',
            'text_color'         => '#374151',
            'success_color'      => '#10B981',
            'continue_bg'        => '#F3F4F6',
            'continue_text'      => '#374151',
            'checkout_bg'        => '#4F46E5',
            'checkout_text'      => '#FFFFFF',
            'progress_color'     => '#4F46E5',
            'border_radius'      => '12',
            'width'              => '420',
        ) );

        // Without a product (home, shop, blog…) the script fills in what was added.
        $product_id     = $product ? $product->get_id() : 0;
        $platform_style = sanitize_html_class( $d['platform_style'] );

        // Platform styles force a specific layout.
        $layout_map = array(
            'default'      => $s['style'],
            'amazon'       => 'slide-in',
            'temu'         => 'slide-in',
            'aliexpress'   => 'slide-in',
            'mercadolibre' => 'modal',
            'shopify'      => 'slide-in',
        );
        $style = $layout_map[ $platform_style ] ?? $s['style'];
        if ( ! in_array( $style, array( 'modal', 'slide-in', 'notification' ), true ) ) {
            $style = 'modal';
        }

        // CSS vars.
        $css = sprintf(
            '--wsb-atc-overlay:%s;--wsb-atc-bg:%s;--wsb-atc-text:%s;--wsb-atc-success:%s;--wsb-atc-cont-bg:%s;--wsb-atc-cont-text:%s;--wsb-atc-check-bg:%s;--wsb-atc-check-text:%s;--wsb-atc-progress:%s;--wsb-atc-radius:%spx;--wsb-atc-width:%spx;',
            esc_attr( $d['overlay_color'] ),
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['text_color'] ),
            esc_attr( $d['success_color'] ),
            esc_attr( $d['continue_bg'] ),
            esc_attr( $d['continue_text'] ),
            esc_attr( $d['checkout_bg'] ),
            esc_attr( $d['checkout_text'] ),
            esc_attr( $d['progress_color'] ),
            (int) $d['border_radius'],
            (int) $d['width']
        );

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

        // Classes.
        $classes = array(
            'wsb-atc-popup',
            'wsb-atc-popup--' . esc_attr( $style ),
        );
        if ( 'default' !== $platform_style ) {
            $classes[] = 'wsb-atc-popup--' . $platform_style;
        }

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="added_to_cart_popup"
             data-wsb-atc-popup
             data-wsb-product="<?php echo esc_attr( $product_id ); ?>"
             data-wsb-atc-config="<?php echo esc_attr( $popup_data ); ?>"
             style="<?php echo esc_attr( $css ); ?>"
             role="dialog"
             aria-modal="<?php echo 'notification' === $style ? 'false' : 'true'; ?>"
             aria-label="<?php esc_attr_e( 'Product added to cart', 'wsb-pro' ); ?>"
             aria-hidden="true"
             hidden>

            <div class="wsb-atc-popup__overlay" data-wsb-atc-overlay></div>

            <div class="wsb-atc-popup__content">
                <?php if ( $s['show_auto_close'] && $s['auto_close'] > 0 ) : ?>
                    <div class="wsb-atc-popup__progress">
                        <div class="wsb-atc-popup__progress-bar" data-wsb-atc-progress></div>
                    </div>
                <?php endif; ?>

                <button class="wsb-atc-popup__close" data-wsb-atc-close type="button"
                        aria-label="<?php esc_attr_e( 'Close', 'wsb-pro' ); ?>">
                    <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/></svg>
                </button>

                <div class="wsb-atc-popup__header">
                    <span class="wsb-atc-popup__check" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"/></svg>
                    </span>
                    <span class="wsb-atc-popup__success-text" data-wsb-atc-title>
                        <?php echo esc_html( $s['success_message'] ); ?>
                    </span>
                </div>

                <div class="wsb-atc-popup__added" data-wsb-atc-added>
                <?php if ( $product ) : ?>
                <div class="wsb-atc-popup__product">
                    <?php if ( $s['show_image'] ) : ?>
                        <div class="wsb-atc-popup__image" data-wsb-atc-image>
                            <?php echo $product->get_image( 'woocommerce_thumbnail', array( 'class' => 'wsb-atc-popup__img' ) ); ?>
                        </div>
                    <?php endif; ?>
                    <div class="wsb-atc-popup__details">
                        <h4 class="wsb-atc-popup__name" data-wsb-atc-name><?php echo esc_html( $product->get_name() ); ?></h4>
                        <span class="wsb-atc-popup__price" data-wsb-atc-price><?php echo wp_kses_post( wc_price( $product->get_price() ) ); ?></span>
                    </div>
                </div>
                <?php endif; ?>
                </div>

                <div class="wsb-atc-popup__cart-items" data-wsb-atc-cart-list hidden></div>

                <?php if ( $s['show_subtotal'] ) : ?>
                    <div class="wsb-atc-popup__subtotal">
                        <span class="wsb-atc-popup__subtotal-label">
                            <?php echo esc_html( $s['subtotal_label'] ); ?>
                            <?php if ( $s['show_item_count'] ) : ?>
                                <span class="wsb-atc-popup__item-count" data-wsb-atc-count>
                                    <?php
                                    $count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
                                    echo esc_html( str_replace( '{count}', $count, $s['item_count_text'] ) );
                                    ?>
                                </span>
                            <?php endif; ?>
                        </span>
                        <span class="wsb-atc-popup__subtotal-value" data-wsb-atc-subtotal>
                            <?php echo wp_kses_post( WC()->cart ? wc_price( WC()->cart->get_subtotal() ) : '' ); ?>
                        </span>
                    </div>
                <?php endif; ?>

                <?php
                $manager = WSB_Module_Manager::current();
                echo $manager ? $manager->popup_shipping_bar( $product ) : ''; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped by the module.
                ?>

                <?php if ( ! empty( $cross_sells ) ) : ?>
                    <div class="wsb-atc-popup__cross-sells">
                        <h5 class="wsb-atc-popup__cross-sells-title"><?php echo esc_html( $s['cross_sell_title'] ); ?></h5>
                        <div class="wsb-atc-popup__cross-sells-grid">
                            <?php foreach ( $cross_sells as $cs ) : ?>
                                <a class="wsb-atc-popup__cross-sell" href="<?php echo esc_url( $cs->get_permalink() ); ?>">
                                    <div class="wsb-atc-popup__cross-sell-image">
                                        <?php echo $cs->get_image( 'woocommerce_gallery_thumbnail', array( 'class' => 'wsb-atc-popup__cross-sell-img' ) ); ?>
                                    </div>
                                    <span class="wsb-atc-popup__cross-sell-name"><?php echo esc_html( $cs->get_name() ); ?></span>
                                    <span class="wsb-atc-popup__cross-sell-price"><?php echo wp_kses_post( wc_price( $cs->get_price() ) ); ?></span>
                                </a>
                            <?php endforeach; ?>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="wsb-atc-popup__actions">
                    <button class="wsb-atc-popup__btn wsb-atc-popup__btn--continue" data-wsb-atc-continue type="button">
                        <?php echo esc_html( $s['continue_text'] ); ?>
                    </button>
                    <?php if ( $s['show_view_cart'] ) : ?>
                        <a class="wsb-atc-popup__btn wsb-atc-popup__btn--view-cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
                            <?php echo esc_html( $s['view_cart_text'] ); ?>
                        </a>
                    <?php endif; ?>
                    <a class="wsb-atc-popup__btn wsb-atc-popup__btn--checkout" data-wsb-atc-checkout href="<?php echo esc_url( $checkout_url ); ?>">
                        <?php echo esc_html( $s['checkout_text'] ); ?>
                    </a>
                </div>
            </div>
        </div>

        <?php if ( $s['show_floating_cart'] ) :
            $cart_count = WC()->cart ? WC()->cart->get_cart_contents_count() : 0;
            $cart_url   = wc_get_cart_url();

            $float_icons = array(
                'cart' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="9" cy="21" r="1"/><circle cx="20" cy="21" r="1"/><path d="M1 1h4l2.68 13.39a2 2 0 002 1.61h9.72a2 2 0 002-1.61L23 6H6"/></svg>',
                'bag'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 002 2h14a2 2 0 002-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 01-8 0"/></svg>',
                'basket' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M5.757 1.071l3.293 5.929H14.95l3.293-5.929"/><path d="M2 7h20l-2 13H4L2 7z"/><path d="M8.5 7v4"/><path d="M15.5 7v4"/><path d="M12 7v4"/></svg>',
            );
            $float_svg = $float_icons[ $s['floating_icon'] ] ?? $float_icons['cart'];

            $float_css = sprintf(
                '--wsb-float-bg:%s;--wsb-float-icon:%s;--wsb-float-badge:%s;--wsb-float-x:%dpx;--wsb-float-y:%dpx;',
                esc_attr( $s['floating_bg'] ),
                esc_attr( $s['floating_icon_color'] ),
                esc_attr( $s['floating_badge_color'] ),
                (int) $s['floating_offset_x'],
                (int) $s['floating_offset_y']
            );

            // Hidden while the cart is empty.
            $float_hidden = $cart_count <= 0 ? ' wsb-atc-float--hidden' : '';
        ?>
        <div class="wsb-atc-float wsb-atc-float--<?php echo esc_attr( $s['floating_position'] ); ?> wsb-atc-float--<?php echo esc_attr( $s['floating_size'] ); ?><?php echo esc_attr( $float_hidden ); ?>"
             style="<?php echo $float_css; ?>"
             data-wsb-atc-float
             data-wsb-float-action="<?php echo esc_attr( $s['floating_action'] ); ?>"
             data-wsb-cart-url="<?php echo esc_attr( $cart_url ); ?>">
            <button type="button" class="wsb-atc-float__btn" data-wsb-atc-float-btn aria-label="<?php esc_attr_e( 'View cart', 'wsb-pro' ); ?>">
                <?php echo $float_svg; // phpcs:ignore ?>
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
