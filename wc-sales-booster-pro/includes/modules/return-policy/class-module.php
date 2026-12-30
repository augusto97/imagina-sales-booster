<?php
/**
 * Return Policy Module
 *
 * Visual block communicating store return policy.
 * Multi-level: product override → category → global.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Return_Policy {

    const MODULE_ID = 'return_policy';

    public function render( $product, array $config ): void {
        if ( ! $product instanceof WC_Product || $product->is_type( 'external' ) ) {
            return; // Sold and returned on another site.
        }

        $s = $this->resolve( $product, $config['settings'] ?? array() );
        if ( null === $s['days'] ) {
            return; // The store has not said how many days it gives.
        }

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'        => 'card',
            'bg_color'     => '#FFFFFF',
            'text_color'   => '#111827',
            'icon_color'   => WSB_UI::accent(),
            'border_color' => '#E5E7EB',
            'border_radius' => WSB_UI::radius(),
        ) );

        $days       = $s['days'];
        $final_sale = 0 === $days;
        $fill       = static function ( $t ) use ( $days ) {
            return str_replace( '{days}', number_format_i18n( $days ), (string) $t );
        };

        $text = $fill( $final_sale ? $s['final_sale_text'] : $s['main_text'] );
        if ( '' === trim( $text ) ) return;

        $short  = $final_sale ? '' : trim( $fill( $s['short_text'] ) );
        $detail = $final_sale ? '' : trim( $fill( $s['detail_text'] ) );
        $link   = esc_url( (string) $s['link_url'] );
        $style  = sanitize_html_class( $d['style'] ) ?: 'card';

        $icon = WSB_UI::icon( $final_sale ? 'info' : (string) $s['icon'], '', 20 ) ?: WSB_UI::icon( 'return', '', 20 );

        $css = WSB_UI::vars( 'wsb-rp', array(
            'bg'      => $d['bg_color'],
            'text'    => $d['text_color'],
            'icon'    => $d['icon_color'],
            'border'  => $d['border_color'],
            'on-icon' => sanitize_hex_color( $d['icon_color'] ) ? WSB_UI::on( $d['icon_color'] ) : '',
        ) ) . sprintf( '--wsb-rp-radius:%dpx;margin-top:%dpx;margin-bottom:%dpx;', absint( $d['border_radius'] ), absint( $s['margin_top'] ), absint( $s['margin_bottom'] ) );

        $classes = 'wsb-rp wsb-rp--' . $style . ( $final_sale ? ' wsb-rp--final' : '' );
        $tag     = '' !== $detail ? 'details' : 'div';
        $link_html = $link
            ? '<a href="' . $link . '" class="wsb-rp__link" target="_blank" rel="noopener">' . esc_html( $s['link_text'] ) . '<span class="screen-reader-text"> ' . esc_html__( '(opens in a new tab)', 'wsb-pro' ) . '</span></a>'
            : '';

        // Expandable detail: a native <details>, so it opens without JS and
        // is keyboard / screen-reader friendly.
        ?>
        <<?php echo $tag; ?> class="<?php echo esc_attr( $classes ); ?>"
             data-wsb-module="return_policy"
             style="<?php echo esc_attr( $css ); ?>">
            <?php if ( 'details' === $tag ) : ?><summary class="wsb-rp__header"><?php else : ?><div class="wsb-rp__header"><?php endif; ?>
                <?php if ( $s['show_icon'] || $final_sale ) : ?>
                    <span class="wsb-rp__icon"><?php echo $icon; // phpcs:ignore -- static markup. ?></span>
                <?php endif; ?>
                <span class="wsb-rp__text">
                    <span class="wsb-rp__title"><?php echo esc_html( $text ); ?></span>
                    <?php if ( '' !== $short ) : ?><span class="wsb-rp__short"><?php echo esc_html( $short ); ?></span><?php endif; ?>
                </span>
                <?php if ( 'details' === $tag ) : ?>
                    <?php echo WSB_UI::icon( 'chevron', 'wsb-rp__chevron', 18 ); // phpcs:ignore -- static markup. ?>
                <?php elseif ( $link_html ) : ?>
                    <?php echo $link_html; // phpcs:ignore -- escaped above. ?>
                <?php endif; ?>
            <?php if ( 'details' === $tag ) : ?></summary><?php else : ?></div><?php endif; ?>

            <?php if ( 'details' === $tag ) : ?>
                <div class="wsb-rp__detail">
                    <div class="wsb-rp__detail-text"><?php echo wp_kses_post( wpautop( $detail ) ); ?></div>
                    <?php echo $link_html; // phpcs:ignore -- escaped above. ?>
                </div>
            <?php endif; ?>
        </<?php echo $tag; ?>>
        <?php
    }

    public function has_content( $product, array $config ): bool {
        return ! $product->is_type( 'external' ) && null !== $this->resolve( $product, $config['settings'] ?? array() )['days'];
    }

    public function get_ajax_data( $product ) { return array(); }
    public function is_critical() { return false; }

    /**
     * Settings for this product, most specific first:
     * product override (_wsb_overrides["return_policy"]) → category rule
     * (the deepest matching category; a rule on a parent category also
     * covers its subcategories) → global settings.
     * "days" 0 means final sale (no returns); null, not set yet.
     */
    public function resolve( $product, array $settings ): array {
        $s = wp_parse_args( $settings, array(
            'main_text'       => __( 'Returns accepted within {days} days', 'wsb-pro' ),
            'final_sale_text' => __( 'Final sale — this item cannot be returned', 'wsb-pro' ),
            'short_text'      => '',
            'detail_text'     => '',
            'days'            => '',
            'show_icon'       => true,
            'icon'            => 'return',
            'link_url'        => '',
            'link_text'       => __( 'Full policy', 'wsb-pro' ),
            'category_rules'  => array(),
            'margin_top'      => 12,
            'margin_bottom'   => 12,
        ) );

        $rule = self::category_rule( $product, (array) $s['category_rules'] );
        if ( $rule ) {
            $s['days'] = $rule['days'];
            if ( '' !== $rule['text'] ) {
                $s[ 0 === $rule['days'] ? 'final_sale_text' : 'main_text' ] = $rule['text'];
            }
        }

        // Legacy per-category term meta (array with days/main_text...).
        if ( ! $rule ) {
            foreach ( $product->get_category_ids() as $cat_id ) {
                $cat = get_term_meta( $cat_id, '_wsb_return_policy', true );
                if ( is_array( $cat ) && ! empty( $cat ) ) {
                    $s = array_merge( $s, array_intersect_key( $cat, $s ) );
                    break;
                }
            }
        }

        // Product override: stored as JSON (see WSB_Module_Manager) or array.
        $pid       = $product->get_parent_id() ?: $product->get_id();
        $overrides = get_post_meta( $pid, '_wsb_overrides', true );
        if ( is_string( $overrides ) && '' !== $overrides ) {
            $overrides = json_decode( $overrides, true );
        }
        if ( is_array( $overrides ) && ! empty( $overrides['return_policy'] ) && is_array( $overrides['return_policy'] ) ) {
            $ov = $overrides['return_policy'];
            unset( $ov['rules'], $ov['category_rules'] );
            $s = array_merge( $s, array_intersect_key( $ov, $s ) );
        }

        $s['days'] = is_numeric( $s['days'] ) ? max( 0, (int) $s['days'] ) : null;
        return $s;
    }

    /**
     * The category rule that applies to the product: the one on its most
     * specific category (or nearest ancestor); between equally specific
     * ones, the stricter (fewer days).
     *
     * @return array{days:int,text:string}|null
     */
    private static function category_rule( $product, array $rules ): ?array {
        if ( empty( $rules ) ) return null;

        $by_cat = array();
        foreach ( $rules as $r ) {
            $cat = (int) ( $r['category'] ?? 0 );
            if ( $cat <= 0 || isset( $by_cat[ $cat ] ) || '' === (string) ( $r['days'] ?? '' ) ) continue;
            $by_cat[ $cat ] = array( 'days' => max( 0, (int) $r['days'] ), 'text' => trim( (string) ( $r['text'] ?? '' ) ) );
        }
        if ( ! $by_cat ) return null;

        $pid  = $product->get_parent_id() ?: $product->get_id();
        $best = null; $best_depth = -1;
        foreach ( wc_get_product_term_ids( $pid, 'product_cat' ) as $cat_id ) {
            // The category itself, then its parents (nearest first).
            $chain = array_merge( array( (int) $cat_id ), array_map( 'intval', get_ancestors( $cat_id, 'product_cat', 'taxonomy' ) ) );
            $depth = count( $chain );
            foreach ( $chain as $i => $c ) {
                if ( isset( $by_cat[ $c ] ) ) {
                    $d = $depth - $i;
                    // Equally specific categories: the stricter policy, so
                    // the block never promises more than the store gives.
                    if ( $d > $best_depth || ( $d === $best_depth && $by_cat[ $c ]['days'] < $best['days'] ) ) {
                        $best = $by_cat[ $c ]; $best_depth = $d;
                    }
                    break;
                }
            }
        }
        return $best;
    }
}
