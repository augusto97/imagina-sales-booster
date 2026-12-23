<?php
/**
 * Quantity Discounts Module — "buy 3, save 15%".
 *
 * The tiers shown on the product page are the ones applied to the unit price
 * in the cart. Variations of one product count together (optional), so two
 * shirts in M and one in L reach the "3 or more" tier.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Quantity_Discounts {

	const MODULE_ID = 'quantity_discounts';

	private static function settings( array $config ): array {
		return wp_parse_args( $config['settings'] ?? array(), array(
			'tiers'          => array(
				array( 'qty' => 2, 'value' => 5 ),
				array( 'qty' => 3, 'value' => 10 ),
				array( 'qty' => 5, 'value' => 15 ),
			),
			'discount_type'  => 'percent',
			'mix_variations' => true,
			'apply_on_sale'  => true,
			'title'          => __( 'Buy more and save', 'wsb-pro' ),
			'row_text'       => __( 'Buy {qty}', 'wsb-pro' ),
			'row_text_last'  => __( 'Buy {qty} or more', 'wsb-pro' ),
			'unit_text'      => __( '{price} each', 'wsb-pro' ),
			'save_text'      => __( 'Save {discount}', 'wsb-pro' ),
			'show_unit'      => true,
			'click_sets_qty' => true,
			'badge_text'     => __( 'Best price', 'wsb-pro' ),
			'show_badge'     => true,
			'margin_top'     => 12,
			'margin_bottom'  => 16,
		) );
	}

	/**
	 * Valid tiers, lowest quantity first.
	 *
	 * @return array<int,float> Minimum quantity => discount.
	 */
	public static function tiers( array $s ): array {
		$percent = 'amount' !== $s['discount_type'];
		$out     = array();
		foreach ( (array) $s['tiers'] as $tier ) {
			$qty   = absint( $tier['qty'] ?? 0 );
			$value = (float) str_replace( ',', '.', (string) ( $tier['value'] ?? 0 ) );
			if ( $qty > 1 && $value > 0 ) {
				$out[ $qty ] = $percent ? min( 95, $value ) : $value;
			}
		}
		ksort( $out );
		return $out;
	}

	/** Discount reached with a quantity (0 = none). */
	private static function reached( array $tiers, float $qty ): float {
		$value = 0.0;
		foreach ( $tiers as $min => $v ) {
			if ( $qty >= $min ) {
				$value = $v;
			}
		}
		return $value;
	}

	private static function discounted( float $price, float $value, array $s ): float {
		$new = 'amount' === $s['discount_type'] ? $price - $value : $price * ( 1 - $value / 100 );
		// Never free, and never more expensive.
		return $new > 0 ? round( $new, wc_get_price_decimals() ) : $price;
	}

	private static function sells( $product ): bool {
		return $product->is_purchasable() && ! $product->is_sold_individually() && ! $product->is_type( array( 'grouped', 'external' ) );
	}

	// ── Cart ─────────────────────────────────────────────────

	public static function register_hooks(): void {
		// After other plugins have set their own prices.
		add_action( 'woocommerce_before_calculate_totals', array( __CLASS__, 'apply_to_cart' ), 90 );
		add_filter( 'woocommerce_cart_item_price', array( __CLASS__, 'cart_item_price' ), 20, 2 );
	}

	/** @var SplObjectStorage|null Cart line product => [ price before, price set ]. */
	private static $prices = null;

	/** @param WC_Cart $cart Cart. */
	public static function apply_to_cart( $cart ): void {
		$manager = WSB_Module_Manager::current();
		if ( ! $manager || empty( $manager->get_config( self::MODULE_ID )['enabled'] ) || ( is_admin() && ! wp_doing_ajax() ) ) {
			return;
		}
		self::$prices = self::$prices ?? new SplObjectStorage();

		$lines  = array();
		$totals = array();
		foreach ( $cart->get_cart() as $key => $item ) {
			$product = $item['data'] ?? null;
			if ( ! $product instanceof WC_Product ) {
				continue;
			}
			// Totals are calculated several times per request: start again
			// from the price before our discount, unless someone changed it.
			if ( self::$prices->contains( $product ) ) {
				list( $before, $set ) = self::$prices[ $product ];
				if ( (string) $product->get_price( 'edit' ) === (string) $set ) {
					$product->set_price( $before );
				}
				self::$prices->detach( $product );
			}
			// Bundles have their own discount; gifts have no price.
			if ( ! empty( $item['wsb_bundle'] ) || (float) $product->get_price( 'edit' ) <= 0 ) {
				continue;
			}

			$parent = $product->get_parent_id() ? wc_get_product( $product->get_parent_id() ) : $product;
			if ( ! $parent || ! self::sells( $parent ) || ! $manager->applies_to( self::MODULE_ID, $parent ) ) {
				continue;
			}
			$s = self::settings( $manager->config_for( self::MODULE_ID, $parent ) );
			if ( ! $s['apply_on_sale'] && $product->is_on_sale() ) {
				continue;
			}
			$group             = $s['mix_variations'] ? $parent->get_id() : $parent->get_id() . ':' . $product->get_id();
			$totals[ $group ]  = ( $totals[ $group ] ?? 0 ) + (float) $item['quantity'];
			$lines[ $key ]     = array( $product, $group, $s );
		}

		foreach ( $lines as list( $product, $group, $s ) ) {
			$value = self::reached( self::tiers( $s ), $totals[ $group ] );
			if ( $value <= 0 ) {
				continue;
			}
			$before = $product->get_price( 'edit' );
			$new    = self::discounted( (float) $before, $value, $s );
			if ( $new < (float) $before ) {
				$product->set_price( $new );
				self::$prices[ $product ] = array( $before, $new );
			}
		}
	}

	/** Classic cart: the price before the discount, struck through. */
	public static function cart_item_price( $html, $item ) {
		$product = $item['data'] ?? null;
		if ( ! self::$prices || ! $product || ! self::$prices->contains( $product ) ) {
			return $html;
		}
		$before = self::price_for_cart( $product, (float) self::$prices[ $product ][0] );
		return '<del aria-hidden="true">' . wc_price( $before ) . '</del> <ins>' . $html . '</ins>';
	}

	private static function price_for_cart( WC_Product $product, float $price ): float {
		$args = array( 'price' => $price, 'qty' => 1 );
		return (float) ( WC()->cart->display_prices_including_tax() ? wc_get_price_including_tax( $product, $args ) : wc_get_price_excluding_tax( $product, $args ) );
	}

	// ── Product page ─────────────────────────────────────────

	public function has_content( $product, array $config ): bool {
		$s = self::settings( $config );
		return self::sells( $product ) && $product->is_in_stock() && self::tiers( $s )
			&& ( $s['apply_on_sale'] || $product->is_type( 'variable' ) || ! $product->is_on_sale() );
	}

	public function render( $product, array $config ): void {
		if ( ! $this->has_content( $product, $config ) ) {
			return;
		}
		$s     = self::settings( $config );
		$tiers = self::tiers( $s );
		$d     = wp_parse_args( $config['design'] ?? array(), array(
			'style'         => 'cards',
			'bg_color'      => '#FFFFFF',
			'border_color'  => '#E5E7EB',
			'text_color'    => '#111827',
			'accent_color'  => '#047857',
			'active_bg'     => '#ECFDF5',
			'border_radius' => 8,
		) );
		$style = in_array( $d['style'], array( 'cards', 'table', 'list' ), true ) ? $d['style'] : 'cards';

		$css = sprintf( 'margin-top:%dpx;margin-bottom:%dpx;--wsb-qd-radius:%dpx;', absint( $s['margin_top'] ), absint( $s['margin_bottom'] ), absint( $d['border_radius'] ) );
		foreach ( array( 'bg' => 'bg_color', 'border' => 'border_color', 'text' => 'text_color', 'accent' => 'accent_color', 'active' => 'active_bg' ) as $var => $key ) {
			$color = sanitize_hex_color( $d[ $key ] );
			if ( $color ) {
				$css .= '--wsb-qd-' . $var . ':' . $color . ';';
			}
		}

		// Variable product: "from" prices until a variation is chosen.
		$variable = $product->is_type( 'variable' );
		$price    = $variable ? (float) $product->get_variation_price( 'min' ) : (float) $product->get_price();
		$varies   = $variable && $price !== (float) $product->get_variation_price( 'max' );
		$shown    = static function ( float $p ) use ( $product ) {
			return (float) wc_get_price_to_display( $product, array( 'price' => $p ) );
		};
		$last = array_key_last( $tiers );
		?>
		<div class="wsb-qd wsb-qd--<?php echo esc_attr( $style ); ?>" data-wsb-module="quantity_discounts"
			data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
			data-wsb-qd-type="<?php echo 'amount' === $s['discount_type'] ? 'amount' : 'percent'; ?>"
			data-wsb-qd-price="<?php echo esc_attr( $shown( $price ) ); ?>"
			data-wsb-qd-factor="<?php echo esc_attr( $price > 0 ? $shown( $price ) / $price : 1 ); ?>"
			<?php if ( ! $s['apply_on_sale'] ) echo 'data-wsb-qd-no-sale="1"'; ?>
			style="<?php echo esc_attr( $css ); ?>">
			<?php if ( '' !== $s['title'] ) : ?>
			<p class="wsb-qd__title"><?php echo esc_html( $s['title'] ); ?></p>
			<?php endif; ?>
			<div class="wsb-qd__tiers" role="group" aria-label="<?php echo esc_attr( $s['title'] ?: __( 'Quantity discounts', 'wsb-pro' ) ); ?>">
				<?php foreach ( $tiers as $qty => $value ) :
					$discount = 'amount' === $s['discount_type'] ? wp_strip_all_tags( wc_price( $shown( $value ) ) ) : wc_format_localized_decimal( $value ) . '%';
					$tag      = $s['click_sets_qty'] ? 'button' : 'div';
					$unit     = $shown( self::discounted( $price, $value, $s ) );
					?>
				<<?php echo $tag; // phpcs:ignore ?> class="wsb-qd__tier"<?php echo 'button' === $tag ? ' type="button" aria-pressed="false"' : ''; ?> data-wsb-qd-min="<?php echo esc_attr( $qty ); ?>" data-wsb-qd-value="<?php echo esc_attr( $value ); ?>">
					<span class="wsb-qd__qty"><?php echo esc_html( str_replace( '{qty}', $qty, $qty === $last ? $s['row_text_last'] : $s['row_text'] ) ); ?></span>
					<span class="wsb-qd__save"><?php echo esc_html( str_replace( '{discount}', html_entity_decode( $discount, ENT_QUOTES, 'UTF-8' ), $s['save_text'] ) ); ?></span>
					<?php if ( $s['show_unit'] ) : ?>
					<span class="wsb-qd__unit"<?php if ( $varies ) echo ' hidden'; ?>><?php
						list( $pre, $post ) = array_pad( explode( '{price}', $s['unit_text'], 2 ), 2, '' );
						echo esc_html( $pre ) . '<span data-wsb-qd-unit>' . esc_html( html_entity_decode( wp_strip_all_tags( wc_price( $unit ) ), ENT_QUOTES, 'UTF-8' ) ) . '</span>' . esc_html( $post );
					?></span>
					<?php endif; ?>
					<?php if ( $s['show_badge'] && $qty === $last && '' !== $s['badge_text'] && count( $tiers ) > 1 ) : ?>
					<span class="wsb-qd__badge"><?php echo esc_html( $s['badge_text'] ); ?></span>
					<?php endif; ?>
				</<?php echo $tag; // phpcs:ignore ?>>
				<?php endforeach; ?>
			</div>
		</div>
		<?php
	}

	public function get_ajax_data( $product ): array {
		return array();
	}

	public function is_critical(): bool {
		return true;
	}
}
