<?php
/**
 * Clip Coupon Module
 *
 * Amazon-style "clip coupon" checkbox on the product page.
 * Uses native WooCommerce coupons marked with _wsb_clip_coupon = yes.
 * Applies coupon via AJAX without page reload.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Clip_Coupon {

    const MODULE_ID = 'clip_coupon';

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'text_available'  => __( 'Coupon available: Save {amount}', 'wsb-pro' ),
            'text_applied'    => __( 'Coupon applied!', 'wsb-pro' ),
            'text_error'      => __( 'Could not apply coupon', 'wsb-pro' ),
            'badge_label'     => __( 'Coupon', 'wsb-pro' ),
            'badge_applied'   => __( 'Applied', 'wsb-pro' ),
            'clip_label'      => __( 'Clip', 'wsb-pro' ),
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'       => 'default',
            'bg_color'    => '#F0FDF4',
            'border_color' => '#86EFAC',
            'text_color'  => '#166534',
            'check_color' => '#16A34A',
        ) );

        $coupons = $this->get_clip_coupons( $product );
        if ( empty( $coupons ) ) return;

        $style = sanitize_html_class( $d['style'] );
        $css = sprintf(
            '--wsb-cc-bg:%s;--wsb-cc-border:%s;--wsb-cc-text:%s;--wsb-cc-check:%s;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['border_color'] ),
            esc_attr( $d['text_color'] ), esc_attr( $d['check_color'] )
        );

        $ajax_url = admin_url( 'admin-ajax.php' );
        $nonce    = wp_create_nonce( 'wsb_clip_coupon' );

        foreach ( $coupons as $cd ) :
            $coupon = $cd['coupon'];
            $code   = $coupon->get_code();
            $amount = $cd['savings'];
            $applied = $cd['applied'];
            $text   = str_replace( '{amount}', $amount, $s['text_available'] );
        ?>
            <div class="wsb-cc wsb-cc--<?php echo esc_attr( $style ); ?><?php echo $applied ? ' wsb-cc--clipped' : ''; ?>"
                 data-wsb-module="clip_coupon"
                 data-wsb-cc
                 data-code="<?php echo esc_attr( $code ); ?>"
                 data-ajax="<?php echo esc_attr( $ajax_url ); ?>"
                 data-nonce="<?php echo esc_attr( $nonce ); ?>"
                 data-text-clip="<?php echo esc_attr( $text ); ?>"
                 data-text-done="<?php echo esc_attr( $s['text_applied'] ); ?>"
                 data-text-error="<?php echo esc_attr( $s['text_error'] ); ?>"
                 data-badge="<?php echo esc_attr( $s['badge_label'] ); ?>"
                 data-badge-done="<?php echo esc_attr( $s['badge_applied'] ); ?>"
                 data-clip-label="<?php echo esc_attr( $s['clip_label'] ); ?>"
                 style="<?php echo $css; ?>">

                <label class="wsb-cc__label" data-clip-label="<?php echo esc_attr( $s['clip_label'] ); ?>">
                    <span class="wsb-cc__box">
                        <input class="wsb-cc__input" type="checkbox" data-wsb-cc-check
                            <?php checked( $applied ); ?> <?php disabled( $applied ); ?> />
                        <span class="wsb-cc__tick">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none">
                                <path d="M2 6L5 9L10 3" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                        </span>
                    </span>
                    <span class="wsb-cc__text" data-wsb-cc-text>
                        <?php echo esc_html( $applied ? $s['text_applied'] : $text ); ?>
                    </span>
                </label>

                <span class="wsb-cc__spinner" data-wsb-cc-spin style="display:none"></span>
            </div>
        <?php endforeach;
    }

    public function get_ajax_data( $product ) {
        return array();
    }

    public function is_critical() {
        return true;
    }

    /**
     * Register the AJAX handler for applying coupons + WC coupon meta field.
     */
    public static function register_hooks(): void {
        // AJAX: apply coupon.
        add_action( 'wp_ajax_wsb_clip_coupon', array( __CLASS__, 'ajax_apply_coupon' ) );
        add_action( 'wp_ajax_nopriv_wsb_clip_coupon', array( __CLASS__, 'ajax_apply_coupon' ) );
    }

    public static function ajax_apply_coupon(): void {
        check_ajax_referer( 'wsb_clip_coupon', 'nonce' );

        $code = isset( $_POST['coupon_code'] ) ? sanitize_text_field( wp_unslash( $_POST['coupon_code'] ) ) : '';
        if ( empty( $code ) ) {
            wp_send_json_error( array( 'message' => __( 'No coupon code provided.', 'wsb-pro' ) ) );
        }

        if ( ! WC()->cart ) {
            WC()->initialize_session();
            WC()->initialize_cart();
        }

        $result = WC()->cart->apply_coupon( $code );

        if ( $result ) {
            wp_send_json_success( array( 'message' => __( 'Coupon applied!', 'wsb-pro' ) ) );
        } else {
            $notices = wc_get_notices( 'error' );
            $msg = ! empty( $notices ) ? wp_strip_all_tags( $notices[0]['notice'] ?? '' ) : __( 'Could not apply coupon.', 'wsb-pro' );
            wc_clear_notices();
            wp_send_json_error( array( 'message' => $msg ) );
        }
    }

    private function get_clip_coupons( $product ) {
        $posts = get_posts( array(
            'post_type'      => 'shop_coupon',
            'post_status'    => 'publish',
            'posts_per_page' => 3,
            'meta_query'     => array(
                array( 'key' => '_wsb_clip_coupon', 'value' => 'yes' ),
            ),
        ) );

        $result = array();
        foreach ( $posts as $p ) {
            $coupon = new WC_Coupon( $p->ID );
            if ( ! $this->is_valid_for_product( $coupon, $product ) ) continue;

            $result[] = array(
                'coupon'  => $coupon,
                'savings' => $this->format_savings( $coupon, $product ),
                'applied' => $this->is_applied( $coupon ),
            );
        }
        return $result;
    }

    private function is_valid_for_product( $coupon, $product ) {
        $pid = $product->get_id();
        $ids = $coupon->get_product_ids();
        $excluded = $coupon->get_excluded_product_ids();

        if ( ! empty( $ids ) && ! in_array( $pid, $ids, true ) ) return false;
        if ( in_array( $pid, $excluded, true ) ) return false;

        $expiry = $coupon->get_date_expires();
        if ( $expiry && $expiry->getTimestamp() < time() ) return false;

        if ( $coupon->get_usage_limit() > 0 && $coupon->get_usage_count() >= $coupon->get_usage_limit() ) return false;

        return true;
    }

    private function format_savings( $coupon, $product ) {
        $type = $coupon->get_discount_type();
        $amount = $coupon->get_amount();
        if ( 'percent' === $type ) return $amount . '%';
        return html_entity_decode( wp_strip_all_tags( wc_price( $amount ) ) );
    }

    private function is_applied( $coupon ) {
        if ( ! WC()->cart ) return false;
        return in_array( $coupon->get_code(), WC()->cart->get_applied_coupons(), true );
    }
}
