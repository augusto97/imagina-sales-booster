<?php
/**
 * Policy Express Module
 *
 * Compact icon strip summarizing key store policies with optional tooltips.
 * Example: Free shipping | 30-day returns | 1-year warranty | 24/7 support
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Policy_Express {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'policy_express';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'items'     => array(
            array(
                'icon'    => 'truck',
                'text'    => 'Free Shipping',
                'tooltip' => 'Free standard shipping on all orders',
                'link'    => '',
            ),
            array(
                'icon'    => 'refresh',
                'text'    => '30-Day Returns',
                'tooltip' => 'Hassle-free returns within 30 days of purchase',
                'link'    => '',
            ),
            array(
                'icon'    => 'shield',
                'text'    => '1-Year Warranty',
                'tooltip' => 'Full manufacturer warranty for 12 months',
                'link'    => '',
            ),
            array(
                'icon'    => 'headset',
                'text'    => '24/7 Support',
                'tooltip' => 'Contact our support team anytime',
                'link'    => '',
            ),
        ),
        'layout'    => 'horizontal',
        'separator' => 'pipe',
        'icon_size' => '18px',
        'colors'    => array(
            'text'       => '#374151',
            'icon'       => '#6366F1',
            'background' => '#F9FAFB',
            'border'     => '#E5E7EB',
            'tooltip_bg' => '#1F2937',
            'tooltip_text' => '#FFFFFF',
        ),
    );

    /**
     * SVG icons library for policy items.
     *
     * @var array
     */
    private $icons = array(
        'truck'   => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="1" y="3" width="15" height="13"/><polygon points="16 8 20 8 23 11 23 16 16 16 16 8"/><circle cx="5.5" cy="18.5" r="2.5"/><circle cx="18.5" cy="18.5" r="2.5"/></svg>',
        'refresh' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>',
        'shield'  => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>',
        'headset' => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M3 18v-6a9 9 0 0 1 18 0v6"/><path d="M21 19a2 2 0 0 1-2 2h-1a2 2 0 0 1-2-2v-3a2 2 0 0 1 2-2h3zM3 19a2 2 0 0 0 2 2h1a2 2 0 0 0 2-2v-3a2 2 0 0 0-2-2H3z"/></svg>',
        'lock'    => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/></svg>',
        'star'    => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/></svg>',
        'check'   => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>',
        'gift'    => '<svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 12 20 22 4 22 4 12"/><rect x="2" y="7" width="20" height="5"/><line x1="12" y1="22" x2="12" y2="7"/><path d="M12 7H7.5a2.5 2.5 0 0 1 0-5C11 2 12 7 12 7z"/><path d="M12 7h4.5a2.5 2.5 0 0 0 0-5C13 2 12 7 12 7z"/></svg>',
    );

    /**
     * Render the policy express strip on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $items = isset( $config['items'] ) && is_array( $config['items'] ) ? $config['items'] : $this->defaults['items'];

        if ( empty( $items ) ) {
            return;
        }

        $layout    = in_array( $config['layout'], array( 'horizontal', 'vertical' ), true ) ? $config['layout'] : 'horizontal';
        $separator = in_array( $config['separator'], array( 'pipe', 'dot', 'slash', 'none' ), true ) ? $config['separator'] : 'pipe';

        $inline_style = sprintf(
            '--wsb-pe-text:%s;--wsb-pe-icon:%s;--wsb-pe-bg:%s;--wsb-pe-border:%s;--wsb-pe-tt-bg:%s;--wsb-pe-tt-text:%s;--wsb-pe-icon-size:%s;',
            esc_attr( $colors['text'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['tooltip_bg'] ),
            esc_attr( $colors['tooltip_text'] ),
            esc_attr( $config['icon_size'] )
        );

        $layout_class    = 'wsb-policy-express--' . $layout;
        $separator_class = 'wsb-policy-express--sep-' . $separator;

        ?>
        <div class="wsb-policy-express <?php echo esc_attr( $layout_class ); ?> <?php echo esc_attr( $separator_class ); ?>"
             data-wsb-module="policy_express"
             data-wsb-policy-express
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="list"
             aria-label="<?php esc_attr_e( 'Store policies', 'wsb-pro' ); ?>">

            <?php foreach ( $items as $index => $item ) : ?>
                <?php
                $text    = isset( $item['text'] ) ? $item['text'] : '';
                $tooltip = isset( $item['tooltip'] ) ? $item['tooltip'] : '';
                $link    = isset( $item['link'] ) ? $item['link'] : '';
                $icon_id = isset( $item['icon'] ) ? $item['icon'] : 'check';

                if ( empty( $text ) ) {
                    continue;
                }

                $has_tooltip = ! empty( $tooltip );
                $has_link    = ! empty( $link );
                $item_id     = 'wsb-pe-' . $product->get_id() . '-' . $index;
                ?>

                <?php if ( $index > 0 ) : ?>
                    <span class="wsb-policy-express__separator" aria-hidden="true"></span>
                <?php endif; ?>

                <div class="wsb-policy-express__item<?php echo $has_tooltip ? ' wsb-policy-express__item--has-tooltip' : ''; ?>"
                     role="listitem"
                     <?php if ( $has_tooltip ) : ?>
                         data-wsb-pe-tooltip
                         aria-describedby="<?php echo esc_attr( $item_id ); ?>"
                     <?php endif; ?>>

                    <span class="wsb-policy-express__icon" aria-hidden="true">
                        <?php $this->render_icon( $icon_id ); ?>
                    </span>

                    <?php if ( $has_link ) : ?>
                        <a class="wsb-policy-express__text wsb-policy-express__link"
                           href="<?php echo esc_url( $link ); ?>"
                           tabindex="0">
                            <?php echo esc_html( $text ); ?>
                        </a>
                    <?php else : ?>
                        <span class="wsb-policy-express__text"
                              <?php if ( $has_tooltip ) : ?>tabindex="0"<?php endif; ?>>
                            <?php echo esc_html( $text ); ?>
                        </span>
                    <?php endif; ?>

                    <?php if ( $has_tooltip ) : ?>
                        <span class="wsb-policy-express__tooltip"
                              id="<?php echo esc_attr( $item_id ); ?>"
                              role="tooltip"
                              aria-hidden="true">
                            <?php echo esc_html( $tooltip ); ?>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endforeach; ?>
        </div>
        <?php
    }

    /**
     * Get dynamic AJAX data for this module.
     *
     * @param WC_Product $product The current product.
     * @return array
     */
    public function get_ajax_data( $product ) {
        // Policy Express is static content — no dynamic data needed.
        return array(
            'visible' => true,
        );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }

    /**
     * Render an SVG icon by identifier.
     *
     * @param string $icon_id Icon identifier.
     */
    private function render_icon( $icon_id ) {
        if ( isset( $this->icons[ $icon_id ] ) ) {
            echo $this->icons[ $icon_id ];
        } else {
            // Fallback to check icon.
            echo isset( $this->icons['check'] ) ? $this->icons['check'] : '';
        }
    }
}
