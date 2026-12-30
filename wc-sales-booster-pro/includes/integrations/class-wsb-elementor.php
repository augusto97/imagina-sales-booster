<?php
/**
 * Elementor widgets registration for all WSB modules.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Elementor {

	/** @var WSB_Module_Manager */
	private $module_manager;

	const CATEGORY_SLUG = 'wsb';

	public function __construct( WSB_Module_Manager $module_manager ) {
		$this->module_manager = $module_manager;
	}

	public function init(): void {
		add_action( 'elementor/elements/categories_registered', array( $this, 'register_category' ) );
		add_action( 'elementor/widgets/register', array( $this, 'register_widgets' ) );
	}

	public function register_category( $elements_manager ): void {
		$elements_manager->add_category(
			self::CATEGORY_SLUG,
			array(
				'title' => __( 'Imagina Sales Booster', 'wsb-pro' ),
				'icon'  => 'eicon-woocommerce',
			)
		);
	}

	public function register_widgets( $widgets_manager ): void {
		if ( ! class_exists( '\Elementor\Widget_Base' ) ) {
			return;
		}

		$registry = $this->module_manager->get_registry();

		foreach ( $registry as $module_id => $definition ) {
			if ( empty( $definition['hook'] ) || WSB_Module_Manager::INLINE_HOOK === $definition['hook'] ) {
				continue;
			}

			$custom_widget_file = WSB_PLUGIN_DIR . 'includes/modules/' . $definition['class'] . '/class-elementor-widget.php';
			if ( file_exists( $custom_widget_file ) ) {
				require_once $custom_widget_file;
				$custom_class = 'WSB_Elementor_Widget_' . str_replace( '-', '_', ucwords( $definition['class'], '-' ) );
				if ( class_exists( $custom_class ) ) {
					$widgets_manager->register( new $custom_class() );
					continue;
				}
			}

			try {
				$widget = new WSB_Elementor_Widget(
					array(),
					array(
						'module_id'      => $module_id,
						'module_name'    => $definition['name'],
						'module_desc'    => $definition['desc'],
						'module_icon'    => $definition['icon'],
						'module_manager' => $this->module_manager,
					)
				);
				$widgets_manager->register( $widget );
			} catch ( \Exception $e ) {
				// Skip widget if registration fails.
			}
		}
	}
}

/**
 * Base Elementor widget for WSB modules.
 * Declared at file scope (not nested) for PHP 8+ compatibility.
 */
if ( class_exists( '\Elementor\Widget_Base' ) ) {

	class WSB_Elementor_Widget extends \Elementor\Widget_Base {

		private $module_id   = '';
		private $module_name = '';
		private $module_desc = '';
		private $module_icon = '';
		private $manager     = null;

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

		public function get_name(): string {
			return 'wsb_' . $this->module_id;
		}

		public function get_title(): string {
			return sprintf( __( 'WSB: %s', 'wsb-pro' ), $this->module_name );
		}

		public function get_icon(): string {
			return 'eicon-woocommerce';
		}

		public function get_categories(): array {
			return array( WSB_Elementor::CATEGORY_SLUG );
		}

		public function get_keywords(): array {
			return array( 'wsb', 'sales booster', strtolower( $this->module_name ) );
		}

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
						esc_html__( 'This widget renders the "%s" module. Configure in the Imagina Sales Booster admin.', 'wsb-pro' ),
						esc_html( $this->module_name )
					),
					'content_classes' => 'elementor-panel-alert elementor-panel-alert-info',
				)
			);

			$this->end_controls_section();
		}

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
				// Published products only (no drafts / private data on pages).
				if ( ! $product || ( 'publish' !== get_post_status( $product->get_parent_id() ?: $product->get_id() ) && ! current_user_can( 'edit_post', $product->get_id() ) ) ) {
					$product = $original_product;
					return;
				}
			}

			$this->manager->render_module( $this->module_id, false );

			if ( $product_id && isset( $original_product ) ) {
				global $product;
				$product = $original_product;
			}
		}

		public function render_plain_content(): void {}
	}

} // end if class_exists Elementor
