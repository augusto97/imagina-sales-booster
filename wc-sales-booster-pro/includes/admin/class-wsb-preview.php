<?php
/**
 * Demo context for the admin live preview.
 *
 * A module's job on the storefront is to stay quiet when it has nothing to
 * say — no sale running, stock above the threshold, no reviews yet. That is
 * correct behaviour there and wrong here: the preview exists so an operator
 * can see what a block IS before deciding to switch it on. Making them hunt
 * for a product that happens to satisfy the module's conditions inverts the
 * purpose of the panel.
 *
 * So the preview renders against a demo context: the sample product is given
 * the state the module needs (in memory only — nothing is saved), and gaps in
 * the configuration are filled with representative values. Anything the
 * operator has actually configured always wins over the demo value.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Preview {

	/**
	 * Per-module demo context.
	 *
	 * product  — setters applied to the in-memory sample product.
	 * settings — values used only where the operator left the field empty.
	 * meta     — post meta served to the module while it renders.
	 */
	private static function demo_specs(): array {
		$in_two_days = time() + ( 2 * DAY_IN_SECONDS ) + 3600;

		return array(
			'countdown_timer' => array(
				'product' => array( 'sale' => true, 'sale_to' => $in_two_days ),
			),
			'urgency_escalator' => array(
				'product' => array( 'sale' => true, 'sale_to' => $in_two_days ),
			),
			'flash_sale_scheduler' => array(
				'product' => array( 'sale' => true, 'sale_to' => $in_two_days ),
				'sale'    => array(
					'title' => __( 'Flash Sale', 'wsb-pro' ),
					'end'   => gmdate( 'Y-m-d H:i:s', $in_two_days ),
					'id'    => 0,
				),
			),
			'stock_indicator' => array(
				'product' => array( 'manage_stock' => true, 'stock' => 3 ),
			),
			'savings_calculator' => array(
				'product' => array( 'sale' => true ),
			),
			'price_comparison' => array(
				'product' => array( 'sale' => true ),
			),
			'satisfaction_rate' => array(
				'settings' => array( 'preview_mode' => true ),
			),
			'back_in_stock' => array(
				// The only module that needs the opposite stock state.
				'product' => array( 'out_of_stock' => true ),
			),
			'size_guide' => array(
				'meta' => array(
					'_wsb_size_table' => "Size, Chest (cm), Waist (cm)\nS, 86-91, 71-76\nM, 91-97, 76-81\nL, 97-102, 81-86\nXL, 102-107, 86-91",
				),
			),
			'product_video' => array(
				'settings' => array( 'video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ),
				'meta'     => array( '_wsb_video_url' => 'https://www.youtube.com/watch?v=aqz-KE-bpKQ' ),
			),
			'chat_button' => array(
				'settings' => array( 'channel' => 'whatsapp', 'whatsapp_number' => '15551234567' ),
			),
			'free_shipping_bar' => array(
				// Falls back to the store's free shipping method, which a new
				// store has not set up yet.
				'settings' => array( 'threshold' => 75 ),
			),
			'bought_together' => array(
				// Falls back to related products when co-purchase history is thin.
				'settings' => array( 'show_related' => true ),
			),
			'best_seller_badge' => array(
				'product' => array( 'total_sales' => 480 ),
			),
			'sales_counter' => array(
				'product' => array( 'total_sales' => 480 ),
			),
		);
	}

	/**
	 * Render a module inside the demo context.
	 *
	 * @param string     $module_id Module ID.
	 * @param object     $instance  Module instance.
	 * @param array      $config    Config (stored, merged with editor state).
	 * @param WC_Product $product   Sample product.
	 * @return array {html, demo}
	 */
	public static function render( string $module_id, $instance, array $config, $product ): array {
		$spec = self::demo_specs()[ $module_id ] ?? array();
		$demo = false;

		// ── Product state ─────────────────────────────────────────
		// Mutated in memory only. save() is never called, so the store is
		// untouched no matter what the preview does.
		if ( ! empty( $spec['product'] ) ) {
			$demo = self::apply_product_state( $product, $spec['product'] ) || $demo;
		}

		// Recent Purchases: a store without recent orders previews with sample
		// purchases (admin preview only — the storefront shows real ones).
		if ( 'recent_purchases' === $module_id && 'demo' !== ( $config['settings']['data_source'] ?? '' ) ) {
			$config['settings']['data_source'] = 'auto';
			$demo = true;
		}

		// ── Configuration gaps ────────────────────────────────────
		if ( ! empty( $spec['settings'] ) ) {
			$before             = $config['settings'] ?? array();
			$config['settings'] = self::fill_gaps( $before, $spec['settings'] );
			$demo               = ( $config['settings'] !== $before ) || $demo;
		}

		// ── Temporary data providers ──────────────────────────────
		$filters = array();

		// Sales Counter: a product without sales previews with a sample figure.
		if ( 'sales_counter' === $module_id ) {
			$cb = static function ( $count ) {
				return max( (int) $count, 480 );
			};
			add_filter( 'wsb/sales_counter/count', $cb );
			$filters[] = array( 'wsb/sales_counter/count', $cb );
			$demo      = true;
		}

		// Satisfaction Rate: a product without enough reviews previews with the
		// sample values from its settings (never used on the storefront).
		if ( 'satisfaction_rate' === $module_id ) {
			add_filter( 'wsb/satisfaction_rate/sample', '__return_true' );
			$filters[] = array( 'wsb/satisfaction_rate/sample', '__return_true' );
			$demo      = true;
		}

		// Trust Badges: a store with no recognised gateway shows nothing on the
		// storefront; preview the common card logos so the design can be set.
		if ( 'trust_badges' === $module_id ) {
			$cb = static function ( $badges ) use ( &$demo ) {
				if ( ! empty( $badges ) ) return $badges;
				$demo = true;
				$all  = class_exists( 'WSB_Module_Trust_Badges' ) ? WSB_Module_Trust_Badges::registry() : array();
				return array_intersect_key( $all, array_flip( array( 'visa', 'mastercard', 'amex', 'paypal' ) ) );
			};
			add_filter( 'wsb/trust_badges/badges', $cb );
			$filters[] = array( 'wsb/trust_badges/badges', $cb );
		}

		// Visitors Counter: the admin is the only viewer; preview a sample figure.
		if ( 'visitors_counter' === $module_id ) {
			$cb = static function ( $count ) {
				return max( (int) $count, 12 );
			};
			add_filter( 'wsb/visitors_counter/count', $cb );
			$filters[] = array( 'wsb/visitors_counter/count', $cb );
			$demo      = true;
		}


		if ( ! empty( $spec['meta'] ) ) {
			$target_id = $product->get_id();

			// Resolve which keys actually need filling BEFORE attaching the
			// filter. Reading meta from inside a get_post_metadata callback
			// re-enters the same filter and recurses until the request dies.
			$fill = array();
			foreach ( $spec['meta'] as $key => $value ) {
				$existing = get_post_meta( $target_id, $key, true );
				if ( '' === $existing || false === $existing || null === $existing ) {
					$fill[ $key ] = $value;
				}
			}

			if ( ! empty( $fill ) ) {
				$cb = static function ( $value, $object_id, $meta_key ) use ( $fill, $target_id ) {
					if ( $object_id === $target_id && isset( $fill[ $meta_key ] ) ) {
						return array( $fill[ $meta_key ] );
					}
					return $value;
				};
				add_filter( 'get_post_metadata', $cb, 10, 3 );
				$filters[] = array( 'get_post_metadata', $cb );
				$demo      = true;
			}
		}

		if ( ! empty( $spec['sale'] ) ) {
			$sale = $spec['sale'];
			$cb   = static function ( $existing ) use ( $sale ) {
				return $existing ? $existing : $sale;
			};
			add_filter( 'wsb/flash_sale_scheduler/sale', $cb );
			$filters[] = array( 'wsb/flash_sale_scheduler/sale', $cb );
			$demo      = true;
		}

		// Both of these need sibling products. A store whose sample product has
		// no category — or no purchase history yet — would otherwise preview as
		// empty, so any published products stand in.
		$needs_siblings = array(
			'comparison_table' => array( 'wsb/comparison_table/products', 2, 3 ),
			'bought_together'  => array( 'wsb/bought_together/suggestions', 1, 2 ),
		);

		// Clip Coupon needs a coupon flagged as clippable. A store that has not
		// created one yet would preview as empty, so an unsaved sample coupon
		// stands in — it exists only for the duration of this render.
		if ( 'clip_coupon' === $module_id ) {
			$cb = static function ( $coupons ) {
				if ( ! empty( $coupons ) ) {
					return $coupons;
				}

				$coupon = new WC_Coupon();
				$coupon->set_code( 'SAVE5' );
				$coupon->set_discount_type( 'fixed_cart' );
				$coupon->set_amount( 5 );

				return array(
					array(
						'coupon'  => $coupon,
						'savings' => html_entity_decode( wp_strip_all_tags( wc_price( 5 ) ) ),
						'applied' => false,
					),
				);
			};
			add_filter( 'wsb/clip_coupon/coupons', $cb );
			$filters[] = array( 'wsb/clip_coupon/coupons', $cb );
			$demo      = true;
		}

		// A product with no sales in the period would never rank; show it as #1.
		if ( 'best_seller_badge' === $module_id ) {
			$cb = static function ( $rank ) use ( $product ) {
				if ( $rank ) {
					return $rank;
				}
				$cats = $product->get_category_ids();
				$term = $cats ? get_term( $cats[0], 'product_cat' ) : null;
				return array( 'rank' => 1, 'category' => ( $term && ! is_wp_error( $term ) ) ? $term->name : '' );
			};
			add_filter( 'wsb/best_seller_badge/rank', $cb );
			$filters[] = array( 'wsb/best_seller_badge/rank', $cb );
			$demo      = true;
		}

		if ( isset( $needs_siblings[ $module_id ] ) ) {
			list( $hook, $minimum, $want ) = $needs_siblings[ $module_id ];

			$cb = static function ( $products ) use ( $product, $minimum, $want ) {
				if ( count( $products ) >= $minimum ) {
					return $products;
				}
				$extra = wc_get_products( array(
					'limit'   => $want,
					'status'  => 'publish',
					'exclude' => array( $product->get_id() ),
					'return'  => 'objects',
				) );
				return array_merge( $products, $extra );
			};

			add_filter( $hook, $cb );
			$filters[] = array( $hook, $cb );
			$demo      = true;
		}

		// ── Render ────────────────────────────────────────────────
		ob_start();
		try {
			$instance->render( $product, $config );
		} catch ( \Throwable $e ) {
			ob_end_clean();
			self::remove_filters( $filters );
			throw $e;
		}
		$html = (string) ob_get_clean();

		self::remove_filters( $filters );

		return array(
			'html' => $html,
			'demo' => $demo && '' !== trim( $html ),
		);
	}

	/**
	 * Apply demo state to the in-memory product.
	 *
	 * @param WC_Product $product Product (never saved).
	 * @param array      $state   Desired state.
	 * @return bool Whether anything was changed.
	 */
	private static function apply_product_state( $product, array $state ): bool {
		$changed = false;

		if ( ! empty( $state['out_of_stock'] ) ) {
			if ( $product->is_in_stock() ) {
				$product->set_stock_status( 'outofstock' );
				$product->set_stock_quantity( 0 );
				$changed = true;
			}
		}

		if ( ! empty( $state['sale'] ) && ! $product->is_on_sale() ) {
			$regular = (float) $product->get_regular_price();
			if ( $regular <= 0 ) {
				$regular = 49.00;
				$product->set_regular_price( '49.00' );
			}
			$product->set_sale_price( (string) round( $regular * 0.7, 2 ) );
			$product->set_date_on_sale_from( time() - DAY_IN_SECONDS );
			$changed = true;
		}

		if ( ! empty( $state['sale_to'] ) && ! $product->get_date_on_sale_to() ) {
			$product->set_date_on_sale_to( $state['sale_to'] );
			$changed = true;
		}

		if ( ! empty( $state['manage_stock'] ) && ! $product->get_manage_stock() ) {
			$product->set_manage_stock( true );
			$changed = true;
		}

		if ( isset( $state['stock'] ) ) {
			$current = $product->get_stock_quantity();
			if ( null === $current || $current > $state['stock'] || $current <= 0 ) {
				$product->set_stock_quantity( $state['stock'] );
				$product->set_stock_status( 'instock' );
				$changed = true;
			}
		}

		if ( isset( $state['total_sales'] ) && (int) $product->get_total_sales() < $state['total_sales'] ) {
			$product->set_total_sales( $state['total_sales'] );
			$changed = true;
		}

		return $changed;
	}

	/**
	 * Fill only the settings the operator has not provided.
	 *
	 * @param array $settings Current settings.
	 * @param array $demo     Demo values.
	 * @return array
	 */
	private static function fill_gaps( array $settings, array $demo ): array {
		foreach ( $demo as $key => $value ) {
			if ( ! isset( $settings[ $key ] ) || '' === $settings[ $key ] || null === $settings[ $key ] ) {
				$settings[ $key ] = $value;
			}
		}
		return $settings;
	}

	/**
	 * Detach every filter registered for this render.
	 *
	 * @param array $filters List of [hook, callback].
	 */
	private static function remove_filters( array $filters ): void {
		foreach ( $filters as $f ) {
			remove_filter( $f[0], $f[1] );
		}
	}
}
