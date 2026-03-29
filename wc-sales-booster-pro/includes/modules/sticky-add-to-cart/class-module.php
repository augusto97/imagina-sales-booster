<?php
/**
 * Sticky Add to Cart Module
 *
 * Fixed bar that appears when user scrolls past the original add-to-cart button.
 * Inspired by Amazon, Temu, AliExpress, and MercadoLibre sticky bars.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Sticky_Add_To_Cart {

    const MODULE_ID = 'sticky_add_to_cart';

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'position'         => 'bottom',
            'show_image'       => true,
            'show_name'        => true,
            'show_price'       => true,
            'show_quantity'    => true,
            'show_variations'  => true,
            'show_rating'      => false,
            'button_text'      => __( 'Add to Cart', 'wsb-pro' ),
            'button_text_var'  => __( 'Select Options', 'wsb-pro' ),
            'hide_desktop'     => false,
            'hide_tablet'      => false,
            'hide_mobile'      => false,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'            => 'default',
            'bg_color'         => '#FFFFFF',
            'text_color'       => '#111827',
            'price_color'      => '#111827',
            'button_bg'        => '#4F46E5',
            'button_text'      => '#FFFFFF',
            'button_hover'     => '#4338CA',
            'border_color'     => '#E5E7EB',
            'shadow'           => 'medium',
            'height'           => 'auto',
            'button_radius'    => '6',
        ) );

        $product_id   = $product->get_id();
        $product_name = $product->get_name();
        $product_type = $product->get_type();
        $price_html   = $product->get_price_html();
        $is_variable  = 'variable' === $product_type;

        // Device visibility classes.
        $classes = array( 'wsb-satc', 'wsb-satc--' . sanitize_html_class( $s['position'] ) );
        $classes[] = 'wsb-satc--' . sanitize_html_class( $d['style'] );

        if ( $s['hide_desktop'] )  $classes[] = 'wsb-satc--hide-desktop';
        if ( $s['hide_tablet'] )   $classes[] = 'wsb-satc--hide-tablet';
        if ( $s['hide_mobile'] )   $classes[] = 'wsb-satc--hide-mobile';

        $shadow_map = array(
            'none'   => 'none',
            'small'  => '0 -1px 3px rgba(0,0,0,0.06)',
            'medium' => '0 -2px 10px rgba(0,0,0,0.08)',
            'large'  => '0 -4px 20px rgba(0,0,0,0.12)',
        );
        $shadow_val = $shadow_map[ $d['shadow'] ] ?? $shadow_map['medium'];
        if ( 'top' === $s['position'] ) {
            $shadow_val = str_replace( '-', '', $shadow_val );
        }

        // Build CSS vars.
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

        // Variations data.
        $variations_json = '';
        if ( $is_variable && $s['show_variations'] ) {
            $variations_json = wp_json_encode( array(
                'variations' => $product->get_available_variations(),
                'attributes' => $product->get_variation_attributes(),
            ) );
        }

        // Button text depends on product type.
        $btn_text = $is_variable ? $s['button_text_var'] : $s['button_text'];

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
                <?php if ( $s['show_image'] && $thumb_url ) : ?>
                    <div class="wsb-satc__thumb">
                        <img src="<?php echo esc_url( $thumb_url ); ?>"
                             alt="<?php echo esc_attr( $product_name ); ?>"
                             width="48" height="48" loading="lazy" />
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
                        <?php echo $rating_html; // phpcs:ignore ?>
                    </span>
                </div>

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

                <button type="button" class="wsb-satc__btn" data-wsb-satc-add>
                    <?php echo esc_html( $btn_text ); ?>
                </button>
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
