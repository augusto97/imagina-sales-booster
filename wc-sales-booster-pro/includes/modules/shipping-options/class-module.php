<?php
/**
 * Shipping Options Module
 *
 * Mini-table showing 2-3 shipping options with name, price, and estimated
 * delivery time. Highlights free shipping methods in green.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Shipping_Options {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'shipping_options';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'show_methods'    => 3,
        'highlight_free'  => true,
        'show_estimates'  => true,
        'title'           => '',
        'fallback_text'   => '',
        'colors'          => array(
            'background'  => '#ffffff',
            'text'        => '#374151',
            'border'      => '#E5E7EB',
            'free'        => '#10B981',
            'free_bg'     => '#f0fdf4',
            'price'       => '#111827',
            'estimate'    => '#6B7280',
        ),
    );

    /**
     * Render the shipping options mini-table on the frontend.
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

        $methods = $this->get_shipping_methods( $product, $config );

        if ( empty( $methods ) ) {
            if ( ! empty( $config['fallback_text'] ) ) {
                ?>
                <div class="wsb-shipping-options wsb-shipping-options--fallback"
                     data-wsb-module="shipping_options">
                    <span class="wsb-shipping-options__fallback">
                        <?php echo esc_html( $config['fallback_text'] ); ?>
                    </span>
                </div>
                <?php
            }
            return;
        }

        $highlight_free = (bool) $config['highlight_free'];

        $inline_style = sprintf(
            '--wsb-so-bg:%s;--wsb-so-text:%s;--wsb-so-border:%s;--wsb-so-free:%s;--wsb-so-free-bg:%s;--wsb-so-price:%s;--wsb-so-estimate:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['free'] ),
            esc_attr( $colors['free_bg'] ),
            esc_attr( $colors['price'] ),
            esc_attr( $colors['estimate'] )
        );

        ?>
        <div class="wsb-shipping-options"
             data-wsb-module="shipping_options"
             data-wsb-shipping-options
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="region"
             aria-label="<?php esc_attr_e( 'Shipping options', 'wsb-pro' ); ?>">

            <?php if ( ! empty( $config['title'] ) ) : ?>
                <h4 class="wsb-shipping-options__title">
                    <?php echo esc_html( $config['title'] ); ?>
                </h4>
            <?php endif; ?>

            <ul class="wsb-shipping-options__list" role="list">
                <?php foreach ( $methods as $method ) :
                    $is_free    = isset( $method['is_free'] ) && $method['is_free'];
                    $item_class = 'wsb-shipping-options__item';
                    if ( $is_free && $highlight_free ) {
                        $item_class .= ' wsb-shipping-options__item--free';
                    }
                    ?>
                    <li class="<?php echo esc_attr( $item_class ); ?>" role="listitem">
                        <span class="wsb-shipping-options__icon" aria-hidden="true">
                            <?php if ( $is_free ) : ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <polyline points="20 6 9 17 4 12"/>
                                </svg>
                            <?php else : ?>
                                <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/>
                                </svg>
                            <?php endif; ?>
                        </span>

                        <span class="wsb-shipping-options__info">
                            <span class="wsb-shipping-options__name">
                                <?php echo esc_html( $method['name'] ); ?>
                            </span>
                            <?php if ( ! empty( $method['estimate'] ) && $config['show_estimates'] ) : ?>
                                <span class="wsb-shipping-options__estimate">
                                    <?php echo esc_html( $method['estimate'] ); ?>
                                </span>
                            <?php endif; ?>
                        </span>

                        <span class="wsb-shipping-options__price">
                            <?php if ( $is_free ) : ?>
                                <?php esc_html_e( 'FREE', 'wsb-pro' ); ?>
                            <?php else : ?>
                                <?php echo wp_kses_post( wc_price( $method['cost'] ) ); ?>
                            <?php endif; ?>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ul>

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
        $config  = get_option( 'wsb_module_shipping_options', array() );
        $config  = wp_parse_args( $config, $this->defaults );
        $methods = $this->get_shipping_methods( $product, $config );

        return array(
            'methods' => $methods,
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
     * Retrieve available shipping methods for the current product context.
     *
     * Attempts to get methods from WooCommerce shipping zones.
     * Falls back to a basic scan of all zones if customer data is unavailable.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @return array Array of shipping method data.
     */
    private function get_shipping_methods( $product, $config ) {
        if ( ! function_exists( 'WC' ) || ! class_exists( 'WC_Shipping_Zones' ) ) {
            return array();
        }

        $max_methods = absint( $config['show_methods'] );
        if ( $max_methods < 1 ) {
            $max_methods = 3;
        }

        $cache_key = 'wsb_shipping_opts_' . $product->get_id();
        $cached    = wp_cache_get( $cache_key, 'wsb' );
        if ( false !== $cached ) {
            return array_slice( $cached, 0, $max_methods );
        }

        $methods = array();

        // Try to get shipping packages from active session.
        if ( WC()->cart && ! WC()->cart->is_empty() ) {
            $packages = WC()->shipping()->get_packages();
            foreach ( $packages as $package ) {
                if ( empty( $package['rates'] ) ) {
                    continue;
                }

                foreach ( $package['rates'] as $rate ) {
                    $cost    = (float) $rate->get_cost();
                    $is_free = ( $cost <= 0 );

                    $methods[] = array(
                        'id'       => $rate->get_id(),
                        'name'     => $rate->get_label(),
                        'cost'     => $cost,
                        'is_free'  => $is_free,
                        'estimate' => $this->get_method_estimate( $rate->get_method_id() ),
                    );
                }
            }
        }

        // Fallback: read from shipping zones directly.
        if ( empty( $methods ) ) {
            $methods = $this->get_zone_methods();
        }

        // Sort: free methods first, then by cost ascending.
        usort( $methods, function ( $a, $b ) {
            if ( $a['is_free'] !== $b['is_free'] ) {
                return $a['is_free'] ? -1 : 1;
            }
            return $a['cost'] <=> $b['cost'];
        } );

        // Remove duplicates by name.
        $seen    = array();
        $unique  = array();
        foreach ( $methods as $method ) {
            $key = strtolower( $method['name'] );
            if ( isset( $seen[ $key ] ) ) {
                continue;
            }
            $seen[ $key ] = true;
            $unique[]     = $method;
        }

        wp_cache_set( $cache_key, $unique, 'wsb', 300 );

        return array_slice( $unique, 0, $max_methods );
    }

    /**
     * Get shipping methods from all zones as a fallback.
     *
     * @return array Array of shipping method data.
     */
    private function get_zone_methods() {
        $methods = array();
        $zones   = \WC_Shipping_Zones::get_zones();

        // Include the "Rest of the World" zone.
        $rest_zone = new \WC_Shipping_Zone( 0 );
        $zones[]   = array(
            'zone_id'          => 0,
            'zone_name'        => $rest_zone->get_zone_name(),
            'shipping_methods' => $rest_zone->get_shipping_methods( true ),
        );

        foreach ( $zones as $zone_data ) {
            $zone_methods = isset( $zone_data['shipping_methods'] )
                ? $zone_data['shipping_methods']
                : array();

            foreach ( $zone_methods as $method ) {
                if ( ! $method->is_enabled() ) {
                    continue;
                }

                $is_free = ( 'free_shipping' === $method->id );
                $cost    = 0;

                if ( ! $is_free && method_exists( $method, 'get_option' ) ) {
                    $cost = (float) $method->get_option( 'cost', 0 );
                }

                $methods[] = array(
                    'id'       => $method->get_rate_id(),
                    'name'     => $method->get_title(),
                    'cost'     => $cost,
                    'is_free'  => $is_free,
                    'estimate' => $this->get_method_estimate( $method->id ),
                );
            }
        }

        return $methods;
    }

    /**
     * Get a delivery estimate string for a shipping method type.
     *
     * @param string $method_id The WooCommerce shipping method ID.
     * @return string Estimated delivery text.
     */
    private function get_method_estimate( $method_id ) {
        $estimates = array(
            'free_shipping'  => __( '5-7 business days', 'wsb-pro' ),
            'flat_rate'      => __( '3-5 business days', 'wsb-pro' ),
            'local_pickup'   => __( 'Pick up today', 'wsb-pro' ),
        );

        /**
         * Filter the shipping method delivery estimates.
         *
         * @param array  $estimates Mapping of method ID to estimate string.
         * @param string $method_id Current method ID being looked up.
         */
        $estimates = apply_filters( 'wsb/shipping_options/estimates', $estimates, $method_id );

        return isset( $estimates[ $method_id ] ) ? $estimates[ $method_id ] : '';
    }
}
