<?php
/**
 * Geolocation Module
 *
 * Detects visitor location (IP → country/state/city), provides data to Rule Engine,
 * and optionally displays a personalized shipping/location message.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Geolocation {

    const MODULE_ID = 'geolocation';

    private $geo_data = null;

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'source'         => 'wc_geoip',
            'show_message'   => true,
            'message'        => __( 'Shipping to {country} available {flag}', 'wsb-pro' ),
            'message_alt'    => __( 'We ship worldwide 🌎', 'wsb-pro' ),
            'show_icon'      => true,
            'cache_hours'    => 24,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'          => 'card',
            'bg_color'       => '#EFF6FF',
            'text_color'     => '#1E40AF',
            'icon_color'     => '#3B82F6',
            'border_color'   => '#3B82F6',
            'border_radius'  => '6',
            'size'           => 'medium',
        ) );

        $geo = $this->get_geo_data( $s );

        // If no geo data detected and no message to show, render nothing visible
        // but still output the data attributes for the Rule Engine.
        $has_geo  = ! empty( $geo['country_code'] );
        $message  = $has_geo
            ? $this->build_message( $s['message'], $geo )
            : $s['message_alt'];

        if ( ! $s['show_message'] && ! $has_geo ) {
            return;
        }

        $style = sanitize_html_class( $d['style'] );
        $size  = sanitize_html_class( $d['size'] );

        $css = sprintf(
            '--wsb-geo-bg:%s;--wsb-geo-text:%s;--wsb-geo-icon:%s;--wsb-geo-border:%s;--wsb-geo-radius:%spx;',
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['text_color'] ),
            esc_attr( $d['icon_color'] ),
            esc_attr( $d['border_color'] ),
            (int) $d['border_radius']
        );

        $js_data = wp_json_encode( array(
            'cacheHours' => absint( $s['cache_hours'] ),
            'message'    => $s['message'],
        ) );

        $classes = array( 'wsb-geo', 'wsb-geo--' . $style, 'wsb-geo--size-' . $size );

        // Hidden by default if show_message is off — just provides data.
        if ( ! $s['show_message'] ) {
            $classes[] = 'wsb-geo--hidden';
        }

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="geolocation"
             data-wsb-geolocation
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-wsb-config="<?php echo esc_attr( $js_data ); ?>"
             data-country="<?php echo esc_attr( $geo['country'] ); ?>"
             data-country-code="<?php echo esc_attr( $geo['country_code'] ); ?>"
             data-state="<?php echo esc_attr( $geo['state'] ); ?>"
             data-city="<?php echo esc_attr( $geo['city'] ); ?>"
             style="<?php echo $css; ?>"
             role="status">

            <?php if ( $s['show_message'] ) : ?>
                <?php if ( $s['show_icon'] ) : ?>
                    <span class="wsb-geo__icon" aria-hidden="true">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                    </span>
                <?php endif; ?>
                <span class="wsb-geo__text" data-wsb-geo-text>
                    <?php echo esc_html( $message ); ?>
                </span>
            <?php endif; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) {
        $config = wp_parse_args(
            get_option( 'wsb_module_geolocation', array() ),
            array( 'source' => 'wc_geoip' )
        );

        $geo = $this->get_geo_data( $config );

        return array(
            'country'      => $geo['country'] ?? '',
            'country_code' => $geo['country_code'] ?? '',
            'state'        => $geo['state'] ?? '',
            'city'         => $geo['city'] ?? '',
            'flag'         => $geo['flag'] ?? '',
        );
    }

    public function is_critical() {
        return false;
    }

    private function get_geo_data( $config ) {
        if ( null !== $this->geo_data ) {
            return $this->geo_data;
        }

        // Check cookie cache.
        if ( isset( $_COOKIE['wsb_geo'] ) ) {
            $cached = json_decode( sanitize_text_field( wp_unslash( $_COOKIE['wsb_geo'] ) ), true );
            if ( is_array( $cached ) && ! empty( $cached['country_code'] ) ) {
                $this->geo_data = $this->sanitize_geo( $cached );
                return $this->geo_data;
            }
        }

        $source = is_array( $config ) ? ( $config['source'] ?? 'wc_geoip' ) : 'wc_geoip';
        $this->geo_data = $this->detect_location( $source );
        return $this->geo_data;
    }

    private function detect_location( $source ) {
        $data = array(
            'country' => '', 'country_code' => '',
            'state'   => '', 'city'         => '', 'flag' => '',
        );

        if ( class_exists( 'WC_Geolocation' ) ) {
            $geo = WC_Geolocation::geolocate_ip();
            if ( ! empty( $geo['country'] ) ) {
                $data['country_code'] = sanitize_text_field( $geo['country'] );
                $data['state']        = isset( $geo['state'] ) ? sanitize_text_field( $geo['state'] ) : '';
                $data['country']      = $this->get_country_name( $data['country_code'] );
                $data['flag']         = $this->get_country_flag( $data['country_code'] );
            }
        }

        return $data;
    }

    private function build_message( $template, $geo ) {
        return str_replace(
            array( '{country}', '{country_code}', '{state}', '{city}', '{flag}' ),
            array( $geo['country'], $geo['country_code'], $geo['state'], $geo['city'], $geo['flag'] ),
            $template
        );
    }

    private function get_country_name( $code ) {
        if ( function_exists( 'WC' ) && WC()->countries ) {
            $countries = WC()->countries->get_countries();
            return $countries[ $code ] ?? $code;
        }
        return $code;
    }

    private function get_country_flag( $code ) {
        if ( strlen( $code ) !== 2 ) return '';
        $code = strtoupper( $code );
        return mb_chr( 127397 + mb_ord( $code[0] ) ) . mb_chr( 127397 + mb_ord( $code[1] ) );
    }

    private function sanitize_geo( $data ) {
        return array(
            'country'      => sanitize_text_field( $data['country'] ?? '' ),
            'country_code' => sanitize_text_field( $data['country_code'] ?? '' ),
            'state'        => sanitize_text_field( $data['state'] ?? '' ),
            'city'         => sanitize_text_field( $data['city'] ?? '' ),
            'flag'         => sanitize_text_field( $data['flag'] ?? '' ),
        );
    }
}
