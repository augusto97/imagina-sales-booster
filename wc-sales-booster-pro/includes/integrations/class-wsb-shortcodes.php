<?php
/**
 * Shortcode registration for all WSB modules.
 *
 * Registers a shortcode for each module in the registry following the pattern
 * [wsb_{module_id}]. Each shortcode accepts an optional product_id attribute.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Shortcodes {

	/**
	 * Module manager instance.
	 *
	 * @var WSB_Module_Manager
	 */
	private $module_manager;

	/**
	 * Shortcode prefix.
	 *
	 * @var string
	 */
	const PREFIX = 'wsb_';

	/**
	 * Constructor.
	 *
	 * @param WSB_Module_Manager $module_manager Module manager instance.
	 */
	public function __construct( WSB_Module_Manager $module_manager ) {
		$this->module_manager = $module_manager;
	}

	/**
	 * Initialize shortcode registration.
	 *
	 * Registers a shortcode for each module in the registry.
	 */
	public function init(): void {
		$registry = $this->module_manager->get_registry();

		foreach ( $registry as $module_id => $definition ) {
			// Skip modules without a frontend hook (backend-only modules).
			// …and those that live inside WooCommerce's own form or reviews.
			if ( empty( $definition['hook'] ) || WSB_Module_Manager::INLINE_HOOK === $definition['hook'] ) {
				continue;
			}

			$shortcode_tag = self::PREFIX . $module_id;

			// Skip if already registered (e.g., by a module's own shortcode).
			if ( shortcode_exists( $shortcode_tag ) ) {
				continue;
			}

			add_shortcode( $shortcode_tag, $this->get_shortcode_callback( $module_id ) );
		}
	}

	/**
	 * Create a shortcode callback closure for a specific module.
	 *
	 * Renders the module via output buffering and returns the HTML string.
	 *
	 * @param string $module_id Module ID.
	 * @return callable
	 */
	private function get_shortcode_callback( string $module_id ): callable {
		$module_manager = $this->module_manager;

		return function ( $atts ) use ( $module_id, $module_manager ) {
			$atts = shortcode_atts(
				array(
					'product_id' => 0,
				),
				$atts,
				self::PREFIX . $module_id
			);

			$product_id = absint( $atts['product_id'] );

			// Override the global product if a specific product_id is provided.
			if ( $product_id ) {
				global $product;
				$original_product = $product;
				$product          = wc_get_product( $product_id );

				// Published products only (no drafts / private data in posts).
				if ( ! $product || ( 'publish' !== get_post_status( $product->get_parent_id() ?: $product->get_id() ) && ! current_user_can( 'edit_post', $product->get_id() ) ) ) {
					$product = $original_product;
					return '';
				}
			}

			ob_start();
			$module_manager->render_module( $module_id, false );
			$output = ob_get_clean();

			// Restore original product if we swapped it.
			if ( $product_id && isset( $original_product ) ) {
				$product = $original_product;
			}

			return $output;
		};
	}
}
