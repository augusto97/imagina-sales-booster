<?php
/**
 * Single consolidated AJAX endpoint for all frontend dynamic data.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Ajax_Handler {

    /** @var WSB_Module_Manager */
    private $module_manager;

    public function __construct( WSB_Module_Manager $module_manager ) {
        $this->module_manager = $module_manager;
    }

    /**
     * Register AJAX hooks.
     */
    public function init(): void {
        add_action( 'wp_ajax_wsb_dynamic_data', array( $this, 'handle_dynamic_data' ) );
        add_action( 'wp_ajax_nopriv_wsb_dynamic_data', array( $this, 'handle_dynamic_data' ) );
    }

    /**
     * Handle the consolidated AJAX endpoint.
     */
    public function handle_dynamic_data(): void {
        check_ajax_referer( 'wsb_frontend', 'nonce' );

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $modules    = isset( $_POST['modules'] ) ? array_map( 'sanitize_text_field', (array) $_POST['modules'] ) : array();

        if ( ! $product_id || empty( $modules ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid request.', 'wsb-pro' ) ) );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error( array( 'message' => __( 'Product not found.', 'wsb-pro' ) ) );
        }

        $response = array();

        foreach ( $modules as $module_id ) {
            $module = $this->module_manager->get_module( $module_id );
            if ( $module && method_exists( $module, 'get_ajax_data' ) ) {
                $response[ $module_id ] = $module->get_ajax_data( $product );
            }
        }

        wp_send_json_success( $response );
    }
}
