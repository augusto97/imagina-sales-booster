<?php
/**
 * Sticky Add to Cart Module
 *
 * Fixed bar at the bottom of the viewport that appears when the user scrolls
 * past the original add-to-cart button. Shows product thumbnail, name, price,
 * quantity selector, variation selectors, and an add-to-cart button.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Sticky_Add_To_Cart {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'sticky_add_to_cart';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'position'          => 'bottom',
        'show_image'        => true,
        'show_price'        => true,
        'show_quantity'     => true,
        'show_variations'   => true,
        'button_text'       => '',
        'colors'            => array(
            'background'   => '#ffffff',
            'text'         => '#111827',
            'button_bg'    => '#4F46E5',
            'button_text'  => '#ffffff',
            'border'       => '#E5E7EB',
        ),
        'device_visibility' => array(
            'desktop' => true,
            'tablet'  => true,
            'mobile'  => true,
        ),
    );

    /**
     * Render the sticky add-to-cart bar in the footer.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $visibility = wp_parse_args(
            isset( $config['device_visibility'] ) ? $config['device_visibility'] : array(),
            $this->defaults['device_visibility']
        );

        $button_text = ! empty( $config['button_text'] )
            ? $config['button_text']
            : __( 'Add to Cart', 'wsb-pro' );

        $product_id   = $product->get_id();
        $product_name = $product->get_name();
        $product_type = $product->get_type();
        $price_html   = $product->get_price_html();

        // Build device visibility classes.
        $device_classes = array();
        if ( ! $visibility['desktop'] ) {
            $device_classes[] = 'wsb-sticky-atc--hide-desktop';
        }
        if ( ! $visibility['tablet'] ) {
            $device_classes[] = 'wsb-sticky-atc--hide-tablet';
        }
        if ( ! $visibility['mobile'] ) {
            $device_classes[] = 'wsb-sticky-atc--hide-mobile';
        }

        $wrapper_class = 'wsb-sticky-atc wsb-sticky-atc--' . esc_attr( $config['position'] );
        if ( ! empty( $device_classes ) ) {
            $wrapper_class .= ' ' . implode( ' ', $device_classes );
        }

        // Build inline CSS variables.
        $inline_style = sprintf(
            '--wsb-satc-bg:%s;--wsb-satc-text:%s;--wsb-satc-btn-bg:%s;--wsb-satc-btn-text:%s;--wsb-satc-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['button_bg'] ),
            esc_attr( $colors['button_text'] ),
            esc_attr( $colors['border'] )
        );

        // Thumbnail URL.
        $thumbnail_url = '';
        if ( $config['show_image'] ) {
            $image_id = $product->get_image_id();
            if ( $image_id ) {
                $image_src     = wp_get_attachment_image_src( $image_id, 'woocommerce_gallery_thumbnail' );
                $thumbnail_url = $image_src ? $image_src[0] : '';
            }
        }

        // Variations data for variable products.
        $is_variable   = 'variable' === $product_type;
        $variations_json = '';
        if ( $is_variable && $config['show_variations'] ) {
            $available_variations = $product->get_available_variations();
            $attributes           = $product->get_variation_attributes();
            $variations_json      = wp_json_encode( array(
                'variations' => $available_variations,
                'attributes' => $attributes,
            ) );
        }

        ?>
        <div class="<?php echo esc_attr( $wrapper_class ); ?>"
             data-wsb-module="sticky_add_to_cart"
             data-wsb-sticky-atc
             data-product-id="<?php echo esc_attr( $product_id ); ?>"
             data-product-type="<?php echo esc_attr( $product_type ); ?>"
             <?php if ( $is_variable && $config['show_variations'] ) : ?>
                 data-variations="<?php echo esc_attr( $variations_json ); ?>"
             <?php endif; ?>
             style="<?php echo $inline_style; ?>"
             aria-label="<?php esc_attr_e( 'Sticky add to cart bar', 'wsb-pro' ); ?>"
             role="complementary"
             aria-hidden="true">

            <div class="wsb-sticky-atc__inner">
                <?php if ( $config['show_image'] && $thumbnail_url ) : ?>
                    <div class="wsb-sticky-atc__image">
                        <img src="<?php echo esc_url( $thumbnail_url ); ?>"
                             alt="<?php echo esc_attr( $product_name ); ?>"
                             width="50" height="50" loading="lazy" />
                    </div>
                <?php endif; ?>

                <div class="wsb-sticky-atc__info">
                    <span class="wsb-sticky-atc__name"><?php echo esc_html( $product_name ); ?></span>
                    <?php if ( $config['show_price'] ) : ?>
                        <span class="wsb-sticky-atc__price"><?php echo $price_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WooCommerce price HTML. ?></span>
                    <?php endif; ?>
                </div>

                <?php if ( $is_variable && $config['show_variations'] ) : ?>
                    <div class="wsb-sticky-atc__variations">
                        <?php
                        $attributes = $product->get_variation_attributes();
                        foreach ( $attributes as $attribute_name => $options ) :
                            $attr_label = wc_attribute_label( $attribute_name );
                            $attr_slug  = sanitize_title( $attribute_name );
                            ?>
                            <select class="wsb-sticky-atc__select"
                                    data-wsb-satc-attribute="<?php echo esc_attr( $attr_slug ); ?>"
                                    data-attribute_name="attribute_<?php echo esc_attr( $attr_slug ); ?>"
                                    aria-label="<?php echo esc_attr( $attr_label ); ?>">
                                <option value=""><?php echo esc_html( $attr_label ); ?></option>
                                <?php foreach ( $options as $option ) : ?>
                                    <option value="<?php echo esc_attr( $option ); ?>">
                                        <?php echo esc_html( $option ); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <?php if ( $config['show_quantity'] ) : ?>
                    <div class="wsb-sticky-atc__quantity">
                        <button type="button" class="wsb-sticky-atc__qty-btn" data-wsb-satc-qty-minus aria-label="<?php esc_attr_e( 'Decrease quantity', 'wsb-pro' ); ?>">−</button>
                        <input type="number"
                               class="wsb-sticky-atc__qty-input"
                               data-wsb-satc-qty
                               value="1"
                               min="1"
                               max="<?php echo esc_attr( $product->get_max_purchase_quantity() > 0 ? $product->get_max_purchase_quantity() : '' ); ?>"
                               step="1"
                               aria-label="<?php esc_attr_e( 'Quantity', 'wsb-pro' ); ?>" />
                        <button type="button" class="wsb-sticky-atc__qty-btn" data-wsb-satc-qty-plus aria-label="<?php esc_attr_e( 'Increase quantity', 'wsb-pro' ); ?>">+</button>
                    </div>
                <?php endif; ?>

                <button type="button"
                        class="wsb-sticky-atc__button"
                        data-wsb-satc-add
                        aria-label="<?php echo esc_attr( $button_text ); ?>">
                    <?php echo esc_html( $button_text ); ?>
                </button>
            </div>
        </div>
        <?php
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        return array(
            'in_stock'  => $product->is_in_stock(),
            'price_html' => $product->get_price_html(),
        );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }
}
