<?php
/**
 * Guided setup: which modules suit each type of store, and why.
 *
 * Applying a template switches modules on and fills in only the settings the
 * store has not configured yet; it never switches anything off.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Presets {

	/** Modules good for any store, with the reason shown to the operator. */
	private static function base(): array {
		return array(
			'savings_calculator'  => __( 'Shows how much is saved on products on sale.', 'wsb-pro' ),
			'guarantee_box'       => __( 'Answers the usual doubts next to the buy button.', 'wsb-pro' ),
			'trust_badges'        => __( 'Shows the payment methods you accept.', 'wsb-pro' ),
			'sticky_add_to_cart'  => __( 'The buy button is always in view, above all on phones.', 'wsb-pro' ),
			'added_to_cart_popup' => __( 'Adds to the cart without reloading, with a cart button on the whole store.', 'wsb-pro' ),
			'free_shipping_bar'   => __( 'Encourages adding one more product to get free shipping.', 'wsb-pro' ),
			'cart_addons'         => __( 'Suggests products on the cart page.', 'wsb-pro' ),
			'back_in_stock'       => __( 'Collects emails when something is sold out and writes to them when it is back.', 'wsb-pro' ),
			'review_filters'      => __( 'Makes reviews easy to go through.', 'wsb-pro' ),
		);
	}

	/** Store types: label, extra modules, and settings. */
	public static function types(): array {
		$base    = self::base();
		$swatch  = array( 'variation_swatches' => __( 'Colours and sizes as buttons instead of drop-down menus.', 'wsb-pro' ) );
		$returns = array( 'return_policy' => __( 'States the return period clearly.', 'wsb-pro' ) );
		$bundle  = array( 'bought_together' => __( 'Sells the products that are bought together.', 'wsb-pro' ) );
		$qty     = array( 'quantity_discounts' => __( 'A lower price for buying several units.', 'wsb-pro' ) );
		$when    = array( 'delivery_estimator' => __( 'Tells when the order arrives.', 'wsb-pro' ) );

		return array(
			'fashion'     => array(
				'label'    => __( 'Clothes, shoes and accessories', 'wsb-pro' ),
				'modules'  => $swatch + $returns + array( 'size_guide' => __( 'Size doubts are the main reason not to buy clothes, and to return them.', 'wsb-pro' ), 'stock_indicator' => __( 'Warns when the last units of a size are left.', 'wsb-pro' ) ) + $base,
				'settings' => array( 'variation_swatches' => array( 'color_as' => 'photo' ) ),
			),
			'beauty'      => array(
				'label'    => __( 'Beauty and personal care', 'wsb-pro' ),
				'modules'  => $qty + $bundle + $swatch + array( 'satisfaction_rate' => __( 'Turns the star rating into a percentage of happy buyers.', 'wsb-pro' ) ) + $base,
				'settings' => array(),
			),
			'electronics' => array(
				'label'    => __( 'Electronics and technology', 'wsb-pro' ),
				'modules'  => array( 'comparison_table' => __( 'Compares similar models side by side.', 'wsb-pro' ) ) + $bundle + $returns + $when + $base,
				'settings' => array(),
			),
			'food'        => array(
				'label'    => __( 'Food, drinks and supplements', 'wsb-pro' ),
				'modules'  => $qty + $when + $bundle + $base,
				'settings' => array( 'quantity_discounts' => array( 'tiers' => array( array( 'qty' => 3, 'value' => 5 ), array( 'qty' => 6, 'value' => 10 ), array( 'qty' => 12, 'value' => 15 ) ) ) ),
			),
			'home'        => array(
				'label'    => __( 'Home, furniture and decoration', 'wsb-pro' ),
				'modules'  => $when + $returns + $swatch + $bundle + $base,
				'settings' => array( 'variation_swatches' => array( 'color_as' => 'photo' ) ),
			),
			'general'     => array(
				'label'    => __( 'Other / a bit of everything', 'wsb-pro' ),
				'modules'  => $bundle + $returns + $base,
				'settings' => array(),
			),
		);
	}

	/**
	 * Settings that come from the operator's answers.
	 *
	 * @param array $answers { whatsapp, return_days, delivery_days, delivery_max, free_shipping, max_discount }.
	 */
	private static function from_answers( array $answers ): array {
		$out = array();
		if ( ! empty( $answers['whatsapp'] ) ) {
			$out['chat_button'] = array( 'channel' => 'whatsapp', 'whatsapp_number' => $answers['whatsapp'] );
		}
		if ( ! empty( $answers['return_days'] ) ) {
			$out['return_policy'] = array( 'days' => $answers['return_days'] );
		}
		if ( ! empty( $answers['delivery_days'] ) ) {
			$out['delivery_estimator'] = array( 'shipping_days' => (string) $answers['delivery_days'], 'shipping_days_max' => (string) ( $answers['delivery_max'] ?: 0 ) );
		}
		if ( ! empty( $answers['free_shipping'] ) ) {
			$out['free_shipping_bar'] = array( 'threshold' => $answers['free_shipping'] );
		}
		return $out;
	}

	/**
	 * Switch on the modules chosen.
	 *
	 * @return string[] Modules switched on now (they were off).
	 */
	public static function apply( WSB_Module_Manager $manager, string $type, array $modules, array $answers ): array {
		$types   = self::types();
		$preset  = $types[ $type ] ?? $types['general'];
		$answers = self::from_answers( $answers );
		$on      = array();

		foreach ( $modules as $id ) {
			if ( ! $manager->get_registry_entry( $id ) ) {
				continue;
			}
			$config  = $manager->get_config( $id );
			$current = $config['settings'] ?? array();
			// What the operator just answered wins; the template only fills gaps.
			$config['settings'] = array_merge( $preset['settings'][ $id ] ?? array(), $current, $answers[ $id ] ?? array() );
			if ( 'added_to_cart_popup' === $id && ! isset( $current['show_floating_cart'] ) ) {
				$config['settings']['show_floating_cart'] = true;
			}
			if ( empty( $config['enabled'] ) ) {
				$on[] = $id;
			}
			$config['enabled'] = true;
			$manager->save_config( $id, $config );
		}
		return $on;
	}
}
