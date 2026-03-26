<?php
/**
 * Geolocation Module
 *
 * Detects visitor location (IP -> country/state/city), provides data to Rule Engine,
 * and optionally displays a personalized shipping message.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Geolocation {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'geolocation';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'source'       => 'wc_geoip', // wc_geoip | maxmind | manual
        'message'      => 'Shipping to {country} available {flag}',
        'show_message' => true,
        'cache_hours'  => 24,
        'colors'       => array(
            'background' => '#eff6ff',
            'text'       => '#1e40af',
            'icon'       => '#3b82f6',
            'border'     => '#3b82f6',
        ),
    );

    /**
     * Cached geo data for the current request.
     *
     * @var array|null
     */
    private $geo_data = null;

    /**
     * Render the geolocation message on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        if ( ! $config['show_message'] ) {
            return;
        }

        $geo = $this->get_geo_data( $config );

        if ( empty( $geo['country'] ) ) {
            return;
        }

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $message = $this->build_message( $config['message'], $geo );

        $inline_style = sprintf(
            '--wsb-geo-bg:%s;--wsb-geo-text:%s;--wsb-geo-icon:%s;--wsb-geo-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['border'] )
        );

        $js_data = wp_json_encode( array(
            'cacheHours' => absint( $config['cache_hours'] ),
            'message'    => $config['message'],
        ) );

        ?>
        <div class="wsb-geolocation"
             data-wsb-module="geolocation"
             data-wsb-geolocation
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-wsb-config="<?php echo esc_attr( $js_data ); ?>"
             data-country="<?php echo esc_attr( $geo['country'] ); ?>"
             data-country-code="<?php echo esc_attr( $geo['country_code'] ); ?>"
             data-state="<?php echo esc_attr( $geo['state'] ); ?>"
             data-city="<?php echo esc_attr( $geo['city'] ); ?>"
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Shipping availability for your location', 'wsb-pro' ); ?>">

            <span class="wsb-geolocation__icon" aria-hidden="true">
                <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0 1 18 0z"/>
                    <circle cx="12" cy="10" r="3"/>
                </svg>
            </span>

            <span class="wsb-geolocation__text" data-wsb-geo-text>
                <?php echo esc_html( $message ); ?>
            </span>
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
        $config = wp_parse_args(
            get_option( 'wsb_module_geolocation', array() ),
            $this->defaults
        );

        $geo = $this->get_geo_data( $config );

        return array(
            'country'      => isset( $geo['country'] ) ? $geo['country'] : '',
            'country_code' => isset( $geo['country_code'] ) ? $geo['country_code'] : '',
            'state'        => isset( $geo['state'] ) ? $geo['state'] : '',
            'city'         => isset( $geo['city'] ) ? $geo['city'] : '',
            'flag'         => isset( $geo['flag'] ) ? $geo['flag'] : '',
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

    /**
     * Get geolocation data for the current visitor.
     *
     * Checks cookie cache first, then falls back to geolocation source.
     *
     * @param array $config Module configuration.
     * @return array {country, country_code, state, city, flag}
     */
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

        $geo = $this->detect_location( $config['source'] );
        $this->geo_data = $geo;

        return $geo;
    }

    /**
     * Detect visitor location from the configured source.
     *
     * @param string $source Geolocation source.
     * @return array
     */
    private function detect_location( $source ) {
        $data = array(
            'country'      => '',
            'country_code' => '',
            'state'        => '',
            'city'         => '',
            'flag'         => '',
        );

        if ( 'wc_geoip' === $source && class_exists( 'WC_Geolocation' ) ) {
            $geo = WC_Geolocation::geolocate_ip();

            if ( ! empty( $geo['country'] ) ) {
                $data['country_code'] = sanitize_text_field( $geo['country'] );
                $data['state']        = isset( $geo['state'] ) ? sanitize_text_field( $geo['state'] ) : '';
                $data['country']      = $this->get_country_name( $data['country_code'] );
                $data['flag']         = $this->get_country_flag( $data['country_code'] );
            }
        } elseif ( 'maxmind' === $source && class_exists( 'WC_Geolocation' ) ) {
            // MaxMind is used through WooCommerce's geolocation as well.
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

    /**
     * Build the display message from template and geo data.
     *
     * @param string $template Message template.
     * @param array  $geo      Geolocation data.
     * @return string
     */
    private function build_message( $template, $geo ) {
        $replacements = array(
            '{country}'      => $geo['country'],
            '{country_code}' => $geo['country_code'],
            '{state}'        => $geo['state'],
            '{city}'         => $geo['city'],
            '{flag}'         => $geo['flag'],
        );

        return str_replace( array_keys( $replacements ), array_values( $replacements ), $template );
    }

    /**
     * Get the full country name from a country code.
     *
     * @param string $code ISO country code.
     * @return string
     */
    private function get_country_name( $code ) {
        if ( function_exists( 'WC' ) && WC()->countries ) {
            $countries = WC()->countries->get_countries();
            return isset( $countries[ $code ] ) ? $countries[ $code ] : $code;
        }
        return $code;
    }

    /**
     * Get a country flag emoji from a country code.
     *
     * @param string $code ISO 2-letter country code.
     * @return string Flag emoji.
     */
    private function get_country_flag( $code ) {
        if ( strlen( $code ) !== 2 ) {
            return '';
        }

        $code  = strtoupper( $code );
        $first = mb_chr( 127397 + mb_ord( $code[0] ) );
        $second = mb_chr( 127397 + mb_ord( $code[1] ) );

        return $first . $second;
    }

    /**
     * Sanitize geo data array.
     *
     * @param array $data Raw geo data.
     * @return array Sanitized data.
     */
    private function sanitize_geo( $data ) {
        return array(
            'country'      => isset( $data['country'] ) ? sanitize_text_field( $data['country'] ) : '',
            'country_code' => isset( $data['country_code'] ) ? sanitize_text_field( $data['country_code'] ) : '',
            'state'        => isset( $data['state'] ) ? sanitize_text_field( $data['state'] ) : '',
            'city'         => isset( $data['city'] ) ? sanitize_text_field( $data['city'] ) : '',
            'flag'         => isset( $data['flag'] ) ? sanitize_text_field( $data['flag'] ) : '',
        );
    }
}
