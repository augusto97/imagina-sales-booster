<?php
/**
 * Block template compatibility (FSE / block themes).
 *
 * Modules position themselves with classic WooCommerce actions
 * (woocommerce_single_product_summary, woocommerce_after_add_to_cart_form, …).
 * Those actions only fire when the product template calls the classic template
 * functions. A block theme whose Single Product template is built from
 * individual WooCommerce blocks never fires them, so in-content modules simply
 * never render.
 *
 * This class bridges the gap: each classic hook is mapped to the WooCommerce
 * block that occupies the same place in a block template, and the module output
 * is appended to (or prepended to) that block's rendered HTML.
 *
 * Modules on wp_footer are unaffected — that hook always fires.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Block_Templates {

	/** @var WSB_Module_Manager */
	private $module_manager;

	/** @var bool Whether the classic hooks fired on this request. */
	private $classic_fired = false;

	/** @var array|null Classic hooks WooCommerce fires on this template. */
	private $wc_hooks = null;

	/** @var array Modules already emitted this request, keyed by module ID. */
	private $rendered = array();

	/**
	 * Map of classic hook => [block name, position].
	 *
	 * Position is 'before' or 'after' relative to the block's own markup.
	 */
	private const HOOK_MAP = array(
		'woocommerce_before_single_product_summary' => array( 'woocommerce/product-image-gallery', 'before' ),
		'woocommerce_product_thumbnails'            => array( 'woocommerce/product-image-gallery', 'after' ),
		'woocommerce_single_product_summary'        => array( 'woocommerce/product-price', 'after' ),
		'woocommerce_before_add_to_cart_form'       => array( 'woocommerce/add-to-cart-form', 'before' ),
		'woocommerce_before_add_to_cart_button'     => array( 'woocommerce/add-to-cart-form', 'before' ),
		'woocommerce_after_add_to_cart_button'      => array( 'woocommerce/add-to-cart-form', 'after' ),
		'woocommerce_after_add_to_cart_form'        => array( 'woocommerce/add-to-cart-form', 'after' ),
		'woocommerce_after_single_product_summary'  => array( 'woocommerce/product-details', 'after' ),
		'woocommerce_after_single_product'          => array( 'woocommerce/product-details', 'after' ),
	);

	/**
	 * Newer WooCommerce ships an alternative add-to-cart block; treat it as an
	 * alias so both block template generations are covered.
	 */
	private const BLOCK_ALIASES = array(
		'woocommerce/add-to-cart-with-options' => 'woocommerce/add-to-cart-form',
		'woocommerce/product-summary'          => 'woocommerce/product-details',
	);

	/**
	 * Constructor.
	 *
	 * @param WSB_Module_Manager $module_manager Module manager.
	 */
	public function __construct( WSB_Module_Manager $module_manager ) {
		$this->module_manager = $module_manager;
	}

	/**
	 * Hook into block rendering.
	 */
	public function init(): void {
		// Front end only — the editor's block-renderer endpoint runs over REST,
		// where injecting live module output would be misleading.
		if ( is_admin() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
			return;
		}

		// Detect whether the classic template ran. If it did, the normal hooks
		// already produced output and we must not duplicate it.
		add_action( 'woocommerce_before_single_product_summary', array( $this, 'mark_classic' ), 1 );
		add_action( 'woocommerce_single_product_summary', array( $this, 'mark_classic' ), 1 );

		add_filter( 'render_block', array( $this, 'inject_modules' ), 10, 2 );

		// Block cart / checkout: no classic hooks at all.
		add_filter( 'render_block_woocommerce/cart', array( $this, 'wrap_cart_block' ) );
		add_filter( 'render_block_woocommerce/checkout', array( $this, 'wrap_cart_block' ) );

		// Product grids built from blocks (related products under a product,
		// Product Collection anywhere) do not fire the classic loop hooks:
		// put the Best Seller badge on each card's image.
		add_filter( 'render_block_woocommerce/product-image', array( $this, 'badge_on_grid_image' ), 10, 3 );
	}

	/** Cart modules around the block cart / checkout. */
	public function wrap_cart_block( $html ) {
		return $this->module_manager->render_cart_surface( 'before' ) . $html . $this->module_manager->render_cart_surface( 'after' );
	}

	/**
	 * Flag that the classic product template is in use.
	 */
	public function mark_classic(): void {
		$this->classic_fired = true;
	}

	/**
	 * Append module output to the matching WooCommerce block.
	 *
	 * @param string $block_content Rendered block HTML.
	 * @param array  $block         Parsed block.
	 * @return string
	 */
	public function inject_modules( $block_content, $block ) {
		if ( $this->classic_fired ) {
			return $block_content;
		}

		$block_name = $block['blockName'] ?? '';
		if ( '' === $block_name || 0 !== strpos( $block_name, 'woocommerce/' ) ) {
			return $block_content;
		}

		// Only the single product's own blocks: not shop/category grids, nor
		// the related-products collection under a product (their price and
		// add-to-cart blocks belong to other products).
		if ( ! is_product() || ! empty( $block['attrs']['isDescendentOfQueryLoop'] ) ) {
			return $block_content;
		}

		$block_name = self::BLOCK_ALIASES[ $block_name ] ?? $block_name;

		$product = $this->get_product();
		if ( ! $product ) {
			return $block_content;
		}

		$before = '';
		$after  = '';

		foreach ( $this->module_manager->get_registry() as $module_id => $def ) {
			if ( isset( $this->rendered[ $module_id ] ) ) {
				continue;
			}

			$config = $this->module_manager->get_config( $module_id );
			if ( empty( $config['enabled'] ) ) {
				continue;
			}

			$hook = ! empty( $config['hook'] ) ? $config['hook'] : ( $def['hook'] ?? '' );
			if ( ! isset( self::HOOK_MAP[ $hook ] ) || $this->woocommerce_fires( $hook ) ) {
				continue;
			}

			list( $target_block, $position ) = self::HOOK_MAP[ $hook ];
			if ( $target_block !== $block_name ) {
				continue;
			}

			$html = $this->capture( $module_id );
			if ( '' === $html ) {
				continue;
			}

			$this->rendered[ $module_id ] = true;

			if ( 'before' === $position ) {
				$before .= $html;
			} else {
				$after .= $html;
			}
		}

		if ( '' === $before && '' === $after ) {
			return $block_content;
		}

		return $before . $block_content . $after;
	}

	/**
	 * Best Seller badge over a grid card's image (block-built product grids).
	 *
	 * @param string   $html     Rendered image block.
	 * @param array    $parsed   Parsed block.
	 * @param WP_Block $instance Block instance (its context holds the product ID).
	 * @return string
	 */
	public function badge_on_grid_image( $html, $parsed, $instance = null ) {
		if ( empty( $parsed['attrs']['isDescendentOfQueryLoop'] ) || ! $instance || empty( $instance->context['postId'] ) ) {
			return $html;
		}
		$config = $this->module_manager->get_config( 'best_seller_badge' );
		if ( empty( $config['enabled'] ) || ! ( $config['settings']['show_on_catalog'] ?? true ) ) {
			return $html;
		}
		$card = wc_get_product( (int) $instance->context['postId'] );
		if ( ! $card ) {
			return $html;
		}

		global $product;
		$previous = $product;
		$product  = $card;
		ob_start();
		$this->module_manager->render_module( 'best_seller_badge' ); // once per product
		$badge   = (string) ob_get_clean();
		$product = $previous;

		if ( '' === trim( $badge ) ) {
			return $html;
		}
		// Inside the image wrapper so it sits on the picture's corner.
		$pos = strrpos( $html, '</div>' );
		return false === $pos ? $badge . $html : substr( $html, 0, $pos ) . $badge . substr( $html, $pos );
	}

	/**
	 * Whether WooCommerce itself fires this classic hook on the current block
	 * template. Since WooCommerce 7.x its Single Product template compatibility
	 * layer runs the summary hooks around specific blocks; bridging them as
	 * well would print those modules twice. The bridge is only needed for
	 * templates WooCommerce does not cover (e.g. a customised template
	 * without an excerpt block).
	 *
	 * @param string $hook Classic hook name.
	 * @return bool
	 */
	private function woocommerce_fires( string $hook ): bool {
		if ( null === $this->wc_hooks ) {
			global $_wp_current_template_content;
			$tpl = (string) $_wp_current_template_content;

			$this->wc_hooks = array();
			if ( false !== strpos( $tpl, '__wooCommerceIsFirstBlock' ) ) {
				$this->wc_hooks = array(
					'woocommerce_before_single_product_summary' => true,
					'woocommerce_after_single_product'          => true,
					'woocommerce_single_product_summary'        => false !== strpos( $tpl, 'wp:post-excerpt' ),
					'woocommerce_after_single_product_summary'  => false !== strpos( $tpl, 'wp:woocommerce/product-details' ),
				);
			}
		}
		return ! empty( $this->wc_hooks[ $hook ] );
	}

	/**
	 * Render a module to a string.
	 *
	 * render_module() echoes directly and already applies the rule engine, so
	 * a hidden module returns an empty string and costs nothing.
	 *
	 * @param string $module_id Module ID.
	 * @return string
	 */
	private function capture( string $module_id ): string {
		ob_start();
		$this->module_manager->render_module( $module_id );
		return (string) ob_get_clean();
	}

	/**
	 * Resolve the product for the current request.
	 *
	 * @return WC_Product|null
	 */
	private function get_product() {
		global $product;

		if ( $product instanceof WC_Product ) {
			return $product;
		}

		if ( function_exists( 'is_product' ) && is_product() ) {
			$resolved = wc_get_product( get_queried_object_id() );
			if ( $resolved ) {
				$product = $resolved;
				return $product;
			}
		}

		return null;
	}
}
