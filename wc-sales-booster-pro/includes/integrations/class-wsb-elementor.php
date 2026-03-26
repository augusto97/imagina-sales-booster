<?php
/**
 * Elementor widgets registration for all WSB modules.
 *
 * Provides a base widget class and registers an Elementor widget for each
 * module in the registry.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Elementor {

	/**
	 * Module manager instance.
	 *
	 * @var WSB_Module_Manager
	 */
	private $module_manager;

	/**
	 * Widget category slug.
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
	 * Initialize Elementor integration.
	 *
	 * Hooks into Elementor to register the widget category and individual widgets.
	 */
	public function init(): void {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
	}

	/**
	 * Register the WSB widget category in Elementor.
	 *
	 * @param \Elementor\Elements_Manager $elements_manager Elementor elements manager.
	 */
	public function register_category( $elements_manager ): void {
		$elements_manager->add_category(
			self::CATEGORY_SLUG,
			array(
				'title' => __( 'WooCommerce Sales Booster', 'wsb-pro' ),
				'icon'  => 'eicon-woocommerce',
			)
		);
	}

	/**
	 * Register an Elementor widget for each module in the registry.
	 *
	 * @param \Elementor\Widgets_Manager $widgets_manager Elementor widgets manager.
	 */
	public function register_widgets( $widgets_manager ): void {
		// Ensure the base widget class is available.
		if ( ! class_exists( 'WSB_Elementor_Widget' ) ) {
			$this->define_base_widget_class();
		}

		$registry = $this->module_manager->get_registry();

		foreach ( $registry as $module_id => $definition ) {
			// Skip modules without a frontend hook (backend-only modules).
			if ( empty( $definition['hook'] ) ) {
				continue;
			}

			// Check if the module provides its own Elementor widget class.
			$custom_widget_file = WSB_PLUGIN_DIR . 'includes/modules/' . $definition['class'] . '/class-elementor-widget.php';
			if ( file_exists( $custom_widget_file ) ) {
				require_once $custom_widget_file;
				$custom_class = 'WSB_Elementor_Widget_' . str_replace( '-', '_', ucwords( $definition['class'], '-' ) );
				if ( class_exists( $custom_class ) ) {
					$widgets_manager->register( new $custom_class() );
					continue;
				}
			}

			// Create a dynamic widget class for this module.
			$widget = $this->create_module_widget( $module_id, $definition );
			if ( $widget ) {
				$widgets_manager->register( $widget );
			}
		}
	}

	/**
	 * Create a dynamic Elementor widget instance for a module.
	 *
	 * @param string $module_id  Module ID.
	 * @param array  $definition Module registry definition.
	 * @return WSB_Elementor_Widget|null
	 */
	private function create_module_widget( string $module_id, array $definition ): ?WSB_Elementor_Widget {
		if ( ! class_exists( 'WSB_Elementor_Widget' ) ) {
			return null;
		}

		try {
			return new WSB_Elementor_Widget(
				array(),
				array(
					'module_id'      => $module_id,
					'module_name'    => $definition['name'],
					'module_desc'    => $definition['desc'],
					'module_icon'    => $definition['icon'],
					'module_manager' => $this->module_manager,
				)
			);
		} catch ( \Exception $e ) {
			return null;
		}
	}

	/**
	 * Define the base WSB_Elementor_Widget class.
	 *
	 * This class serves as a generic Elementor widget wrapper that renders
	 * any WSB module via the module manager.
	 */
	private function define_base_widget_class(): void {
		// Elementor must be loaded before we can extend its base widget.
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		$module_manager = $this->module_manager;

		/**
		 * Base Elementor widget for WSB modules.
		 *
		 * Each instance represents a single module and delegates rendering
		 * to the module manager.
		 */
		// phpcs:ignore Generic.Files.OneObjectStructurePerFile.MultipleFound
		class WSB_Elementor_Widget extends \Elementor\Widget_Base {

			/**
			 * Module ID.
			 *
			 * @var string
			 */
			private $module_id = '';

			/**
			 * Module display name.
			 *
			 * @var string
			 */
			private $module_name = '';

			/**
			 * Module description.
			 *
			 * @var string
			 */
			private $module_desc = '';

			/**
			 * Module icon identifier.
			 *
			 * @var string
			 */
			private $module_icon = '';

			/**
			 * Module manager reference.
			 *
			 * @var WSB_Module_Manager|null
			 */
			private $manager = null;

			/**
			 * Constructor.
			 *
			 * @param array $data Widget data.
			 * @param array $args Widget arguments including module details.
			 */
			public function __construct( $data = array(), $args = null ) {
				if ( is_array( $args ) ) {
					$this->module_id   = $args['module_id'] ?? '';
					$this->module_name = $args['module_name'] ?? '';
					$this->module_desc = $args['module_desc'] ?? '';
					$this->module_icon = $args['module_icon'] ?? '';
					$this->manager     = $args['module_manager'] ?? null;
				}

				parent::__construct( $data, $args );
			}

			/**
			 * Widget name.
			 *
			 * @return string
			 */
			public function get_name(): string {
				return 'wsb_' . $this->module_id;
			}

			/**
			 * Widget title.
			 *
			 * @return string
			 */
			public function get_title(): string {
				/* translators: %s: module name */
				return sprintf( __( 'WSB: %s', 'wsb-pro' ), $this->module_name );
			}

			/**
			 * Widget icon.
			 *
			 * @return string
			 */
			public function get_icon(): string {
				return 'eicon-woocommerce';
			}

			/**
			 * Widget categories.
			 *
			 * @return array
			 */
			public function get_categories(): array {
				return array( WSB_Elementor::CATEGORY_SLUG );
			}

			/**
			 * Widget keywords for search.
			 *
			 * @return array
			 */
			public function get_keywords(): array {
				return array( 'wsb', 'sales booster', strtolower( $this->module_name ) );
			}

			/**
			 * Register widget controls.
			 */
			protected function register_controls(): void {
				$this->start_controls_section(
					'wsb_content_section',
					array(
						'label' => __( 'Module Settings', 'wsb-pro' ),
						'tab'   => \Elementor\Controls_Manager::TAB_CONTENT,
					)
				);

				$this->add_control(
					'product_id',
					array(
						'label'       => __( 'Product ID', 'wsb-pro' ),
						'type'        => \Elementor\Controls_Manager::NUMBER,
						'default'     => 0,
						'description' => __( 'Leave empty or 0 to use the current product.', 'wsb-pro' ),
					)
				);

				$this->add_control(
					'wsb_info',
					array(
						'type'            => \Elementor\Controls_Manager::RAW_HTML,
						'raw'             => sprintf(
							/* translators: %s: module name */
							esc_html__( 'This widget renders the "%s" module. Configure its appearance and rules in the Sales Booster admin panel.', 'wsb-pro' ),
							esc_html( $this->module_name )
						),
						'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
					)
				);

				$this->end_controls_section();
			}

			/**
			 * Render the widget output on the frontend.
			 */
			protected function render(): void {
				if ( ! $this->manager || ! $this->module_id ) {
					return;
				}

				$settings   = $this->get_settings_for_display();
				$product_id = ! empty( $settings['product_id'] ) ? absint( $settings['product_id'] ) : 0;

				if ( $product_id ) {
					global $product;
					$original_product = $product;
					$product          = wc_get_product( $product_id );

					if ( ! $product ) {
						$product = $original_product;
						return;
					}
				}

				$this->manager->render_module( $this->module_id );

				// Restore original product if we swapped it.
				if ( $product_id && isset( $original_product ) ) {
					global $product;
					$product = $original_product;
				}
			}

			/**
			 * Render plain text content (used for search indexing).
			 */
			public function render_plain_content(): void {
				// Dynamic content — no plain text output.
			}
		}
	}
}
