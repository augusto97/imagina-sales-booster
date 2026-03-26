<?php
/**
 * Visitors Counter Module
 *
 * Shows "X people viewing this product now" using transient-based tracking.
 * Count is per-product, incremented on render, auto-decays via transient TTL.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Visitors_Counter {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'visitors_counter';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'min_count'       => 5,
        'max_count'       => 80,
        'update_interval' => 60000,
        'display_format'  => 'exact',
        'time_window'     => '15min',
        'message'         => '{count} people are viewing this right now',
        'icon'            => 'visibility',
        'colors'          => array(
            'text'       => '#374151',
            'icon'       => '#EF4444',
            'background' => 'transparent',
        ),
    );

    /**
     * Map time_window config values to seconds.
     *
     * @var array
     */
    private $time_windows = array(
        '5min'  => 300,
        '15min' => 900,
        '1h'    => 3600,
    );

    /**
     * Render the visitors counter on the frontend.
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
        $count      = $this->get_visitor_count( $product_id, $config );
        $message    = str_replace( '{count}', $this->format_count( $count, $config ), $config['message'] );

        $inline_style = sprintf(
            '--wsb-vc-text:%s;--wsb-vc-icon:%s;--wsb-vc-bg:%s;',
            esc_attr( $colors['text'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['background'] )
        );

        $container_data = wp_json_encode( array(
            'productId'      => $product_id,
            'updateInterval' => absint( $config['update_interval'] ),
            'displayFormat'  => $config['display_format'],
            'message'        => $config['message'],
        ) );

        ?>
        <div class="wsb-visitors-counter"
             data-wsb-module="visitors_counter"
             data-wsb-visitors-counter
             data-wsb-product="<?php echo esc_attr( $product_id ); ?>"
             data-wsb-config="<?php echo esc_attr( $container_data ); ?>"
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-live="polite"
             aria-label="<?php esc_attr_e( 'Current viewers count', 'wsb-pro' ); ?>">

            <span class="wsb-visitors-counter__icon" aria-hidden="true">
                <?php $this->render_icon( $config['icon'] ); ?>
            </span>

            <span class="wsb-visitors-counter__text" data-wsb-vc-text>
                <?php echo esc_html( $message ); ?>
            </span>

            <span class="wsb-visitors-counter__dot" aria-hidden="true"></span>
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
            get_option( 'wsb_module_visitors_counter', array() ),
            $this->defaults
        );

        $product_id = $product->get_id();
        $count      = $this->get_visitor_count( $product_id, $config );
        $message    = str_replace( '{count}', $this->format_count( $count, $config ), $config['message'] );

        return array(
            'count' => $count,
            'html'  => sprintf(
                '<span class="wsb-visitors-counter__text">%s</span>',
                esc_html( $message )
            ),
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
     * Get the current visitor count for a product.
     *
     * Reads and increments a transient-based counter. Each "view" is tracked
     * as a separate transient key per visitor+product, and the aggregate count
     * is stored separately for fast reads.
     *
     * @param int   $product_id Product ID.
     * @param array $config     Module configuration.
     * @return int Visitor count.
     */
    private function get_visitor_count( $product_id, $config ) {
        $ttl        = $this->get_ttl( $config['time_window'] );
        $visitor_id = $this->get_visitor_id();
        $viewer_key = 'wsb_vw_' . $product_id . '_' . $visitor_id;
        $count_key  = 'wsb_visitors_' . $product_id;

        // Register this visitor if not already registered.
        $already_counted = get_transient( $viewer_key );

        if ( false === $already_counted ) {
            set_transient( $viewer_key, 1, $ttl );

            // Increment aggregate count.
            $current = (int) get_transient( $count_key );
            $current = max( 0, $current ) + 1;
            set_transient( $count_key, $current, $ttl );
        }

        $count = (int) get_transient( $count_key );

        // Ensure count is within configured range.
        $min_count = absint( $config['min_count'] );
        $max_count = absint( $config['max_count'] );

        if ( $count < $min_count ) {
            $count = $min_count;
        }

        if ( $count > $max_count ) {
            $count = $max_count;
        }

        return $count;
    }

    /**
     * Get a unique visitor identifier from cookie or IP hash.
     *
     * @return string Short hash identifying the visitor.
     */
    private function get_visitor_id() {
        if ( isset( $_COOKIE['wsb_vid'] ) ) {
            return sanitize_text_field( wp_unslash( $_COOKIE['wsb_vid'] ) );
        }

        $ip   = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '';
        $ua   = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
        $hash = substr( md5( $ip . $ua ), 0, 12 );

        return $hash;
    }

    /**
     * Get TTL in seconds from time_window config value.
     *
     * @param string $window Time window identifier.
     * @return int TTL in seconds.
     */
    private function get_ttl( $window ) {
        return isset( $this->time_windows[ $window ] ) ? $this->time_windows[ $window ] : 900;
    }

    /**
     * Format the count based on display_format config.
     *
     * @param int   $count  Raw count.
     * @param array $config Module configuration.
     * @return string Formatted count string.
     */
    private function format_count( $count, $config ) {
        switch ( $config['display_format'] ) {
            case 'rounded':
                if ( $count >= 100 ) {
                    return (string) round( $count / 10 ) * 10 . '+';
                }
                if ( $count >= 10 ) {
                    return (string) round( $count / 5 ) * 5 . '+';
                }
                return (string) $count;

            case 'range':
                $low  = max( 1, $count - wp_rand( 2, 5 ) );
                $high = $count + wp_rand( 2, 5 );
                return $low . '-' . $high;

            case 'exact':
            default:
                return (string) $count;
        }
    }

    /**
     * Render the icon SVG or emoji.
     *
     * @param string $icon Icon identifier.
     */
    private function render_icon( $icon ) {
        switch ( $icon ) {
            case 'visibility':
                echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>';
                break;
            case 'fire':
                echo '&#128293;';
                break;
            case 'people':
                echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';
                break;
            default:
                echo '&#128065;';
                break;
        }
    }
}
