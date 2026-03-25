<?php
/**
 * Gutenberg blocks registration for all WSB modules.
 *
 * Registers a dynamic server-rendered block for each module in the registry.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Gutenberg {

	/**
	 * Module manager instance.
	 *
	 * @var WSB_Module_Manager
	 */
	private $module_manager;

	/**
	 * Block category slug.
	 *
	 * @var string
	 */
	const CATEGORY_SLUG = 'wsb';

	/**
	 * Constructor.
	 *
	 * @param WSB_Module_Manager $module_manager Module manager instance.
	 */
	public function __construct( WSB_Module_Manager $module_manager ) {
		$this->module_manager = $module_manager;
	}

	/**
	 * Initialize Gutenberg integration.
	 *
	 * Hooks into WordPress to register the block category and individual blocks.
	 */
	public function init(): void {
		add_filter( 'block_categories_all', array( $this, 'register_block_category' ), 10, 2 );
		add_action( 'init', array( $this, 'register_blocks' ) );
	}

	/**
	 * Register the WSB block category.
	 *
	 * @param array[]                $categories Array of block categories.
	 * @param WP_Block_Editor_Context $context    Current block editor context.
	 * @return array[] Modified categories.
	 */
	public function register_block_category( array $categories, $context ): array {
		return array_merge(
			$categories,
			array(
				array(
					'slug'  => self::CATEGORY_SLUG,
					'title' => __( 'WooCommerce Sales Booster', 'wsb-pro' ),
					'icon'  => 'chart-bar',
				),
			)
		);
	}

	/**
	 * Register a dynamic block for each module in the registry.
	 */
	public function register_blocks(): void {
		$registry = $this->module_manager->get_registry();

		foreach ( $registry as $module_id => $definition ) {
			// Skip modules without a frontend hook (backend-only modules).
			if ( empty( $definition['hook'] ) ) {
				continue;
			}

			$block_name = 'wsb/' . str_replace( '_', '-', $module_id );

			// Skip if already registered (e.g., by a module's own block class).
			if ( WP_Block_Type_Registry::get_instance()->is_registered( $block_name ) ) {
				continue;
			}

			register_block_type(
				$block_name,
				array(
					'api_version'     => 3,
					'title'           => $definition['name'],
					'description'     => $definition['desc'],
					'category'        => self::CATEGORY_SLUG,
					'icon'            => 'chart-bar',
					'keywords'        => array(
						'wsb',
						$definition['category'],
						strtolower( $definition['name'] ),
					),
					'supports'        => array(
						'html'     => false,
						'align'    => true,
						'multiple' => false,
					),
					'attributes'      => array(
						'product_id' => array(
							'type'    => 'number',
							'default' => 0,
						),
					),
					'render_callback' => $this->get_render_callback( $module_id ),
				)
			);
		}
	}

	/**
	 * Create a render callback closure for a specific module.
	 *
	 * The existing render_module() outputs directly, so we capture it with
	 * output buffering to return a string for the block renderer.
	 *
	 * @param string $module_id Module ID.
	 * @return callable
	 */
	private function get_render_callback( string $module_id ): callable {
		$module_manager = $this->module_manager;

		return function ( $attributes, $content ) use ( $module_id, $module_manager ) {
			// Allow overriding the product context via block attribute.
			$product_id = ! empty( $attributes['product_id'] ) ? absint( $attributes['product_id'] ) : 0;

			if ( $product_id ) {
				global $product;
				$original_product = $product;
				$product          = wc_get_product( $product_id );

				if ( ! $product ) {
					$product = $original_product;
					return '';
				}
			}

			ob_start();
			$module_manager->render_module( $module_id );
			$output = ob_get_clean();

			// Restore original product if we swapped it.
			if ( $product_id && isset( $original_product ) ) {
				$product = $original_product;
			}

			return $output;
		};
	}
}
