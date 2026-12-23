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

    private static $icons = array(
        'local_shipping' => '🚚', 'replay' => '🔄', 'lock' => '🔒',
        'headset_mic' => '🎧', 'verified' => '✅', 'star' => '⭐',
        'thumb_up' => '👍', 'shield' => '🛡️', 'gift' => '🎁',
        'clock' => '⏰', 'heart' => '❤️', 'award' => '🏆',
    );

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'items_count'       => 4,
            'item1_icon'        => 'local_shipping',
            'item1_custom_icon' => '',
            'item1_title'       => __( 'Free Shipping', 'wsb-pro' ),
            'item1_desc'        => __( 'On orders over {free_shipping_min}', 'wsb-pro' ),
            'item2_icon'        => 'replay',
            'item2_custom_icon' => '',
            'item2_title'       => __( 'Easy Returns', 'wsb-pro' ),
            'item2_desc'        => __( 'Hassle-free returns', 'wsb-pro' ),
            'item3_icon'        => 'lock',
            'item3_custom_icon' => '',
            'item3_title'       => __( 'Secure Payment', 'wsb-pro' ),
            'item3_desc'        => __( 'Encrypted checkout', 'wsb-pro' ),
            'item4_icon'        => 'headset_mic',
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
            'desc_mode'         => 'tooltip',
            'size'              => 'medium',
            'width'             => 'auto',
            'margin_top'        => 12,
            'margin_bottom'     => 12,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'layout'        => 'horizontal',
            'separator'     => 'none',
            'style'         => 'card',
            'bg_color'      => '#F8FAF9',
            'border_color'  => '#E2E8F0',
            'icon_color'    => '#10B981',
            'title_color'   => '#1E293B',
            'desc_color'    => '#64748B',
            'border_radius' => '8',
            'padding'       => '14px',
            'icon_size'     => '24',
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

        $layout_class = 'wsb-guarantee--' . sanitize_html_class( $d['layout'] );
        $style_class  = 'wsb-guarantee--style-' . sanitize_html_class( $d['style'] );
        $sep_class    = 'wsb-guarantee--sep-' . sanitize_html_class( $d['separator'] );
        $size_class   = 'wsb-guarantee--size-' . sanitize_html_class( $s['size'] );
        $width_css    = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf(
            '--wsb-gb-bg:%s;--wsb-gb-border:%s;--wsb-gb-icon:%s;--wsb-gb-title:%s;--wsb-gb-desc:%s;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['bg_color'] ), esc_attr( $d['border_color'] ),
            esc_attr( $d['icon_color'] ), esc_attr( $d['title_color'] ),
            esc_attr( $d['desc_color'] ), absint( $d['border_radius'] ),
            esc_attr( $d['padding'] ), absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ), $width_css
        );

        $desc_mode = $s['desc_mode']; // 'tooltip', 'below', 'hidden'
        $isize     = absint( $d['icon_size'] );

        ?>
        <div class="wsb-guarantee <?php echo esc_attr( trim( "$layout_class $style_class $sep_class $size_class" ) ); ?>"
             data-wsb-module="guarantee_box"
             style="<?php echo esc_attr( $css ); ?>">

            <?php foreach ( $items as $idx => $item ) :
                $custom = $item['custom_icon'] ?? '';
                $emoji  = self::$icons[ $item['icon'] ] ?? '✅';
                $desc   = $item['desc'] ?? '';
                $tooltip = ( 'tooltip' === $desc_mode && ! empty( $desc ) ) ? $desc : '';
                $tip_id  = $tooltip ? 'wsb-gb-tip-' . ( $product ? $product->get_id() : 0 ) . '-' . $idx : '';
            ?>
                <?php if ( $idx > 0 ) : ?><span class="wsb-guarantee__sep"></span><?php endif; ?>

                <div class="wsb-guarantee__item<?php echo $tooltip ? ' wsb-guarantee__item--has-tip' : ''; ?>"
                     <?php if ( $tooltip && ! $item['link'] ) : ?>tabindex="0" aria-describedby="<?php echo esc_attr( $tip_id ); ?>"<?php endif; ?>>
                    <?php if ( $tooltip ) : ?>
                    <span class="wsb-guarantee__tip" id="<?php echo esc_attr( $tip_id ); ?>" role="tooltip"><?php echo esc_html( $tooltip ); ?></span>
                    <?php endif; ?>
                    <?php if ( ! empty( $custom ) && strpos( $custom, 'http' ) === 0 ) : ?>
                        <span class="wsb-guarantee__icon"><img src="<?php echo esc_url( $custom ); ?>" alt="" style="width:<?php echo $isize; ?>px;height:<?php echo $isize; ?>px;object-fit:contain;" loading="lazy" /></span>
                    <?php elseif ( ! empty( $custom ) && strpos( trim( $custom ), '<svg' ) !== false ) : ?>
                        <span class="wsb-guarantee__icon wsb-guarantee__icon--svg" style="width:<?php echo $isize; ?>px;height:<?php echo $isize; ?>px"><?php echo wp_kses( $custom, self::allowed_svg_tags() ); ?></span>
                    <?php else : ?>
                        <span class="wsb-guarantee__icon" style="font-size:<?php echo $isize; ?>px"><?php echo $emoji; ?></span>
                    <?php endif; ?>

                    <div class="wsb-guarantee__text">
                        <?php if ( $item['link'] ) : ?>
                        <a class="wsb-guarantee__title wsb-guarantee__link" href="<?php echo esc_url( $item['link'] ); ?>"<?php echo $tooltip ? ' aria-describedby="' . esc_attr( $tip_id ) . '"' : ''; ?>><?php echo esc_html( $item['title'] ); ?></a>
                        <?php else : ?>
                        <span class="wsb-guarantee__title"><?php echo esc_html( $item['title'] ); ?></span>
                        <?php endif; ?>
                        <?php if ( 'below' === $desc_mode && ! empty( $desc ) ) : ?>
                        <span class="wsb-guarantee__desc"><?php echo esc_html( $desc ); ?></span>
                        <?php elseif ( $tooltip ) : ?>
                        <span class="wsb-guarantee__desc wsb-guarantee__desc--touch" aria-hidden="true"><?php echo esc_html( $desc ); ?></span>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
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
