<?php
/**
 * Shipping Origin module.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Shipping_Origin {

    /**
     * Render the shipping origin badge.
     *
     * @param WC_Product $product Product.
     * @param array      $config  Module config.
     */
    public function render( $product, array $config ): void {
        $defaults = array(
            'warehouses' => array(
                array(
                    'country' => 'US',
                    'label'   => __( 'Local Warehouse', 'wsb-pro' ),
                    'flag'    => '🇺🇸',
                    'type'    => 'local',
                ),
                array(
                    'country' => 'CN',
                    'label'   => __( 'International', 'wsb-pro' ),
                    'flag'    => '🇨🇳',
                    'type'    => 'international',
                ),
            ),
            'default_type'        => 'local',
            'assignment'          => 'shipping_class',
            'message_local'       => __( 'Ships from {label} {flag}', 'wsb-pro' ),
            'message_international' => __( 'International shipping {flag}', 'wsb-pro' ),
        );

        $config     = array_merge( $defaults, $config['settings'] ?? array() );
        $warehouses = $config['warehouses'];

        // Determine origin.
        $origin = $this->get_origin( $product, $warehouses, $config );

        if ( ! $origin ) {
            return;
        }

        $is_local = ( $origin['type'] ?? 'local' ) === 'local';
        $message  = $is_local ? $config['message_local'] : $config['message_international'];
        $message  = str_replace(
            array( '{label}', '{flag}', '{country}' ),
            array( $origin['label'] ?? '', $origin['flag'] ?? '', $origin['country'] ?? '' ),
            $message
        );

        $type_class = $is_local ? 'wsb-shipping-origin--local' : 'wsb-shipping-origin--international';

        echo '<div class="wsb-shipping-origin ' . esc_attr( $type_class ) . '" data-wsb-module="shipping_origin">';
        echo '<span class="wsb-shipping-origin__icon">';
        echo $is_local ? '🏭' : '✈️';
        echo '</span>';
        echo '<span class="wsb-shipping-origin__text">' . esc_html( $message ) . '</span>';
        echo '</div>';
    }

    /**
     * Determine product origin from shipping class or custom field.
     *
     * @param WC_Product $product    Product.
     * @param array      $warehouses Warehouse definitions.
     * @param array      $config     Config.
     * @return array|null
     */
    private function get_origin( $product, array $warehouses, array $config ): ?array {
        // Check custom field first.
        $custom_origin = get_post_meta( $product->get_id(), '_wsb_shipping_origin', true );
        if ( $custom_origin ) {
            foreach ( $warehouses as $wh ) {
                if ( ( $wh['country'] ?? '' ) === $custom_origin ) {
                    return $wh;
                }
            }
        }

        // Check shipping class.
        if ( 'shipping_class' === $config['assignment'] ) {
            $class = $product->get_shipping_class();
            if ( $class ) {
                foreach ( $warehouses as $wh ) {
                    if ( strtolower( $wh['country'] ?? '' ) === strtolower( $class ) ) {
                        return $wh;
                    }
                }
            }
        }

        // Return default.
        $default_type = $config['default_type'] ?? 'local';
        foreach ( $warehouses as $wh ) {
            if ( ( $wh['type'] ?? '' ) === $default_type ) {
                return $wh;
            }
        }

        return $warehouses[0] ?? null;
    }

    /**
     * Get AJAX data.
     *
     * @param WC_Product $product Product.
     * @return array
     */
    public function get_ajax_data( $product ): array {
        return array();
    }

    /**
     * Is above the fold.
     */
    public function is_critical(): bool {
        return false;
    }
}
