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
            'button_text_var'   => __( 'Select Options', 'wsb-pro' ),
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
            'button_bg'      => '#4F46E5',
            'button_text'    => '#FFFFFF',
            'button_hover'   => '#4338CA',
            'border_color'   => '#E5E7EB',
            'shadow'         => 'medium',
            'button_radius'  => '6',
        ) );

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

        // Style-specific overrides.
        $style = sanitize_html_class( $d['style'] );
        $position = $s['position'];

        // Amazon: top on desktop.
        if ( 'amazon' === $style && 'bottom' === $position ) {
            $position = 'top';
        }

        // Classes.
        $classes = array( 'wsb-satc', 'wsb-satc--' . sanitize_html_class( $position ), 'wsb-satc--' . $style );
        if ( $s['hide_desktop'] )  $classes[] = 'wsb-satc--hide-desktop';
        if ( $s['hide_tablet'] )   $classes[] = 'wsb-satc--hide-tablet';
        if ( $s['hide_mobile'] )   $classes[] = 'wsb-satc--hide-mobile';

        // Shadow.
        $shadow_map = array(
            'none'   => 'none',
            'small'  => '0 -1px 3px rgba(0,0,0,0.06)',
            'medium' => '0 -2px 10px rgba(0,0,0,0.08)',
            'large'  => '0 -4px 20px rgba(0,0,0,0.12)',
        );
        $shadow_val = $shadow_map[ $d['shadow'] ] ?? $shadow_map['medium'];
        if ( 'top' === $position ) {
            // Flip shadow direction for top position.
            $shadow_val = str_replace( array( '-1px', '-2px', '-4px' ), array( '1px', '2px', '4px' ), $shadow_val );
        }

        // CSS vars.
        $css = sprintf(
            '--wsb-satc-bg:%s;--wsb-satc-text:%s;--wsb-satc-price:%s;--wsb-satc-btn-bg:%s;--wsb-satc-btn-text:%s;--wsb-satc-btn-hover:%s;--wsb-satc-border:%s;--wsb-satc-shadow:%s;--wsb-satc-btn-radius:%spx;',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['text_color'] ),
            esc_attr( $d['price_color'] ),
            esc_attr( $d['button_bg'] ),
            esc_attr( $d['button_text'] ),
            esc_attr( $d['button_hover'] ),
            esc_attr( $d['border_color'] ),
            esc_attr( $shadow_val ),
            (int) $d['button_radius']
        );

        // Thumbnail.
        $thumb_url = '';
        if ( $s['show_image'] ) {
            $img_id = $product->get_image_id();
            if ( $img_id ) {
                $src = wp_get_attachment_image_src( $img_id, 'woocommerce_gallery_thumbnail' );
                $thumb_url = $src ? $src[0] : '';
            }
        }

        // Rating.
        $rating_html = '';
        if ( $s['show_rating'] && $product->get_review_count() > 0 ) {
            $avg = round( (float) $product->get_average_rating(), 1 );
            $rating_html = '<span class="wsb-satc__rating">⭐ ' . esc_html( $avg ) . '</span>';
        }

        // Discount badge (Temu style).
        $discount_html = '';
        if ( $s['show_discount_badge'] && $product->is_on_sale() ) {
            $regular = (float) $product->get_regular_price();
            $sale    = (float) $product->get_sale_price();
            if ( $regular > 0 && $sale > 0 ) {
                $pct = round( ( ( $regular - $sale ) / $regular ) * 100 );
                $discount_html = '<span class="wsb-satc__discount">-' . $pct . '%</span>';
            }
        }

        // Shipping hint.
        $shipping_html = '';
        if ( $s['show_shipping_hint'] && ! empty( $s['shipping_hint_text'] ) ) {
            $shipping_html = '<span class="wsb-satc__shipping">' . esc_html( $s['shipping_hint_text'] ) . '</span>';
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
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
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

            <div class="wsb-satc__inner">
                <?php // LEFT SECTION: image + info ?>
                <?php if ( $s['show_image'] && $thumb_url ) : ?>
                    <div class="wsb-satc__thumb">
                        <img src="<?php echo esc_url( $thumb_url ); ?>" data-wsb-satc-img"
                             alt="<?php echo esc_attr( $product_name ); ?>"
                             width="44" height="44" loading="lazy" />
                    </div>
                <?php endif; ?>

                <div class="wsb-satc__info">
                    <?php if ( $s['show_name'] ) : ?>
                        <span class="wsb-satc__name"><?php echo esc_html( $product_name ); ?></span>
                    <?php endif; ?>
                    <span class="wsb-satc__meta">
                        <?php if ( $s['show_price'] ) : ?>
                            <span class="wsb-satc__price" data-wsb-satc-price><?php echo wp_kses_post( $price_html ); ?></span>
                        <?php endif; ?>
                        <?php echo $discount_html; // phpcs:ignore ?>
                        <?php echo $rating_html; // phpcs:ignore ?>
                        <?php echo $shipping_html; // phpcs:ignore ?>
                    </span>
                </div>

                <?php // MIDDLE SECTION: variations + qty ?>
                <?php if ( $is_variable && $s['show_variations'] ) : ?>
                    <div class="wsb-satc__vars">
                        <?php
                        foreach ( $product->get_variation_attributes() as $attr_name => $options ) :
                            $label = wc_attribute_label( $attr_name, $product );
                            $field = 'attribute_' . sanitize_title( $attr_name );
                            $choices = array();
                            if ( taxonomy_exists( $attr_name ) ) {
                                // Global attribute: values are term slugs, shown by name,
                                // in the order the product defines.
                                foreach ( wc_get_product_terms( $product->get_id(), $attr_name, array( 'fields' => 'all' ) ) as $term ) {
                                    if ( in_array( $term->slug, $options, true ) ) {
                                        $choices[ $term->slug ] = $term->name;
                                    }
                                }
                            } else {
                                foreach ( $options as $opt ) {
                                    $choices[ $opt ] = $opt;
                                }
                            }
                            ?>
                            <select class="wsb-satc__select"
                                    data-wsb-satc-attribute="<?php echo esc_attr( sanitize_title( $attr_name ) ); ?>"
                                    data-attribute_name="<?php echo esc_attr( $field ); ?>"
                                    aria-label="<?php echo esc_attr( $label ); ?>">
                                <option value=""><?php echo esc_html( $label ); ?></option>
                                <?php foreach ( $choices as $value => $text ) : ?>
                                    <option value="<?php echo esc_attr( $value ); ?>"><?php echo esc_html( $text ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endforeach; ?>
                    </div>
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

                <?php // RIGHT SECTION: buttons ?>
                <div class="wsb-satc__actions">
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
