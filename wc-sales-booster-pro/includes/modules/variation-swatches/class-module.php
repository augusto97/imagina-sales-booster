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
			'layout'           => 'stacked',
			'shape'            => 'round',
			'chosen_style'     => 'solid',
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
			foreach ( WSB_Products::attribute_terms( $product->get_id(), $attribute ) as $term ) {
				if ( in_array( $term->slug, $options, true ) ) {
					$labels[ $term->slug ] = apply_filters( 'woocommerce_variation_option_name', $term->name, $term, $attribute, $product );
				}
			}
		} else {
			foreach ( $options as $option ) {
				$labels[ $option ] = apply_filters( 'woocommerce_variation_option_name', $option, null, $attribute, $product );
			}
		}

		$is_color = WSB_Picker::is_color( $attribute . ' ' . wc_attribute_label( $attribute, $product ), $s );
		$photos   = $is_color && 'photo' === $s['color_as'] ? self::photos( $product, $attribute ) : array();
		$d        = wp_parse_args( $config['design'] ?? array(), array(
			'accent_color'  => WSB_UI::accent(),
			'text_color'    => '#111827',
			'border_color'  => '#C9CDD4',
			'bg_color'      => '#FFFFFF',
			'border_radius' => WSB_UI::radius(),
		) );
		$css = WSB_UI::vars( 'wsb-sw', array(
			'accent'    => $d['accent_color'],
			'on-accent' => WSB_UI::on( (string) $d['accent_color'] ),
			'text'      => $d['text_color'],
			'border'    => $d['border_color'],
			'bg'        => $d['bg_color'],
		) ) . '--wsb-sw-radius:' . absint( $d['border_radius'] ) . 'px;';
		$size = in_array( $s['size'], array( 'small', 'medium', 'large' ), true ) ? $s['size'] : 'medium';

		ob_start();
		?>
		<div class="wsb-sw wsb-sw--<?php echo esc_attr( $size ); ?> wsb-sw--off-<?php echo 'hide' === $s['unavailable'] ? 'hide' : 'cross'; ?><?php echo 'theme' === $s['layout'] ? '' : ' wsb-sw--stacked'; ?><?php echo 'square' === $s['shape'] ? ' wsb-sw--square' : ''; ?><?php echo 'outline' === $s['chosen_style'] ? '' : ' wsb-sw--solid'; ?>"
			<?php echo $s['show_name'] ? 'data-wsb-sw-named="1"' : ''; ?>
			data-wsb-module="variation_swatches" data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
			style="<?php echo esc_attr( $css ); ?>" role="group" aria-label="<?php echo esc_attr( wc_attribute_label( $attribute, $product ) ); ?>">
			<?php foreach ( $labels as $value => $label ) :
				$value = (string) $value;
				$color = $is_color ? WSB_Picker::color_of( $value, (string) $label, $s ) : '';
				$photo = isset( $photos[ $value ] ) ? wp_get_attachment_image_url( $photos[ $value ], 'woocommerce_gallery_thumbnail' ) : '';
				$kind  = $photo ? 'photo' : ( $color ? 'color' : 'text' );
				$on    = $value === $selected || sanitize_title( $selected ) === $value;
				?>
			<button type="button" class="wsb-sw__opt wsb-sw__opt--<?php echo esc_attr( $kind ); ?><?php echo $on ? ' wsb-sw__opt--on' : ''; ?>"
				data-wsb-sw="<?php echo esc_attr( $value ); ?>" data-n="<?php echo esc_attr( $label ); ?>" aria-pressed="<?php echo $on ? 'true' : 'false'; ?>"
				<?php if ( 'text' !== $kind ) : ?>aria-label="<?php echo esc_attr( $label ); ?>" title="<?php echo esc_attr( $label ); ?>"<?php endif; ?>><?php
				if ( 'photo' === $kind ) {
					echo '<img src="' . esc_url( $photo ) . '" alt="" loading="lazy" width="56" height="56">';
				} elseif ( 'color' === $kind ) {
					echo '<span class="wsb-sw__dot" style="background:' . esc_attr( WSB_Picker::background( $color ) ) . '"></span>';
				} else {
					echo esc_html( $label );
				}
			?></button>
			<?php endforeach; ?>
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
			echo '<p class="wsb-sw-label" style="margin:0 0 8px;font-weight:600"><label>' . esc_html( $label ) . '</label></p>' . $swatches . '<div style="height:18px"></div>'; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in swatches().
		}
	}

	public function get_ajax_data( $product ): array {
		return array();
	}

	public function is_critical(): bool {
		return true;
	}
}
