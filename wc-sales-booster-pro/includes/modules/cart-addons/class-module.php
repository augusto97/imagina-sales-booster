<?php
/**
 * Cart Suggestions Module — products to add with one click on the cart page.
 *
 * Suggests, in this order: products chosen by hand, the cross-sells of what
 * is in the cart, what other shoppers bought with it, and (optional) the
 * store's best sellers. Variable products get their option picker right there.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Cart_Addons {

	const MODULE_ID = 'cart_addons';

	private static function settings( array $config ): array {
		return wp_parse_args( $config['settings'] ?? array(), array(
			'title'              => __( 'Add to your order', 'wsb-pro' ),
			'max_products'       => 4,
			'source'             => 'auto',
			'manual_product_ids' => '',
			'fallback_popular'   => true,
			'max_price'          => 0,
			'button_text'        => __( 'Add', 'wsb-pro' ),
			'adding_text'        => __( 'Adding...', 'wsb-pro' ),
			'added_text'         => __( 'Added', 'wsb-pro' ),
			'replace_wc'         => true,
			'layout'             => 'grid',
			'margin_top'         => 32,
			'margin_bottom'      => 32,
		) );
	}

	/** Products to suggest for the products given (those already in the cart). */
	public static function suggestions( array $s, array $in_cart ): array {
		static $memo = array();
		$key = md5( wp_json_encode( array( $s, $in_cart ) ) );
		if ( isset( $memo[ $key ] ) ) {
			return $memo[ $key ];
		}
		require_once WSB_PLUGIN_DIR . 'includes/modules/bought-together/class-module.php';

		$max   = max( 1, min( 12, absint( $s['max_products'] ) ) );
		$found = array();
		$take  = static function ( array $ids ) use ( &$found, $in_cart, $max, $s ) {
			$ids = array_values( array_diff( array_unique( array_map( 'absint', $ids ) ), $in_cart, array_keys( $found ), array( 0 ) ) );
			$ids = array_slice( $ids, 0, 12 );
			WSB_Products::prime( $ids );
			WSB_Products::prime_variations( $ids );
			foreach ( $ids as $id ) {
				if ( count( $found ) >= $max ) {
					return;
				}
				$p = wc_get_product( $id );
				if ( WSB_Module_Bought_Together::can_bundle( $p ) && ( ! (float) $s['max_price'] || (float) $p->get_price() <= (float) $s['max_price'] ) ) {
					$found[ $id ] = $p;
				}
			}
		};

		if ( '' !== trim( (string) $s['manual_product_ids'] ) ) {
			$take( explode( ',', (string) $s['manual_product_ids'] ) );
		}
		if ( 'manual' !== $s['source'] ) {
			WSB_Products::prime( $in_cart );
			$cross = array();
			foreach ( $in_cart as $id ) {
				$p     = wc_get_product( $id );
				$cross = $p ? array_merge( $cross, $p->get_cross_sell_ids() ) : $cross;
			}
			$take( $cross );
			$bt = new WSB_Module_Bought_Together();
			// The last products added say most about what comes next.
			foreach ( array_slice( array_reverse( $in_cart ), 0, 3 ) as $id ) {
				if ( count( $found ) < $max ) {
					$take( $bt->get_copurchased( $id, 12, 90 ) );
				}
			}
			if ( count( $found ) < $max && $s['fallback_popular'] ) {
				$popular = get_transient( 'wsb_popular_ids' );
				if ( ! is_array( $popular ) ) {
					$popular = wc_get_products( array( 'status' => 'publish', 'visibility' => 'catalog', 'stock_status' => 'instock', 'limit' => 24, 'orderby' => 'popularity', 'order' => 'DESC', 'return' => 'ids' ) );
					set_transient( 'wsb_popular_ids', $popular, 6 * HOUR_IN_SECONDS );
				}
				$take( $popular );
			}
		}
		/** Filter the products suggested on the cart page. */
		return $memo[ $key ] = array_values( apply_filters( 'wsb/cart_addons/products', $found, $in_cart ) );
	}

	/** Products in the cart, or the given one (admin preview). */
	private static function base_ids( $product ): array {
		if ( $product ) {
			return array( $product->get_id() );
		}
		$ids = array();
		foreach ( WC()->cart ? WC()->cart->get_cart() : array() as $item ) {
			$ids[] = (int) $item['product_id'];
		}
		return array_values( array_unique( $ids ) );
	}

	public function has_content( $product, array $config ): bool {
		$ids = self::base_ids( $product );
		return $ids && self::suggestions( self::settings( $config ), $ids );
	}

	public function render( $product, array $config ): void {
		$s   = self::settings( $config );
		$ids = self::base_ids( $product );
		$all = $ids ? self::suggestions( $s, $ids ) : array();
		if ( ! $all ) {
			return;
		}
		// WooCommerce's own "You may be interested in…" would repeat them.
		if ( $s['replace_wc'] ) {
			remove_action( 'woocommerce_cart_collaterals', 'woocommerce_cross_sell_display' );
		}

		$d = wp_parse_args( $config['design'] ?? array(), array(
			'bg_color'      => '#FFFFFF',
			'border_color'  => '#E5E7EB',
			'text_color'    => '#111827',
			'btn_bg'        => WSB_UI::accent(),
			'btn_text'      => WSB_UI::on_accent(),
			'border_radius' => WSB_UI::radius(),
		) );
		$css = sprintf( 'margin-top:%dpx;margin-bottom:%dpx;--wsb-ca-radius:%dpx;', absint( $s['margin_top'] ), absint( $s['margin_bottom'] ), absint( $d['border_radius'] ) );
		foreach ( array( 'bg' => 'bg_color', 'border' => 'border_color', 'text' => 'text_color', 'btn-bg' => 'btn_bg', 'btn-text' => 'btn_text' ) as $var => $key ) {
			$color = sanitize_hex_color( $d[ $key ] );
			if ( $color ) {
				$css .= '--wsb-ca-' . $var . ':' . $color . ';';
			}
		}
		?>
		<section class="wsb-ca wsb-ca--<?php echo 'carousel' === $s['layout'] ? 'carousel' : 'grid'; ?>" data-wsb-module="cart_addons" style="<?php echo esc_attr( $css ); ?>"
			aria-label="<?php echo esc_attr( $s['title'] ); ?>"
			data-wsb-ca-adding="<?php echo esc_attr( $s['adding_text'] ); ?>"
			data-wsb-ca-added="<?php echo esc_attr( $s['added_text'] ); ?>"
			data-wsb-ca-error="<?php esc_attr_e( 'The product could not be added to your cart.', 'wsb-pro' ); ?>">
			<h2 class="wsb-ca__title"><?php echo esc_html( $s['title'] ); ?></h2>
			<ul class="wsb-ca__list">
				<?php foreach ( $all as $p ) :
					$off = WSB_Products::discount_percent( $p );
					?>
				<li class="wsb-ca__item" data-wsb-product="<?php echo esc_attr( $p->get_id() ); ?>" data-wsb-pick-scope>
					<a class="wsb-ca__img" href="<?php echo esc_url( $p->get_permalink() ); ?>" tabindex="-1" aria-hidden="true" data-wsb-pick-img><?php echo $p->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy', 'alt' => '' ) ); // phpcs:ignore ?><?php if ( $off > 0 ) : ?><span class="wsb-ca__off">-<?php echo esc_html( $off ); ?>%</span><?php endif; ?></a>
					<div class="wsb-ca__body">
						<a class="wsb-ca__name" href="<?php echo esc_url( $p->get_permalink() ); ?>"><?php echo esc_html( $p->get_name() ); ?></a>
						<span class="wsb-ca__price" data-wsb-pick-price><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
						<?php WSB_Picker::render( $p ); ?>
						<button type="button" class="wsb-ca__btn" data-wsb-ca-add="<?php echo esc_attr( $p->get_id() ); ?>"
							aria-label="<?php echo esc_attr( $s['button_text'] . ': ' . $p->get_name() ); ?>"><?php echo WSB_UI::icon( 'plus', '', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><span><?php echo esc_html( $s['button_text'] ); ?></span></button>
					</div>
				</li>
				<?php endforeach; ?>
			</ul>
			<p class="wsb-ca__note" data-wsb-ca-note role="status" hidden></p>
		</section>
		<?php
	}

	public function get_ajax_data( $product ): array {
		return array();
	}

	public function is_critical(): bool {
		return false;
	}
}
