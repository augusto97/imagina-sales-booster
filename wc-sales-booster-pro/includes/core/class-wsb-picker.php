<?php
/**
 * Visual option picker (colour dots, photos, size buttons) for any variable
 * product shown inside a block: Bought Together, Cart Suggestions, the sticky
 * bar and the quick-choice window of the product cards.
 *
 * Colours come from the Variation Swatches settings (used even when that
 * module is off) and from the names it already knows.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Picker {

	const ENDPOINT = 'wsb_quick';

	/** Common colour names, Spanish and English (without accents). */
	const COLORS = array(
		'negro' => '#111111', 'black' => '#111111', 'blanco' => '#FFFFFF', 'white' => '#FFFFFF', 'gris' => '#9CA3AF', 'gray' => '#9CA3AF', 'grey' => '#9CA3AF',
		'plomo' => '#6B7280', 'plata' => '#C0C4CC', 'plateado' => '#C0C4CC', 'silver' => '#C0C4CC', 'dorado' => '#D4AF37', 'oro' => '#D4AF37', 'gold' => '#D4AF37',
		'rojo' => '#DC2626', 'red' => '#DC2626', 'vino' => '#7F1D1D', 'burdeos' => '#7F1D1D', 'guinda' => '#7F1D1D', 'burgundy' => '#7F1D1D', 'wine' => '#7F1D1D',
		'azul' => '#2563EB', 'blue' => '#2563EB', 'azul-marino' => '#1E2A4A', 'marino' => '#1E2A4A', 'navy' => '#1E2A4A', 'navy-blue' => '#1E2A4A', 'celeste' => '#7DD3FC', 'light-blue' => '#7DD3FC', 'azulino' => '#1D4ED8',
		'turquesa' => '#2DD4BF', 'turquoise' => '#2DD4BF', 'aqua' => '#22D3EE', 'cian' => '#22D3EE', 'cyan' => '#22D3EE', 'verde' => '#16A34A', 'green' => '#16A34A', 'verde-oscuro' => '#14532D', 'olivo' => '#6B7032', 'verde-olivo' => '#6B7032', 'verde-militar' => '#4B5320', 'olive' => '#6B7032',
		'menta' => '#A7F3D0', 'mint' => '#A7F3D0', 'lima' => '#A3E635', 'lime' => '#A3E635', 'amarillo' => '#FACC15', 'yellow' => '#FACC15', 'mostaza' => '#CA8A04', 'mustard' => '#CA8A04',
		'naranja' => '#F97316', 'anaranjado' => '#F97316', 'orange' => '#F97316', 'coral' => '#FB7185', 'salmon' => '#FDA4A0', 'rosado' => '#F9A8D4', 'rosa' => '#F9A8D4', 'pink' => '#F9A8D4', 'fucsia' => '#D946A6', 'fuchsia' => '#D946A6', 'palo-rosa' => '#D8A7A7',
		'morado' => '#7E22CE', 'purpura' => '#7E22CE', 'purple' => '#7E22CE', 'violeta' => '#8B5CF6', 'violet' => '#8B5CF6', 'lila' => '#C4B5FD', 'lavanda' => '#C4B5FD', 'lavender' => '#C4B5FD',
		'marron' => '#78350F', 'cafe' => '#78350F', 'brown' => '#78350F', 'chocolate' => '#4A2C17', 'camel' => '#C19A6B', 'beige' => '#E8DCC4', 'crema' => '#FFF6DC', 'cream' => '#FFF6DC', 'hueso' => '#F3EDE0', 'marfil' => '#FFFBEA', 'ivory' => '#FFFBEA', 'arena' => '#D9C7A3', 'sand' => '#D9C7A3', 'nude' => '#E3BC9A', 'caqui' => '#A89F68', 'khaki' => '#A89F68',
	);

	public static function register_hooks(): void {
		add_action( 'wc_ajax_' . self::ENDPOINT, array( __CLASS__, 'ajax_quick' ) );
	}

	/**
	 * Variations that can be bought now and are fully defined (one with an
	 * "Any size" attribute would need a second choice: product page).
	 *
	 * @return array<int,array{label:string,price:float,regular:float,attrs:array,image:int}>
	 */
	public static function options( WC_Product $p ): array {
		static $memo = array();
		if ( isset( $memo[ $p->get_id() ] ) ) {
			return $memo[ $p->get_id() ];
		}
		$children = array_slice( array_map( 'intval', $p->get_children() ), 0, 100 );
		_prime_post_caches( $children, true, true );
		$names = self::names( $p );

		$out = array();
		foreach ( $children as $id ) {
			$v = wc_get_product( $id );
			if ( ! $v instanceof WC_Product_Variation || ! $v->variation_is_visible() || ! $v->is_purchasable() || ! $v->is_in_stock() ) {
				continue;
			}
			$attrs = array_map( 'strval', $v->get_variation_attributes() );
			if ( ! $attrs || in_array( '', $attrs, true ) ) {
				continue;
			}
			$label = array();
			foreach ( $attrs as $key => $value ) {
				$label[] = $names[ $key ][ $value ] ?? $value;
			}
			$out[ $id ] = array(
				'label'   => implode( ', ', $label ),
				'price'   => (float) wc_get_price_to_display( $v ),
				'regular' => $v->is_on_sale() ? (float) wc_get_price_to_display( $v, array( 'price' => $v->get_regular_price() ) ) : 0.0,
				'attrs'   => $attrs,
				'image'   => (int) get_post_meta( $id, '_thumbnail_id', true ),
			);
		}
		return $memo[ $p->get_id() ] = $out;
	}

	/** attribute_key => ( value => name ), in the order set for the attribute. */
	private static function names( WC_Product $p ): array {
		$names = array();
		foreach ( $p->get_attributes() as $attribute ) {
			if ( ! $attribute instanceof WC_Product_Attribute || ! $attribute->get_variation() ) {
				continue;
			}
			$key = 'attribute_' . sanitize_title( $attribute->get_name() );
			if ( $attribute->is_taxonomy() ) {
				// From the cached terms: no query per option.
				foreach ( WSB_Products::attribute_terms( $p->get_id(), $attribute->get_name() ) as $term ) {
					$names[ $key ][ $term->slug ] = $term->name;
				}
			} else {
				foreach ( $attribute->get_options() as $option ) {
					$names[ $key ][ $option ] = $option;
				}
			}
		}
		return $names;
	}

	/**
	 * Print the picker of a variable product (nothing for other types).
	 *
	 * The choice is announced with a bubbling `wsb:pick` event and kept in
	 * data-value (variation ID, '' while incomplete). Inside the nearest
	 * [data-wsb-pick-scope], [data-wsb-pick-price] and [data-wsb-pick-img]
	 * follow it.
	 *
	 * @param WC_Product $p    Product.
	 * @param array      $args form: mirror the page's product form; size: small|medium.
	 */
	public static function render( WC_Product $p, array $args = array() ): void {
		if ( ! $p->is_type( 'variable' ) ) {
			return;
		}
		$options = self::options( $p );
		if ( ! $options ) {
			return;
		}
		$swatches = json_decode( (string) get_option( 'wsb_module_variation_swatches', '{}' ), true );
		$s        = wp_parse_args( (array) ( $swatches['settings'] ?? array() ), array( 'color_attributes' => '', 'colors' => array(), 'color_as' => 'circle' ) );
		$names    = self::names( $p );
		$keys     = array_keys( reset( $options )['attrs'] );
		$keys     = array_values( array_merge( array_intersect( array_keys( $names ), $keys ), array_diff( $keys, array_keys( $names ) ) ) );

		// Photo per colour when the store shows colours as photos.
		$images = array_unique( array_filter( wp_list_pluck( $options, 'image' ) ) );
		if ( $images ) {
			_prime_post_caches( array_values( $images ), false, true );
		}
		$vars = array();
		foreach ( $options as $id => $o ) {
			$row = array( 'i' => $id, 'a' => array(), 'p' => $o['price'] );
			foreach ( $keys as $k ) {
				$row['a'][] = $o['attrs'][ $k ] ?? '';
			}
			if ( $o['regular'] > $o['price'] ) {
				$row['r'] = $o['regular'];
			}
			if ( $o['image'] && count( $images ) > 1 ) {
				$row['m'] = (string) wp_get_attachment_image_url( $o['image'], 'woocommerce_thumbnail' );
			}
			$vars[] = $row;
		}

		$defaults = $p->get_default_attributes();
		$form     = ! empty( $args['form'] );
		?>
		<div class="wsb-pick wsb-pick--<?php echo 'medium' === ( $args['size'] ?? '' ) ? 'medium' : 'small'; ?>" data-wsb-pick="<?php echo esc_attr( wp_json_encode( $vars ) ); ?>" data-value=""
			<?php echo $form ? 'data-wsb-pick-form="1"' : ''; ?>>
			<?php
			foreach ( $keys as $i => $key ) :
				$used   = array_unique( array_map( static function ( $o ) use ( $key ) { return $o['attrs'][ $key ] ?? ''; }, $options ) );
				$values = array_merge( array_values( array_intersect( array_map( 'strval', array_keys( $names[ $key ] ?? array() ) ), $used ) ), array() );
				$values = array_merge( $values, array_values( array_diff( $used, $values ) ) );
				$name   = str_replace( 'attribute_', '', $key );
				$label  = wc_attribute_label( $name, $p );
				$color  = self::is_color( $name . ' ' . $label, $s );
				$chosen = 1 === count( $values ) ? $values[0] : (string) ( $defaults[ $name ] ?? '' );
				?>
			<div class="wsb-pick__group" role="group" aria-label="<?php echo esc_attr( $label ); ?>" data-wsb-pick-attr="<?php echo esc_attr( $key ); ?>">
				<span class="wsb-pick__label"><?php echo esc_html( $label ); ?><span class="wsb-pick__value" data-wsb-pick-name></span></span>
				<span class="wsb-pick__opts">
				<?php
				foreach ( $values as $value ) :
					$text  = (string) ( $names[ $key ][ $value ] ?? $value );
					$hex   = $color ? self::color_of( $value, $text, $s ) : '';
					$photo = '';
					if ( $color && ( 'photo' === $s['color_as'] || ! $hex ) && count( $images ) > 1 ) {
						foreach ( $options as $o ) {
							if ( ( $o['attrs'][ $key ] ?? '' ) === $value && $o['image'] ) {
								$photo = (string) wp_get_attachment_image_url( $o['image'], 'woocommerce_gallery_thumbnail' );
								break;
							}
						}
					}
					$kind = $photo ? 'photo' : ( $hex ? 'color' : 'text' );
					$on   = '' !== $chosen && $chosen === $value;
					?>
					<button type="button" class="wsb-pick__opt wsb-pick__opt--<?php echo esc_attr( $kind . ( $on ? ' is-on' : '' ) ); ?>" data-v="<?php echo esc_attr( $value ); ?>" data-n="<?php echo esc_attr( $text ); ?>" aria-pressed="<?php echo $on ? 'true' : 'false'; ?>"<?php echo 'text' === $kind ? '' : ' aria-label="' . esc_attr( $text ) . '" title="' . esc_attr( $text ) . '"'; ?>><?php
						if ( $photo ) {
							echo '<img src="' . esc_url( $photo ) . '" alt="" width="40" height="40" loading="lazy">';
						} elseif ( $hex ) {
							echo '<span class="wsb-pick__dot" style="background:' . esc_attr( self::background( $hex ) ) . '"></span>';
						} else {
							echo esc_html( $text );
						}
					?></button>
				<?php endforeach; ?>
				</span>
			</div>
			<?php endforeach; ?>
			<span class="wsb-pick__error" data-wsb-pick-error role="alert" hidden><?php esc_html_e( 'Choose an option', 'wsb-pro' ); ?></span>
		</div>
		<?php
	}

	/** CSS background of one colour, or of two ("Black / Red") half and half. */
	public static function background( string $color ): string {
		$two = explode( ',', $color );
		return isset( $two[1] ) ? "linear-gradient(135deg,{$two[0]} 50%,{$two[1]} 50%)" : $color;
	}

	/** Whether an attribute is about colour. */
	public static function is_color( string $attribute, array $s = array() ): bool {
		$slug  = str_replace( 'pa_', '', sanitize_title( remove_accents( $attribute ) ) );
		$words = array_filter( array_map( 'sanitize_title', explode( ',', (string) ( $s['color_attributes'] ?? '' ) ) ) );
		foreach ( array_merge( array( 'color', 'colour', 'tono' ), $words ) as $word ) {
			if ( false !== strpos( $slug, $word ) ) {
				return true;
			}
		}
		return false;
	}

	/** Colour(s) of an option: chosen in the settings, or known by its name. */
	public static function color_of( string $value, string $label, array $s ): string {
		$key = sanitize_title( remove_accents( $label ) );
		foreach ( (array) ( $s['colors'] ?? array() ) as $row ) {
			if ( sanitize_title( remove_accents( (string) ( $row['name'] ?? '' ) ) ) === $key && sanitize_hex_color( $row['color'] ?? '' ) ) {
				return sanitize_hex_color( $row['color'] );
			}
		}
		if ( preg_match( '/^#[0-9a-f]{6}$/i', $label ) ) {
			return $label;
		}
		foreach ( array( $key, sanitize_title( $value ) ) as $k ) {
			if ( isset( self::COLORS[ $k ] ) ) {
				return self::COLORS[ $k ];
			}
		}
		// "Negro / Rojo", "Rojo y blanco": both, half and half.
		$parts = preg_split( '/-(?:y|and|con|e)-|-/', $key );
		if ( 2 === count( (array) $parts ) && isset( self::COLORS[ $parts[0] ], self::COLORS[ $parts[1] ] ) ) {
			return self::COLORS[ $parts[0] ] . ',' . self::COLORS[ $parts[1] ];
		}
		return isset( $parts[0], self::COLORS[ $parts[0] ] ) ? self::COLORS[ $parts[0] ] : '';
	}

	/**
	 * Quick-choice window of a product card: photo, price and options, so a
	 * variable product is added without leaving the page. Read-only.
	 */
	public static function ajax_quick(): void {
		$p = wc_get_product( absint( $_GET['id'] ?? 0 ) ); // phpcs:ignore WordPress.Security.NonceVerification
		if ( ! $p || 'publish' !== $p->get_status() || ! $p->is_visible() || post_password_required( $p->get_id() ) || ! $p->is_purchasable() || ! $p->is_in_stock() || ( $p->is_type( 'variable' ) && ! self::options( $p ) ) ) {
			wp_send_json( array( 'success' => false ) );
		}
		ob_start();
		?>
		<div class="wsb-quick__media" data-wsb-pick-img><?php echo $p->get_image( 'woocommerce_thumbnail', array( 'alt' => '', 'loading' => 'eager' ) ); // phpcs:ignore WordPress.Security.EscapeOutput ?></div>
		<div class="wsb-quick__info">
			<h2 class="wsb-quick__name" id="wsb-quick-title"><?php echo esc_html( $p->get_name() ); ?></h2>
			<div class="wsb-quick__price" data-wsb-pick-price><?php echo wp_kses_post( $p->get_price_html() ); ?></div>
			<?php self::render( $p, array( 'size' => 'medium' ) ); ?>
			<button type="button" class="wsb-quick__add" data-wsb-quick-add="<?php echo esc_attr( $p->get_id() ); ?>" data-added="<?php esc_attr_e( 'Added', 'wsb-pro' ); ?>" data-error="<?php esc_attr_e( 'The product could not be added to your cart.', 'wsb-pro' ); ?>"><?php esc_html_e( 'Add to Cart', 'wsb-pro' ); ?></button>
			<p class="wsb-quick__note" data-wsb-quick-note role="alert" hidden></p>
			<a class="wsb-quick__more" href="<?php echo esc_url( $p->get_permalink() ); ?>"><?php esc_html_e( 'See all the details', 'wsb-pro' ); ?></a>
		</div>
		<?php
		wp_send_json( array( 'success' => true, 'html' => ob_get_clean() ) );
	}

	/**
	 * Whether a card may offer "choose options" in the quick window. Cheap on
	 * purpose (no variation is loaded): when the window finds nothing to
	 * choose, the link just opens the product.
	 */
	public static function can_quick( WC_Product $p ): bool {
		return $p->is_type( 'variable' ) && $p->is_purchasable() && $p->is_in_stock();
	}

	/** Small colour dots of a product card, from its cached terms (no queries). */
	public static function dots( WC_Product $p, int $max = 5 ): string {
		$config = json_decode( (string) get_option( 'wsb_module_variation_swatches', '{}' ), true );
		$s      = (array) ( $config['settings'] ?? array() );
		foreach ( self::names( $p ) as $key => $names ) {
			$name = str_replace( 'attribute_', '', $key );
			if ( ! self::is_color( $name . ' ' . wc_attribute_label( $name, $p ), $s ) ) {
				continue;
			}
			$out = '';
			$n   = 0;
			foreach ( $names as $value => $text ) {
				$hex = self::color_of( (string) $value, (string) $text, $s );
				if ( ! $hex ) {
					continue;
				}
				if ( ++$n <= $max ) {
					$out .= '<span class="wsb-dots__dot" style="background:' . esc_attr( self::background( $hex ) ) . '"></span>';
				}
			}
			if ( $n > 1 ) {
				/* translators: %d: number of colours */
				return '<span class="wsb-dots" role="img" aria-label="' . esc_attr( sprintf( _n( '%d colour', '%d colours', $n, 'wsb-pro' ), $n ) ) . '">' . $out . ( $n > $max ? '<span class="wsb-dots__more">+' . ( $n - $max ) . '</span>' : '' ) . '</span>';
			}
		}
		return '';
	}

	/** Stars drawn with SVG, filled to the average. */
	public static function stars( float $avg ): string {
		return '<span class="wsb-stars" style="--v:' . esc_attr( round( $avg / 5 * 100, 1 ) ) . '%" aria-hidden="true"></span>';
	}
}
