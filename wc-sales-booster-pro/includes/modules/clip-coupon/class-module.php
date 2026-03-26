<?php
/**
 * Clip Coupon Module
 *
 * Amazon-style clip coupon checkbox below price. Finds applicable WooCommerce
 * coupons with _wsb_clip_coupon meta, renders a clippable checkbox, and applies
 * the coupon via AJAX.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Clip_Coupon {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'clip_coupon';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'button_text_clip'    => 'Coupon available: Save {amount}',
        'button_text_clipped' => 'Coupon applied!',
        'button_text_expired' => 'Coupon expired',
        'colors'              => array(
            'background'    => '#F0FDF4',
            'border'        => '#86EFAC',
            'text'          => '#166534',
            'clipped_bg'    => '#DCFCE7',
            'clipped_text'  => '#15803D',
            'checkbox'      => '#16A34A',
        ),
    );

    /**
     * Render the clip coupon on the frontend.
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

        $product_id = $product->get_id();
        $coupons    = $this->get_clip_coupons( $product );

        if ( empty( $coupons ) ) {
            return;
        }

        $inline_style = sprintf(
            '--wsb-cc-bg:%s;--wsb-cc-border:%s;--wsb-cc-text:%s;--wsb-cc-clipped-bg:%s;--wsb-cc-clipped-text:%s;--wsb-cc-checkbox:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['clipped_bg'] ),
            esc_attr( $colors['clipped_text'] ),
            esc_attr( $colors['checkbox'] )
        );

        foreach ( $coupons as $coupon_data ) :
            $coupon      = $coupon_data['coupon'];
            $coupon_code = $coupon->get_code();
            $savings     = $coupon_data['savings_display'];
            $already     = $coupon_data['already_applied'];

            $clip_text = str_replace( '{amount}', $savings, $config['button_text_clip'] );

            ?>
            <div class="wsb-clip-coupon <?php echo $already ? 'wsb-clip-coupon--clipped' : ''; ?>"
                 data-wsb-module="clip_coupon"
                 data-wsb-clip-coupon
                 data-coupon-code="<?php echo esc_attr( $coupon_code ); ?>"
                 data-product-id="<?php echo esc_attr( $product_id ); ?>"
                 data-nonce="<?php echo esc_attr( wp_create_nonce( 'wsb_clip_coupon' ) ); ?>"
                 data-ajax-url="<?php echo esc_attr( admin_url( 'admin-ajax.php' ) ); ?>"
                 data-text-clip="<?php echo esc_attr( $clip_text ); ?>"
                 data-text-clipped="<?php echo esc_attr( $config['button_text_clipped'] ); ?>"
                 style="<?php echo $inline_style; ?>"
                 role="region"
                 aria-label="<?php esc_attr_e( 'Clip coupon', 'wsb-pro' ); ?>">

                <label class="wsb-clip-coupon__label">
                    <span class="wsb-clip-coupon__checkbox-wrap">
                        <input class="wsb-clip-coupon__checkbox"
                               type="checkbox"
                               data-wsb-cc-checkbox
                               <?php checked( $already ); ?>
                               <?php disabled( $already ); ?>
                               aria-label="<?php echo esc_attr( $clip_text ); ?>" />
                        <span class="wsb-clip-coupon__checkmark" aria-hidden="true">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                                <path d="M2 6L5 9L10 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </span>

                    <span class="wsb-clip-coupon__text" data-wsb-cc-text>
                        <?php if ( $already ) : ?>
                            <?php echo esc_html( $config['button_text_clipped'] ); ?>
                        <?php else : ?>
                            <?php echo esc_html( $clip_text ); ?>
                        <?php endif; ?>
                    </span>
                </label>

                <span class="wsb-clip-coupon__spinner" data-wsb-cc-spinner aria-hidden="true" style="display:none;"></span>
            </div>
            <?php
        endforeach;
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        $coupons = $this->get_clip_coupons( $product );
        $data    = array();

        foreach ( $coupons as $coupon_data ) {
            $data[] = array(
                'code'    => $coupon_data['coupon']->get_code(),
                'savings' => $coupon_data['savings_display'],
                'applied' => $coupon_data['already_applied'],
            );
        }

        return array( 'coupons' => $data );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }

    /**
     * Find WooCommerce coupons applicable to this product that have clip coupon enabled.
     *
     * @param WC_Product $product The current product.
     * @return array Array of coupon data arrays.
     */
    private function get_clip_coupons( $product ) {
        $cache_key = 'wsb_clip_coupons_' . $product->get_id();
        $cached    = wp_cache_get( $cache_key, 'wsb' );

        if ( false !== $cached ) {
            return $cached;
        }

        $coupon_posts = get_posts( array(
            'post_type'      => 'shop_coupon',
            'post_status'    => 'publish',
            'posts_per_page' => 5,
            'meta_query'     => array(
                array(
                    'key'   => '_wsb_clip_coupon',
                    'value' => 'yes',
                ),
            ),
        ) );

        $result = array();

        foreach ( $coupon_posts as $coupon_post ) {
            $coupon = new WC_Coupon( $coupon_post->ID );

            if ( ! $this->is_coupon_valid_for_product( $coupon, $product ) ) {
                continue;
            }

            $savings_display = $this->get_savings_display( $coupon, $product );
            $already_applied = $this->is_already_applied( $coupon );

            $result[] = array(
                'coupon'          => $coupon,
                'savings_display' => $savings_display,
                'already_applied' => $already_applied,
            );
        }

        wp_cache_set( $cache_key, $result, 'wsb', 300 );

        return $result;
    }

    /**
     * Check if a coupon is valid for a specific product.
     *
     * @param WC_Coupon  $coupon  The coupon.
     * @param WC_Product $product The product.
     * @return bool
     */
    private function is_coupon_valid_for_product( $coupon, $product ) {
        $product_ids  = $coupon->get_product_ids();
        $excluded_ids = $coupon->get_excluded_product_ids();
        $product_id   = $product->get_id();

        // If coupon is restricted to specific products, check inclusion.
        if ( ! empty( $product_ids ) && ! in_array( $product_id, $product_ids, true ) ) {
            return false;
        }

        // Check exclusion.
        if ( in_array( $product_id, $excluded_ids, true ) ) {
            return false;
        }

        // Check expiry date.
        $expiry = $coupon->get_date_expires();
        if ( $expiry && $expiry->getTimestamp() < time() ) {
            return false;
        }

        // Check usage limit.
        if ( $coupon->get_usage_limit() > 0 && $coupon->get_usage_count() >= $coupon->get_usage_limit() ) {
            return false;
        }

        return true;
    }

    /**
     * Get a human-readable savings display for a coupon.
     *
     * @param WC_Coupon  $coupon  The coupon.
     * @param WC_Product $product The product.
     * @return string Formatted savings string.
     */
    private function get_savings_display( $coupon, $product ) {
        $type   = $coupon->get_discount_type();
        $amount = $coupon->get_amount();

        if ( 'percent' === $type ) {
            return $amount . '%';
        }

        return wc_price( $amount );
    }

    /**
     * Check if the coupon is already applied in the current cart.
     *
     * @param WC_Coupon $coupon The coupon.
     * @return bool
     */
    private function is_already_applied( $coupon ) {
        if ( ! WC()->cart ) {
            return false;
        }

        $applied = WC()->cart->get_applied_coupons();

        return in_array( $coupon->get_code(), $applied, true );
    }
}
