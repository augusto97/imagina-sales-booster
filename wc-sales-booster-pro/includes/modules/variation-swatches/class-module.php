<?php
/**
 * Variation Swatches Module — colour circles, photos and size buttons in
 * place of WooCommerce's dropdown menus.
 *
 * The menus stay in the page and keep doing the work: a swatch only selects
 * the matching option, so prices, stock and other plugins behave as always.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Variation_Swatches {

	const MODULE_ID = 'variation_swatches';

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

	/** @var WSB_Module_Manager|null */
	private $manager = null;

	private static function settings( array $config ): array {
		return wp_parse_args( $config['settings'] ?? array(), array(
			'color_as'         => 'circle',
			'color_attributes' => '',
			'colors'           => array(),
			'show_name'        => true,
			'unavailable'      => 'cross',
			'max_options'      => 40,
			'size'             => 'medium',
		) );
	}

	/** Hook into WooCommerce's option menus. */
	public function register_frontend( WSB_Module_Manager $manager, array $config ): void {
		$this->manager = $manager;
		add_filter( 'woocommerce_dropdown_variation_attribute_options_html', array( $this, 'add_swatches' ), 20, 2 );
	}

	public function has_content( $product, array $config ): bool {
		return $product->is_type( 'variable' );
	}

	/** Add the swatches after one option menu. */
	public function add_swatches( $html, $args ) {
		$product = $args['product'] ?? null;
		if ( ! $product instanceof WC_Product || ! $this->manager || false === strpos( (string) $html, '<select' ) || ! $this->manager->shows_for( self::MODULE_ID, $product ) ) {
			return $html;
		}
		$config   = $this->manager->config_for( self::MODULE_ID, $product );
		$swatches = $this->swatches( $product, (string) $args['attribute'], (array) $args['options'], $config, (string) ( $args['selected'] ?? '' ) );
		if ( '' === $swatches ) {
			return $html;
		}
		do_action( 'wsb_module_rendered', self::MODULE_ID, $this );
		// Hidden from sight, not from the form; shown when scripts are off.
		return '<div class="wsb-sw-native">' . $html . '</div>' . $swatches
			. '<noscript><style>.wsb-sw-native{position:static!important;width:auto!important;height:auto!important;clip-path:none!important}.wsb-sw{display:none!important}</style></noscript>';
	}

	/** Whether an attribute is about colour. */
	private static function is_color( string $attribute, array $s ): bool {
		$slug  = sanitize_title( remove_accents( wc_attribute_label( $attribute ) ) ) . ' ' . str_replace( 'pa_', '', sanitize_title( $attribute ) );
		$words = array_filter( array_map( 'sanitize_title', explode( ',', (string) $s['color_attributes'] ) ) );
		foreach ( array_merge( array( 'color', 'colour', 'tono' ), $words ) as $word ) {
			if ( false !== strpos( $slug, $word ) ) {
				return true;
			}
		}
		return false;
	}

	/** Colour(s) of an option: chosen in the settings, or known by its name. */
	private static function color_of( string $value, string $label, array $s ): string {
		$key = sanitize_title( remove_accents( $label ) );
		foreach ( (array) $s['colors'] as $row ) {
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

	/** Photo of the first variation with each value of an attribute. */
	private static function photos( WC_Product $product, string $attribute ): array {
		$ids = array_slice( array_map( 'intval', $product->get_children() ), 0, 100 );
		WSB_Products::prime_variations( array( $product->get_id() ) );
		$images = array();
		foreach ( $ids as $id ) {
			$value = (string) get_post_meta( $id, 'attribute_' . sanitize_title( $attribute ), true );
			$image = (int) get_post_meta( $id, '_thumbnail_id', true );
			if ( '' !== $value && $image && ! isset( $images[ $value ] ) ) {
				$images[ $value ] = $image;
			}
		}
		// Every option with the same photo tells nothing.
		if ( count( array_unique( $images ) ) < 2 ) {
			return array();
		}
		_prime_post_caches( array_values( $images ), false, true );
		return $images;
	}

	private function swatches( WC_Product $product, string $attribute, array $options, array $config, string $selected ): string {
		$s = self::settings( $config );
		if ( ! $options || count( $options ) > absint( $s['max_options'] ) ) {
			return '';
		}

		// Value => label, in the order of the attribute.
		$labels = array();
		if ( taxonomy_exists( $attribute ) ) {
			foreach ( wc_get_product_terms( $product->get_id(), $attribute, array( 'fields' => 'all' ) ) as $term ) {
				if ( in_array( $term->slug, $options, true ) ) {
					$labels[ $term->slug ] = apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute, $product );
				}
			}
		} else {
			foreach ( $options as $option ) {
				$labels[ $option ] = apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute, $product );
			}
		}

		$is_color = self::is_color( $attribute, $s );
		$photos   = $is_color && 'photo' === $s['color_as'] ? self::photos( $product, $attribute ) : array();
		$d        = wp_parse_args( $config['design'] ?? array(), array(
			'accent_color'  => '#111827',
			'text_color'    => '#111827',
			'border_color'  => '#C9CED6',
			'bg_color'      => '#FFFFFF',
			'border_radius' => 6,
		) );
		$css = '--wsb-sw-radius:' . absint( $d['border_radius'] ) . 'px;';
		foreach ( array( 'accent' => 'accent_color', 'text' => 'text_color', 'border' => 'border_color', 'bg' => 'bg_color' ) as $var => $key ) {
			$color = sanitize_hex_color( $d[ $key ] );
			$css  .= $color ? '--wsb-sw-' . $var . ':' . $color . ';' : '';
		}
		$size = in_array( $s['size'], array( 'small', 'medium', 'large' ), true ) ? $s['size'] : 'medium';

		ob_start();
		?>
		<div class="wsb-sw wsb-sw--<?php echo esc_attr( $size ); ?> wsb-sw--off-<?php echo 'hide' === $s['unavailable'] ? 'hide' : 'cross'; ?>"
			data-wsb-module="variation_swatches" data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
			style="<?php echo esc_attr( $css ); ?>" role="group" aria-label="<?php echo esc_attr( wc_attribute_label( $attribute, $product ) ); ?>">
			<?php foreach ( $labels as $value => $label ) :
				$value = (string) $value;
				$color = $is_color ? self::color_of( $value, (string) $label, $s ) : '';
				$photo = isset( $photos[ $value ] ) ? wp_get_attachment_image_url( $photos[ $value ], 'woocommerce_gallery_thumbnail' ) : '';
				$kind  = $photo ? 'photo' : ( $color ? 'color' : 'text' );
				$on    = $value === $selected || sanitize_title( $selected ) === $value;
				?>
			<button type="button" class="wsb-sw__opt wsb-sw__opt--<?php echo esc_attr( $kind ); ?><?php echo $on ? ' wsb-sw__opt--on' : ''; ?>"
				data-wsb-sw="<?php echo esc_attr( $value ); ?>" aria-pressed="<?php echo $on ? 'true' : 'false'; ?>"
				<?php if ( 'text' !== $kind ) : ?>aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>"<?php endif; ?>><?php
				if ( 'photo' === $kind ) {
					echo '<img src="' . esc_url( $photo ) . '" alt="" loading="lazy" width="56" height="56">';
				} elseif ( 'color' === $kind ) {
					$two = explode( ',', $color );
					echo '<span class="wsb-sw__dot" style="background:' . esc_attr( isset( $two[1] ) ? "linear-gradient(135deg,{$two[0]} 50%,{$two[1]} 50%)" : $color ) . '"></span>';
				} else {
					echo esc_html( $label );
				}
			?></button>
			<?php endforeach; ?>
			<?php if ( $is_color && $s['show_name'] ) : ?>
			<span class="wsb-sw__name" data-wsb-sw-name aria-hidden="true"></span>
			<?php endif; ?>
		</div>
		<?php
		return trim( (string) ob_get_clean() );
	}

	/** Admin preview: every option of the product, as in its form. */
	public function render( $product, array $config ): void {
		if ( apply_filters( 'wsb/variation_swatches/sample', false ) ) {
			$sample = array(
				__( 'Color', 'wsb-pro' ) => array( __( 'Black', 'wsb-pro' ), __( 'Blue', 'wsb-pro' ), __( 'Red', 'wsb-pro' ) ),
				__( 'Size', 'wsb-pro' )  => array( 'S', 'M', 'L' ),
			);
			foreach ( $sample as $attribute => $options ) {
				$this->print_group( $attribute, $this->swatches( $product, $attribute, $options, $config, $options[0] ) );
			}
			return;
		}
		if ( ! $product->is_type( 'variable' ) || did_action( 'wp_head' ) ) {
			return; // on the storefront the swatches live in the product form
		}
		$chosen = $product->get_default_attributes();
		foreach ( $product->get_variation_attributes() as $attribute => $options ) {
			$this->print_group( wc_attribute_label( $attribute, $product ), $this->swatches( $product, $attribute, $options, $config, (string) ( $chosen[ sanitize_title( $attribute ) ] ?? reset( $options ) ) ) );
		}
	}

	private function print_group( string $label, string $swatches ): void {
		if ( '' !== $swatches ) {
			echo '<p style="margin:0 0 6px;font-weight:600">' . esc_html( $label ) . '</p>' . $swatches . '<div style="height:18px"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in swatches().
		}
	}

	public function get_ajax_data( $product ): array {
		return array();
	}

	public function is_critical(): bool {
		return true;
	}
}
