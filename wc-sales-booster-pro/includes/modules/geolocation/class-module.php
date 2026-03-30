<?php
/**
 * Geolocation Module
 *
 * Detects visitor location via multiple sources (auto-detect order):
 * 1. Cookie cache (fastest)
 * 2. Cloudflare header CF-IPCountry (free, no config)
 * 3. Server GEOIP headers (if hosting provides them)
 * 4. WooCommerce GeoIP / MaxMind (if configured)
 * 5. Free API fallback (ip-api.com, cached via transient)
 *
 * Provides data to Rule Engine + optional visible message.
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
            'source'         => 'auto',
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

        $has_geo = ! empty( $geo['country_code'] );
        $message = $has_geo
            ? $this->build_message( $s['message'], $geo )
            : $s['message_alt'];

        if ( ! $s['show_message'] ) {
            // Data-only mode: output hidden div with data attributes for Rule Engine.
            if ( $has_geo ) {
                printf(
                    '<div data-wsb-module="geolocation" data-wsb-geolocation data-country="%s" data-country-code="%s" data-state="%s" data-city="%s" style="display:none"></div>',
                    esc_attr( $geo['country'] ), esc_attr( $geo['country_code'] ),
                    esc_attr( $geo['state'] ), esc_attr( $geo['city'] )
                );
            }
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
             data-source="<?php echo esc_attr( $geo['source'] ?? '' ); ?>"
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
            array( 'source' => 'auto' )
        );

        $geo = $this->get_geo_data( $config );

        return array(
            'country'      => $geo['country'] ?? '',
            'country_code' => $geo['country_code'] ?? '',
            'state'        => $geo['state'] ?? '',
            'city'         => $geo['city'] ?? '',
            'flag'         => $geo['flag'] ?? '',
            'source'       => $geo['source'] ?? '',
        );
    }

    public function is_critical() {
        return false;
    }

    /* ── Get geo data (with cookie cache) ── */

    private function get_geo_data( $config ) {
        if ( null !== $this->geo_data ) {
            return $this->geo_data;
        }

        // 1. Cookie cache (fastest).
        if ( isset( $_COOKIE['wsb_geo'] ) ) {
            $cached = json_decode( sanitize_text_field( wp_unslash( $_COOKIE['wsb_geo'] ) ), true );
            if ( is_array( $cached ) && ! empty( $cached['country_code'] ) ) {
                $this->geo_data = $this->sanitize_geo( $cached );
                $this->geo_data['source'] = 'cookie';
                return $this->geo_data;
            }
        }

        $source = is_array( $config ) ? ( $config['source'] ?? 'auto' ) : 'auto';
        $this->geo_data = $this->detect_location( $source );
        return $this->geo_data;
    }

    /* ── Detection sources ── */

    private function detect_location( $source ) {
        $data = array(
            'country' => '', 'country_code' => '',
            'state'   => '', 'city'         => '',
            'flag'    => '', 'source'       => '',
        );

        if ( 'auto' === $source ) {
            // Try sources in order of preference (fastest/free first).
            $data = $this->try_cloudflare( $data );
            if ( ! empty( $data['country_code'] ) ) return $data;

            $data = $this->try_server_headers( $data );
            if ( ! empty( $data['country_code'] ) ) return $data;

            $data = $this->try_wc_geoip( $data );
            if ( ! empty( $data['country_code'] ) ) return $data;

            $data = $this->try_free_api( $data );
            return $data;
        }

        if ( 'cloudflare' === $source ) return $this->try_cloudflare( $data );
        if ( 'wc_geoip' === $source )   return $this->try_wc_geoip( $data );
        if ( 'free_api' === $source )    return $this->try_free_api( $data );

        return $data;
    }

    /* Source: Cloudflare CF-IPCountry header (free, no config needed) */
    private function try_cloudflare( $data ) {
        $code = '';
        if ( isset( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) {
            $code = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) );
        }
        if ( $code && 'XX' !== $code && 'T1' !== $code ) {
            $data['country_code'] = strtoupper( $code );
            $data['country']      = $this->get_country_name( $data['country_code'] );
            $data['flag']         = $this->get_country_flag( $data['country_code'] );
            $data['source']       = 'cloudflare';
        }
        return $data;
    }

    /* Source: Server GeoIP headers (some hostings like Cloudways, Kinsta) */
    private function try_server_headers( $data ) {
        $code = '';
        $headers = array( 'GEOIP_COUNTRY_CODE', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_GEO_COUNTRY' );
        foreach ( $headers as $h ) {
            if ( ! empty( $_SERVER[ $h ] ) ) {
                $code = sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) );
                break;
            }
        }
        if ( $code && strlen( $code ) === 2 ) {
            $data['country_code'] = strtoupper( $code );
            $data['country']      = $this->get_country_name( $data['country_code'] );
            $data['flag']         = $this->get_country_flag( $data['country_code'] );
            $data['source']       = 'server_header';

            // Some servers also provide state/city.
            if ( ! empty( $_SERVER['GEOIP_REGION'] ) ) {
                $data['state'] = sanitize_text_field( wp_unslash( $_SERVER['GEOIP_REGION'] ) );
            }
            if ( ! empty( $_SERVER['GEOIP_CITY'] ) ) {
                $data['city'] = sanitize_text_field( wp_unslash( $_SERVER['GEOIP_CITY'] ) );
            }
        }
        return $data;
    }

    /* Source: WooCommerce GeoIP / MaxMind */
    private function try_wc_geoip( $data ) {
        if ( ! class_exists( 'WC_Geolocation' ) ) return $data;

        $geo = WC_Geolocation::geolocate_ip();
        if ( ! empty( $geo['country'] ) ) {
            $data['country_code'] = sanitize_text_field( $geo['country'] );
            $data['state']        = isset( $geo['state'] ) ? sanitize_text_field( $geo['state'] ) : '';
            $data['country']      = $this->get_country_name( $data['country_code'] );
            $data['flag']         = $this->get_country_flag( $data['country_code'] );
            $data['source']       = 'wc_geoip';
        }
        return $data;
    }

    /* Source: Free API (ip-api.com) — cached in transient to respect rate limits */
    private function try_free_api( $data ) {
        $ip = $this->get_visitor_ip();
        if ( ! $ip ) return $data;

        $transient_key = 'wsb_geo_' . md5( $ip );
        $cached = get_transient( $transient_key );

        if ( false !== $cached && is_array( $cached ) ) {
            return array_merge( $data, $cached );
        }

        // ip-api.com: free for non-commercial, 45 req/min. Uses HTTP (not HTTPS on free tier).
        $response = wp_remote_get( 'http://ip-api.com/json/' . $ip . '?fields=status,country,countryCode,regionName,city', array(
            'timeout'   => 3,
            'sslverify' => false,
        ) );

        if ( is_wp_error( $response ) ) return $data;

        $body = json_decode( wp_remote_retrieve_body( $response ), true );
        if ( ! is_array( $body ) || ( $body['status'] ?? '' ) !== 'success' ) return $data;

        $data['country_code'] = sanitize_text_field( $body['countryCode'] ?? '' );
        $data['country']      = sanitize_text_field( $body['country'] ?? '' );
        $data['state']        = sanitize_text_field( $body['regionName'] ?? '' );
        $data['city']         = sanitize_text_field( $body['city'] ?? '' );
        $data['flag']         = $this->get_country_flag( $data['country_code'] );
        $data['source']       = 'free_api';

        // Cache for 24 hours to respect rate limits.
        set_transient( $transient_key, $data, DAY_IN_SECONDS );

        return $data;
    }

    /* ── Helpers ── */

    private function get_visitor_ip() {
        $headers = array( 'HTTP_CF_CONNECTING_IP', 'HTTP_X_FORWARDED_FOR', 'HTTP_X_REAL_IP', 'REMOTE_ADDR' );
        foreach ( $headers as $h ) {
            if ( ! empty( $_SERVER[ $h ] ) ) {
                $ip = sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) );
                // X-Forwarded-For can have multiple IPs, take the first.
                if ( strpos( $ip, ',' ) !== false ) {
                    $ip = trim( explode( ',', $ip )[0] );
                }
                if ( filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE ) ) {
                    return $ip;
                }
            }
        }
        return '';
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
            'source'       => sanitize_text_field( $data['source'] ?? '' ),
        );
    }
}
