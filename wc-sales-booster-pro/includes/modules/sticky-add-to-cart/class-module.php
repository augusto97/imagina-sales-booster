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

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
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
            'buy_now_text'      => __( 'Buy Now', 'wsb-pro' ),
            'show_discount_badge' => false,
            'show_shipping_hint'  => false,
            'shipping_hint_text'  => __( 'Free shipping', 'wsb-pro' ),
            'hide_desktop'      => false,
            'hide_tablet'       => false,
            'hide_mobile'       => false,
            'mobile_buy_now'    => false,
            'mobile_buy_now_text' => __( 'Buy Now', 'wsb-pro' ),
        ) );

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

        // Variations data.
        $variations_json = '';
        if ( $is_variable && $s['show_variations'] ) {
            $variations_json = wp_json_encode( array(
                'variations' => $product->get_available_variations(),
                'attributes' => $product->get_variation_attributes(),
            ) );
        }

        // Button text.
        $btn_text = $is_variable ? $s['button_text_var'] : $s['button_text'];

        // Buy Now URL.
        $buy_now_url = '#';
        if ( $s['show_buy_now'] ) {
            if ( 'checkout' === $s['buy_now_url'] ) {
                $buy_now_url = add_query_arg( array( 'add-to-cart' => $product_id ), wc_get_checkout_url() );
            } elseif ( 'cart' === $s['buy_now_url'] ) {
                $buy_now_url = add_query_arg( 'add-to-cart', $product_id, wc_get_cart_url() );
            }
        }

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="sticky_add_to_cart"
             data-wsb-sticky-atc
             data-product-id="<?php echo esc_attr( $product_id ); ?>"
             data-product-type="<?php echo esc_attr( $product_type ); ?>"
             <?php if ( $is_variable && $s['show_variations'] ) : ?>
                 data-variations="<?php echo esc_attr( $variations_json ); ?>"
             <?php endif; ?>
             style="<?php echo $css; ?>"
             aria-hidden="true"
             role="complementary">

            <div class="wsb-satc__inner">
                <?php // LEFT SECTION: image + info ?>
                <?php if ( $s['show_image'] && $thumb_url ) : ?>
                    <div class="wsb-satc__thumb">
                        <img src="<?php echo esc_url( $thumb_url ); ?>"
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
                            <span class="wsb-satc__price"><?php echo $price_html; // phpcs:ignore ?></span>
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
                        $attributes = $product->get_variation_attributes();
                        foreach ( $attributes as $attr_name => $options ) :
                            $label = wc_attribute_label( $attr_name );
                            $slug  = sanitize_title( $attr_name );
                            ?>
                            <select class="wsb-satc__select"
                                    data-wsb-satc-attribute="<?php echo esc_attr( $slug ); ?>"
                                    data-attribute_name="attribute_<?php echo esc_attr( $slug ); ?>"
                                    aria-label="<?php echo esc_attr( $label ); ?>">
                                <option value=""><?php echo esc_html( $label ); ?></option>
                                <?php foreach ( $options as $opt ) : ?>
                                    <option value="<?php echo esc_attr( $opt ); ?>"><?php echo esc_html( $opt ); ?></option>
                                <?php endforeach; ?>
                            </select>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ( $s['show_quantity'] ) : ?>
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
                    <?php if ( $s['show_buy_now'] ) : ?>
                        <a href="<?php echo esc_url( $buy_now_url ); ?>" class="wsb-satc__btn wsb-satc__btn--secondary" data-wsb-satc-buy>
                            <?php echo esc_html( $s['buy_now_text'] ); ?>
                        </a>
                    <?php endif; ?>
                </div>

                <?php // Mobile-only Buy Now — full width bar below main actions.
                if ( $s['mobile_buy_now'] ) :
                    $mobile_checkout = add_query_arg( array( 'add-to-cart' => $product_id ), wc_get_checkout_url() );
                ?>
                <div class="wsb-satc__mobile-buy">
                    <a href="<?php echo esc_url( $mobile_checkout ); ?>" class="wsb-satc__mobile-buy-btn">
                        <?php echo esc_html( $s['mobile_buy_now_text'] ); ?>
                    </a>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php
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
