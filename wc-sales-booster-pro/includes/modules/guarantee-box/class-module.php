<?php
/**
 * Guarantee Box Module
 *
 * Guarantees, policies & trust icons with multiple layouts.
 * Includes separator options and tooltips (merged from Policy Express).
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Guarantee_Box {

    /** Separator characters ("pipe" is drawn as a hairline). */
    private const SEPARATORS = array( 'none', 'pipe', 'dot', 'slash', 'dash' );

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'texts_ok'          => false,
            'title'             => '',
            'items_count'       => 4,
            'item1_icon'        => 'truck',
            'item1_custom_icon' => '',
            'item1_title'       => __( 'Free Shipping', 'wsb-pro' ),
            'item1_desc'        => __( 'On orders over {free_shipping_min}', 'wsb-pro' ),
            'item2_icon'        => 'return',
            'item2_custom_icon' => '',
            'item2_title'       => __( 'Easy Returns', 'wsb-pro' ),
            'item2_desc'        => __( 'Hassle-free returns', 'wsb-pro' ),
            'item3_icon'        => 'lock',
            'item3_custom_icon' => '',
            'item3_title'       => __( 'Secure Payment', 'wsb-pro' ),
            'item3_desc'        => __( 'Encrypted checkout', 'wsb-pro' ),
            'item4_icon'        => 'support',
            'item4_custom_icon' => '',
            'item4_title'       => __( 'Customer Support', 'wsb-pro' ),
            'item4_desc'        => __( 'We\'re here to help', 'wsb-pro' ),
            'item5_icon'        => 'shield',
            'item5_custom_icon' => '',
            'item5_title'       => '',
            'item5_desc'        => '',
            'item6_icon'        => 'gift',
            'item6_custom_icon' => '',
            'item6_title'       => '',
            'item6_desc'        => '',
            'desc_mode'         => 'below',
            'size'              => 'medium',
            'width'             => 'full',
            'margin_top'        => 12,
            'margin_bottom'     => 12,
        ) );

        // Promises made in the store's name: not shown until someone at the
        // store has said they are true.
        if ( ! $s['texts_ok'] ) return;

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'layout'        => 'horizontal',
            'separator'     => 'none',
            'align'         => 'center',
            'style'         => 'card',
            'icon_style'    => 'plain',
            'bg_color'      => '#FFFFFF',
            'border_color'  => '#E5E7EB',
            'icon_color'    => WSB_UI::accent(),
            'title_color'   => '#111827',
            'desc_color'    => '#5B6270',
            'border_radius' => WSB_UI::radius(),
            'padding'       => '20px',
            'icon_size'     => 24,
        ) );

        // Build items.
        $items = array();
        $count = min( 6, absint( $s['items_count'] ) );
        for ( $i = 1; $i <= $count; $i++ ) {
            $title = $s[ "item{$i}_title" ] ?? '';
            if ( empty( $title ) ) continue;
            $desc = (string) ( $s[ "item{$i}_desc" ] ?? '' );

            // {free_shipping_min}: the store's real free-shipping minimum. An
            // item built around it is not shown when the store offers no free
            // shipping at all — it would be a false promise.
            if ( false !== strpos( $desc, '{free_shipping_min}' ) ) {
                $min = self::free_shipping_min();
                if ( null === $min ) continue;
                $desc = $min > 0
                    ? str_replace( '{free_shipping_min}', html_entity_decode( wp_strip_all_tags( wc_price( $min ) ), ENT_QUOTES, 'UTF-8' ), $desc )
                    : __( 'On all orders', 'wsb-pro' );
            }
            // Never claim an encrypted checkout on a site served over http.
            if ( ! is_ssl() && preg_match( '/\b(ssl|encrypt|cifrad)/i', $desc ) ) {
                $desc = '';
            }

            $items[] = array(
                'icon'        => $s[ "item{$i}_icon" ] ?? 'verified',
                'custom_icon' => $s[ "item{$i}_custom_icon" ] ?? '',
                'title'       => $title,
                'desc'        => $desc,
                'link'        => esc_url( (string) ( $s[ "item{$i}_link" ] ?? '' ) ),
            );
        }

        if ( empty( $items ) ) return;

        $n       = count( $items );
        $sep     = in_array( $d['separator'], self::SEPARATORS, true ) ? $d['separator'] : 'none';
        $classes = array(
            'wsb-guarantee',
            'wsb-guarantee--' . sanitize_html_class( $d['layout'] ),
            'wsb-guarantee--style-' . sanitize_html_class( $d['style'] ),
            'wsb-guarantee--sep-' . $sep,
            'wsb-guarantee--size-' . sanitize_html_class( $s['size'] ),
            'wsb-guarantee--' . ( 'left' === $d['align'] ? 'left' : 'center' ),
            'wsb-guarantee--' . ( $n % 2 ? 'odd' : 'even' ), // odd counts become a list when narrow: no orphan
        );
        if ( 'circle' === $d['icon_style'] ) $classes[] = 'wsb-guarantee--circle';
        if ( 'full' !== $s['width'] ) $classes[] = 'wsb-guarantee--fit';

        $css = WSB_UI::vars( 'wsb-gb', array(
            'bg'     => $d['bg_color'],
            'border' => $d['border_color'],
            'icon'   => $d['icon_color'],
            'title'  => $d['title_color'],
            'desc'   => $d['desc_color'],
        ) ) . sprintf(
            '--wsb-gb-n:%d;--wsb-gb-radius:%dpx;--wsb-gb-padding:%dpx;--wsb-gb-size:%dpx;margin-top:%dpx;margin-bottom:%dpx;',
            $n, absint( $d['border_radius'] ), absint( $d['padding'] ), max( 12, absint( $d['icon_size'] ) ),
            absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
        );

        $desc_mode = $s['desc_mode']; // 'tooltip', 'below', 'hidden'
        $wide      = doing_action( 'woocommerce_after_single_product_summary' ) ? WSB_UI::wide() : '';

        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) . $wide ); ?>"
             data-wsb-module="guarantee_box"
             style="<?php echo esc_attr( $css ); ?>">
            <div class="wsb-guarantee__box">
            <?php if ( '' !== trim( (string) $s['title'] ) ) : ?>
                <p class="wsb-guarantee__heading"><?php echo esc_html( $s['title'] ); ?></p>
            <?php endif; ?>
            <div class="wsb-guarantee__items">
            <?php foreach ( $items as $idx => $item ) :
                $desc    = $item['desc'];
                $tooltip = ( 'tooltip' === $desc_mode && '' !== $desc ) ? $desc : '';
                $tip_id  = $tooltip ? 'wsb-gb-tip-' . ( $product ? $product->get_id() : 0 ) . '-' . $idx : '';
            ?>
                <div class="wsb-guarantee__item<?php echo $tooltip ? ' wsb-guarantee__item--has-tip' : ''; ?>"
                     <?php if ( $tooltip && ! $item['link'] ) : ?>tabindex="0" aria-describedby="<?php echo esc_attr( $tip_id ); ?>"<?php endif; ?>>
                    <?php if ( $tooltip ) : ?>
                    <span class="wsb-guarantee__tip" id="<?php echo esc_attr( $tip_id ); ?>" role="tooltip"><?php echo esc_html( $tooltip ); ?></span>
                    <?php endif; ?>
                    <span class="wsb-guarantee__icon"><?php echo self::icon_html( (string) $item['icon'], trim( (string) $item['custom_icon'] ) ); // phpcs:ignore -- escaped in icon_html(). ?></span>
                    <span class="wsb-guarantee__text">
                        <?php if ( $item['link'] ) : ?>
                        <a class="wsb-guarantee__title wsb-guarantee__link" href="<?php echo esc_url( $item['link'] ); ?>"<?php echo $tooltip ? ' aria-describedby="' . esc_attr( $tip_id ) . '"' : ''; ?>><?php echo esc_html( $item['title'] ); ?></a>
                        <?php else : ?>
                        <span class="wsb-guarantee__title"><?php echo esc_html( $item['title'] ); ?></span>
                        <?php endif; ?>
                        <?php if ( 'below' === $desc_mode && '' !== $desc ) : ?>
                        <span class="wsb-guarantee__desc"><?php echo esc_html( $desc ); ?></span>
                        <?php elseif ( $tooltip ) : ?>
                        <span class="wsb-guarantee__desc wsb-guarantee__desc--touch" aria-hidden="true"><?php echo esc_html( $desc ); ?></span>
                        <?php endif; ?>
                    </span>
                </div>
            <?php endforeach; ?>
            </div>
            </div>
        </div>
        <?php
    }

    /** The merchant's own icon (image URL or inline SVG) or one of the set. */
    private static function icon_html( string $name, string $custom ): string {
        if ( 0 === strpos( $custom, 'http' ) || 0 === strpos( $custom, '/' ) ) {
            return '<img src="' . esc_url( $custom ) . '" alt="" loading="lazy" />';
        }
        if ( false !== strpos( $custom, '<svg' ) ) {
            return wp_kses( $custom, self::allowed_svg_tags() );
        }
        return WSB_UI::icon( $name ) ?: WSB_UI::icon( 'verified' );
    }

    public function get_ajax_data( $product ): array { return array(); }

    /**
     * Free-shipping minimum for the shopper: float > 0 = minimum amount,
     * 0.0 = free without minimum, null = no free shipping to offer.
     * Uses the shopper's shipping zone when their address is known (as the
     * Free Shipping Bar does); otherwise the lowest across zones.
     * Per-zone minimums are cached a day and cleared with the Free Shipping
     * Bar's threshold cache when shipping settings change.
     */
    /**
     * The shopper's shipping zone ID when their address is known, else null.
     * Resolved once per request and shared (Free Shipping Bar, Guarantee
     * Box, USP and Offer bars all need it; each lookup is a zone query).
     */
    public static function shopper_zone_id(): ?int {
        static $memo = array();
        $customer = function_exists( 'WC' ) ? WC()->customer : null;
        if ( ! $customer || ! $customer->get_shipping_country() || ! class_exists( 'WC_Shipping_Zones' ) ) return null;
        $dest = array(
            'country'  => $customer->get_shipping_country(),
            'state'    => $customer->get_shipping_state(),
            'postcode' => $customer->get_shipping_postcode(),
            'city'     => $customer->get_shipping_city(),
        );
        $k = implode( '|', $dest );
        if ( ! array_key_exists( $k, $memo ) ) {
            // WooCommerce needs four queries to find a zone. Kept per country
            // and state (most visitors have no postcode yet) until any
            // shipping setting changes.
            $keep  = '' === (string) $dest['postcode'];
            $ver   = WC_Cache_Helper::get_transient_version( 'shipping' );
            $zones = $keep ? get_transient( 'wsb_ship_zones' ) : false;
            if ( ! is_array( $zones ) || ( $zones['v'] ?? '' ) !== $ver ) {
                $zones = array( 'v' => $ver, 'z' => array() );
            }
            $place = $dest['country'] . '|' . $dest['state'];
            if ( $keep && isset( $zones['z'][ $place ] ) ) {
                $memo[ $k ] = (int) $zones['z'][ $place ];
            } else {
                $zone       = WC_Shipping_Zones::get_zone_matching_package( array( 'destination' => $dest ) );
                $memo[ $k ] = $zone ? (int) $zone->get_id() : null;
                if ( $keep && $zone && count( $zones['z'] ) < 200 ) {
                    $zones['z'][ $place ] = $memo[ $k ];
                    set_transient( 'wsb_ship_zones', $zones, DAY_IN_SECONDS );
                }
            }
        }
        $zid = $memo[ $k ];
        return $zid;
    }

    public static function free_shipping_min(): ?float {
        /** Free-shipping minimum for the shopper (the admin preview supplies a sample). */
        return apply_filters( 'wsb/free_shipping_min', self::detect_free_shipping_min() );
    }

    private static function detect_free_shipping_min(): ?float {
        $map = get_transient( 'wsb_gb_free_shipping' );
        if ( ! is_array( $map ) || ! isset( $map['zones'] ) ) {
            $map = array( 'zones' => array() );
            if ( class_exists( 'WC_Shipping_Zones' ) ) {
                $zones   = WC_Shipping_Zones::get_zones();
                $zones[] = array( 'id' => 0, 'shipping_methods' => WC_Shipping_Zones::get_zone( 0 )->get_shipping_methods() );
                foreach ( $zones as $z ) {
                    $zid = (int) ( $z['id'] ?? $z['zone_id'] ?? 0 );
                    foreach ( ( $z['shipping_methods'] ?? array() ) as $m ) {
                        if ( 'free_shipping' !== $m->id || 'yes' !== $m->enabled ) continue;
                        $req = (string) $m->get_option( 'requires', '' );
                        if ( 'coupon' === $req ) continue; // only with a coupon: not a general offer
                        $amount = in_array( $req, array( 'min_amount', 'either', 'both' ), true ) ? (float) $m->get_option( 'min_amount', 0 ) : 0.0;
                        $map['zones'][ $zid ] = isset( $map['zones'][ $zid ] ) ? min( $map['zones'][ $zid ], $amount ) : $amount;
                    }
                }
            }
            set_transient( 'wsb_gb_free_shipping', $map, DAY_IN_SECONDS );
        }
        if ( empty( $map['zones'] ) ) return null;

        $zid = self::shopper_zone_id();
        if ( null !== $zid ) {
            return isset( $map['zones'][ $zid ] ) ? (float) $map['zones'][ $zid ] : null;
        }
        return (float) min( $map['zones'] );
    }

    public function is_critical(): bool { return false; }

    private static function allowed_svg_tags(): array {
        $attrs = array(
            'class' => true, 'id' => true, 'style' => true,
            'width' => true, 'height' => true, 'viewBox' => true, 'viewbox' => true,
            'fill' => true, 'stroke' => true, 'stroke-width' => true,
            'stroke-linecap' => true, 'stroke-linejoin' => true,
            'opacity' => true, 'transform' => true,
            'cx' => true, 'cy' => true, 'r' => true, 'rx' => true, 'ry' => true,
            'x' => true, 'y' => true, 'x1' => true, 'y1' => true, 'x2' => true, 'y2' => true,
            'd' => true, 'points' => true, 'xmlns' => true, 'version' => true,
            'preserveAspectRatio' => true, 'clip-rule' => true, 'fill-rule' => true,
            'fill-opacity' => true, 'stroke-opacity' => true,
        );
        return array(
            'svg' => $attrs, 'path' => $attrs, 'circle' => $attrs,
            'ellipse' => $attrs, 'rect' => $attrs, 'line' => $attrs,
            'polyline' => $attrs, 'polygon' => $attrs, 'g' => $attrs,
        );
    }
}
