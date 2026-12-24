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
			'badge_qty'      => 0,
			'show_single'    => true,
			'show_total'     => true,
			'preselect'      => 1,
			'summary_text'   => __( '{qty} units: {total}. You save {saved}.', 'wsb-pro' ),
			'margin_top'     => 12,
			'margin_bottom'  => 12,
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

	/** Levels that can be bought: none asks for more units than there are. */
	private static function tiers_for( $product, array $s ): array {
		$max   = (int) $product->get_max_purchase_quantity();
		$tiers = self::tiers( $s );
		return $max > 0 ? array_filter( $tiers, static function ( $qty ) use ( $max ) { return $qty <= $max; }, ARRAY_FILTER_USE_KEY ) : $tiers;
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
		return self::sells( $product ) && $product->is_in_stock() && self::tiers_for( $product, $s )
			&& ( $s['apply_on_sale'] || $product->is_type( 'variable' ) || ! $product->is_on_sale() );
	}

	public function render( $product, array $config ): void {
		if ( ! $this->has_content( $product, $config ) ) {
			return;
		}
		$s     = self::settings( $config );
		$tiers = self::tiers_for( $product, $s );
		$own   = $config['design'] ?? array();
		$d     = wp_parse_args( $own, array(
			'style'         => 'list',
			'bg_color'      => '#FFFFFF',
			'border_color'  => '#E5E7EB',
			'text_color'    => '#111827',
			'accent_color'  => WSB_UI::accent(),
			'active_bg'     => '#F6F7F8',
			// One colour did both jobs before: keep the merchant's.
			'save_color'    => isset( $own['accent_color'] ) && 0 !== strcasecmp( (string) $own['accent_color'], WSB_UI::accent() ) ? $own['accent_color'] : '#0B7A4B',
			'border_radius' => WSB_UI::radius(),
		) );
		$style  = in_array( $d['style'], array( 'cards', 'table', 'list' ), true ) ? $d['style'] : 'list';
		$accent = sanitize_hex_color( $d['accent_color'] ) ?: WSB_UI::accent();

		$css = sprintf( 'margin-top:%dpx;margin-bottom:%dpx;--wsb-qd-radius:%dpx;', absint( $s['margin_top'] ), absint( $s['margin_bottom'] ), absint( $d['border_radius'] ) )
			. WSB_UI::vars( 'wsb-qd', array(
				'bg' => $d['bg_color'], 'border' => $d['border_color'], 'text' => $d['text_color'], 'accent' => $accent,
				'on-accent' => WSB_UI::on( $accent ), 'active' => $d['active_bg'], 'save' => $d['save_color'],
			) );

		// Variable product: "from" prices until a variation is chosen.
		$variable = $product->is_type( 'variable' );
		$price    = $variable ? (float) $product->get_variation_price( 'min' ) : (float) $product->get_price();
		$varies   = $variable && $price !== (float) $product->get_variation_price( 'max' );
		// The cheapest variation may be one the discount leaves out.
		$unsure   = $varies && ! $s['apply_on_sale'] && $product->is_on_sale();
		$shown    = static function ( float $p ) use ( $product ) {
			return (float) wc_get_price_to_display( $product, array( 'price' => $p ) );
		};
		$money    = static function ( float $p ): string {
			return html_entity_decode( wp_strip_all_tags( wc_price( $p ) ), ENT_QUOTES, 'UTF-8' );
		};
		$last  = array_key_last( $tiers );
		$badge = $s['show_badge'] && '' !== $s['badge_text'] ? ( isset( $tiers[ absint( $s['badge_qty'] ) ] ) ? absint( $s['badge_qty'] ) : ( count( $tiers ) > 1 ? $last : 0 ) ) : 0;
		$rows  = ( $s['show_single'] ? array( 1 => 0.0 ) : array() ) + $tiers;
		$tag   = $s['click_sets_qty'] ? 'button' : 'div';
		$first = $s['click_sets_qty'] && isset( $rows[ absint( $s['preselect'] ) ] ) ? absint( $s['preselect'] ) : 1;
		?>
		<div class="wsb-qd wsb-qd--<?php echo esc_attr( $style ); ?>" data-wsb-module="quantity_discounts"
			data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
			data-wsb-qd-type="<?php echo 'amount' === $s['discount_type'] ? 'amount' : 'percent'; ?>"
			data-wsb-qd-price="<?php echo esc_attr( $shown( $price ) ); ?>"
			data-wsb-qd-factor="<?php echo esc_attr( $price > 0 ? $shown( $price ) / $price : 1 ); ?>"
			<?php if ( $first > 1 ) echo 'data-wsb-qd-first="' . esc_attr( $first ) . '"'; ?>
			<?php if ( '' !== $s['summary_text'] ) echo 'data-wsb-qd-summary="' . esc_attr( $s['summary_text'] ) . '"'; ?>
			<?php if ( ! $s['apply_on_sale'] ) echo 'data-wsb-qd-no-sale="1"'; ?>
			style="<?php echo esc_attr( $css ); ?>--wsb-qd-n:<?php echo esc_attr( count( $rows ) ); ?>">
			<?php if ( '' !== $s['title'] ) : ?>
			<p class="wsb-qd__title"><?php echo esc_html( $s['title'] ); ?></p>
			<?php endif; ?>
			<div class="wsb-qd__tiers" role="group" aria-label="<?php echo esc_attr( $s['title'] ?: __( 'Quantity discounts', 'wsb-pro' ) ); ?>">
				<?php foreach ( $rows as $qty => $value ) :
					// Next to a total, "Save $5" on 3 units reads as the whole saving:
					// say the whole one, unless the merchant wrote a text of their own.
					$whole    = $s['show_total'] && __( 'Save {discount}', 'wsb-pro' ) === $s['save_text'];
					$discount = 'amount' === $s['discount_type'] ? $money( $shown( $value ) * ( $whole ? $qty : 1 ) ) : wc_format_localized_decimal( $value ) . '%';
					$unit     = $shown( $value > 0 ? self::discounted( $price, $value, $s ) : $price );
					$active   = $qty === $first;
					$label    = str_replace( '{qty}', $qty, $qty === $last && $qty > 1 ? $s['row_text_last'] : $s['row_text'] );
					list( $pre, $post ) = array_pad( explode( '{price}', $s['unit_text'], 2 ), 2, '' );
					?>
				<<?php echo $tag; // phpcs:ignore ?> class="wsb-qd__tier<?php echo $active ? ' wsb-qd__tier--active' : ''; ?><?php echo $qty === $badge ? ' wsb-qd__tier--best' : ''; ?>"<?php echo 'button' === $tag ? ' type="button" aria-pressed="' . ( $active ? 'true' : 'false' ) . '"' : ''; ?> data-wsb-qd-min="<?php echo esc_attr( $qty ); ?>" data-wsb-qd-value="<?php echo esc_attr( $value ); ?>">
					<?php if ( 'button' === $tag ) : ?><span class="wsb-qd__radio" aria-hidden="true"></span><?php endif; ?>
					<span class="wsb-qd__main">
						<span class="wsb-qd__qty"><?php echo esc_html( $label ); ?></span>
						<?php if ( $value > 0 ) : ?>
						<span class="wsb-qd__save"><?php echo esc_html( str_replace( '{discount}', $discount, $s['save_text'] ) ); ?></span>
						<?php endif; ?>
						<?php if ( $s['show_unit'] ) : ?>
						<span class="wsb-qd__unit"<?php if ( $varies ) echo ' hidden'; ?>><?php echo esc_html( $pre ) . '<span data-wsb-qd-unit>' . esc_html( $money( $unit ) ) . '</span>' . esc_html( $post ); ?></span>
						<?php endif; ?>
					</span>
					<?php if ( $s['show_total'] ) : ?>
					<span class="wsb-qd__prices"<?php if ( $unsure ) echo ' hidden'; ?>>
						<span class="wsb-qd__total" data-wsb-qd-total><?php
							/* translators: %s: lowest price */
							echo esc_html( $varies ? sprintf( __( 'From %s', 'wsb-pro' ), $money( $unit * $qty ) ) : $money( $unit * $qty ) ); ?></span>
						<?php if ( $value > 0 ) : ?>
						<del class="wsb-qd__was" data-wsb-qd-was<?php if ( $varies ) echo ' hidden'; ?>><?php echo esc_html( $money( $shown( $price ) * $qty ) ); ?></del>
						<?php endif; ?>
					</span>
					<?php endif; ?>
					<?php if ( $qty === $badge ) : ?>
					<span class="wsb-qd__badge"><?php echo esc_html( $s['badge_text'] ); ?></span>
					<?php endif; ?>
				</<?php echo $tag; // phpcs:ignore ?>>
				<?php endforeach; ?>
			</div>
			<p class="wsb-qd__summary" data-wsb-qd-sum aria-live="polite" hidden></p>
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
