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

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'        => 'card',
            'bg_color'     => '#F0FDF4',
            'text_color'   => '#1E293B',
            'icon_color'   => '#10B981',
            'border_color' => '#D1FAE5',
        ) );

        $days       = $s['days'];
        $final_sale = 0 === $days;
        $fill       = static function ( $t ) use ( $days ) {
            return str_replace( '{days}', number_format_i18n( $days ), (string) $t );
        };

        $text = $fill( $final_sale ? $s['final_sale_text'] : $s['main_text'] );
        if ( '' === trim( $text ) ) return;

        $detail = $final_sale ? '' : trim( $fill( $s['detail_text'] ) );
        $link   = esc_url( (string) $s['link_url'] );
        $style  = sanitize_html_class( $d['style'] ) ?: 'card';

        $icons = array(
            'refresh' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>',
            'shield'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>',
            'box'     => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
            'info'    => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>',
        );
        $icon_svg = $final_sale ? $icons['info'] : ( $icons[ $s['icon'] ] ?? $icons['refresh'] );

        $css = sprintf(
            '--wsb-rp-bg:%s;--wsb-rp-text:%s;--wsb-rp-icon:%s;--wsb-rp-border:%s;',
            $d['bg_color'], $d['text_color'], $d['icon_color'], $d['border_color']
        );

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
                    <span class="wsb-rp__icon"><?php echo $icon_svg; // phpcs:ignore -- static markup. ?></span>
                <?php endif; ?>
                <span class="wsb-rp__text"><?php echo esc_html( $text ); ?></span>
                <?php if ( 'details' === $tag ) : ?>
                    <svg class="wsb-rp__chevron" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true" focusable="false"><polyline points="6 9 12 15 18 9"/></svg>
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
        return ! $product->is_type( 'external' );
    }

    public function get_ajax_data( $product ) { return array(); }
    public function is_critical() { return false; }

    /**
     * Settings for this product, most specific first:
     * product override (_wsb_overrides["return_policy"]) → category rule
     * (the deepest matching category; a rule on a parent category also
     * covers its subcategories) → global settings.
     * "days" 0 means final sale (no returns).
     */
    public function resolve( $product, array $settings ): array {
        $s = wp_parse_args( $settings, array(
            'main_text'       => __( 'Returns accepted within {days} days', 'wsb-pro' ),
            'final_sale_text' => __( 'Final sale — this item cannot be returned', 'wsb-pro' ),
            'detail_text'     => '',
            'days'            => 30,
            'show_icon'       => true,
            'icon'            => 'refresh',
            'link_url'        => '',
            'link_text'       => __( 'Full policy', 'wsb-pro' ),
            'category_rules'  => array(),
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

        $s['days'] = max( 0, (int) $s['days'] );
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
