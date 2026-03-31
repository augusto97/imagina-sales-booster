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
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'main_text'   => __( 'Free returns within {days} days — no questions asked', 'wsb-pro' ),
            'detail_text' => '',
            'days'        => 30,
            'show_icon'   => true,
            'icon'        => 'refresh',
            'link_url'    => '',
            'link_text'   => __( 'Full policy', 'wsb-pro' ),
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'        => 'card',
            'bg_color'     => '#F0FDF4',
            'text_color'   => '#1E293B',
            'icon_color'   => '#10B981',
            'border_color' => '#D1FAE5',
        ) );

        // Resolve per-product/category overrides.
        $s = $this->resolve_overrides( $product, $s );

        $days = absint( $s['days'] );
        $text = str_replace( '{days}', $days, $s['main_text'] );
        if ( empty( $text ) ) return;

        $detail     = $s['detail_text'];
        $has_detail = ! empty( $detail );
        $style      = sanitize_html_class( $d['style'] );

        $icons = array(
            'refresh' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>',
            'shield'  => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>',
            'box'     => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
        );
        $icon_svg = $icons[ $s['icon'] ] ?? $icons['refresh'];

        $css = sprintf(
            '--wsb-rp-bg:%s;--wsb-rp-text:%s;--wsb-rp-icon:%s;--wsb-rp-border:%s;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['text_color'] ),
            esc_attr( $d['icon_color'] ), esc_attr( $d['border_color'] )
        );

        ?>
        <div class="wsb-rp wsb-rp--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="return_policy"
             style="<?php echo $css; ?>">

            <div class="wsb-rp__header">
                <?php if ( $s['show_icon'] ) : ?>
                    <span class="wsb-rp__icon"><?php echo $icon_svg; // phpcs:ignore ?></span>
                <?php endif; ?>

                <span class="wsb-rp__text"><?php echo esc_html( $text ); ?></span>

                <?php if ( $has_detail ) : ?>
                    <button type="button" class="wsb-rp__toggle" data-wsb-rp-toggle aria-expanded="false">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="6 9 12 15 18 9"/></svg>
                    </button>
                <?php endif; ?>
            </div>

            <?php if ( $has_detail ) : ?>
                <div class="wsb-rp__detail" data-wsb-rp-detail>
                    <p class="wsb-rp__detail-text"><?php echo wp_kses_post( $detail ); ?></p>
                    <?php if ( ! empty( $s['link_url'] ) ) : ?>
                        <a href="<?php echo esc_url( $s['link_url'] ); ?>" class="wsb-rp__link" target="_blank" rel="noopener">
                            <?php echo esc_html( $s['link_text'] ); ?> →
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) { return array(); }
    public function is_critical() { return false; }

    private function resolve_overrides( $product, $s ) {
        // Category override.
        foreach ( $product->get_category_ids() as $cat_id ) {
            $cat = get_term_meta( $cat_id, '_wsb_return_policy', true );
            if ( is_array( $cat ) && ! empty( $cat ) ) {
                $s = wp_parse_args( $cat, $s );
                break;
            }
        }
        // Product override (highest priority).
        $overrides = get_post_meta( $product->get_id(), '_wsb_overrides', true );
        if ( is_array( $overrides ) && isset( $overrides['return_policy'] ) ) {
            $s = wp_parse_args( $overrides['return_policy'], $s );
        }
        return $s;
    }
}
