<?php
/**
 * Return Policy Module
 *
 * Prominent visual block communicating the store's return policy.
 * Supports multi-level configuration: product override -> category -> global.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Return_Policy {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'return_policy';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'main_text'   => '',
        'detail_text' => '',
        'icon'        => 'refresh',  // refresh | shield | box
        'days'        => 30,
        'link'        => '',
        'link_text'   => '',
        'colors'      => array(
            'background' => '#f0fdf4',
            'text'       => '#1e293b',
            'accent'     => '#10b981',
            'icon'       => '#10b981',
            'border'     => '#d1fae5',
        ),
    );

    /**
     * Icon SVG markup indexed by name.
     *
     * @var array
     */
    private static $icons = array(
        'refresh' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><polyline points="23 4 23 10 17 10"/><polyline points="1 20 1 14 7 14"/><path d="M3.51 9a9 9 0 0 1 14.85-3.36L23 10M1 14l4.64 4.36A9 9 0 0 0 20.49 15"/></svg>',
        'shield'  => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>',
        'box'     => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/><polyline points="3.27 6.96 12 12.01 20.73 6.96"/><line x1="12" y1="22.08" x2="12" y2="12"/></svg>',
    );

    /**
     * Render the return policy block on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = $this->resolve_config( $product, $config );

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $days      = absint( $config['days'] );
        $main_text = $this->resolve_main_text( $config, $days );

        if ( empty( $main_text ) ) {
            return;
        }

        $detail_text = ! empty( $config['detail_text'] ) ? $config['detail_text'] : '';
        $has_detail  = ! empty( $detail_text );

        $icon_name = ! empty( $config['icon'] ) && isset( self::$icons[ $config['icon'] ] )
            ? $config['icon']
            : 'refresh';

        $link      = ! empty( $config['link'] ) ? esc_url( $config['link'] ) : '';
        $link_text = ! empty( $config['link_text'] )
            ? $config['link_text']
            : __( 'Full policy', 'wsb-pro' );

        $inline_style = sprintf(
            '--wsb-rp-bg:%s;--wsb-rp-text:%s;--wsb-rp-accent:%s;--wsb-rp-icon:%s;--wsb-rp-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['accent'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['border'] )
        );

        ?>
        <div class="wsb-return-policy"
             data-wsb-module="return_policy"
             data-wsb-return-policy
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="region"
             aria-label="<?php esc_attr_e( 'Return policy', 'wsb-pro' ); ?>">

            <div class="wsb-return-policy__header">
                <span class="wsb-return-policy__icon" aria-hidden="true">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG.
                    echo self::$icons[ $icon_name ];
                    ?>
                </span>

                <span class="wsb-return-policy__text">
                    <?php echo esc_html( $main_text ); ?>
                </span>

                <?php if ( $has_detail ) : ?>
                    <button type="button"
                            class="wsb-return-policy__toggle"
                            data-wsb-rp-toggle
                            aria-expanded="false"
                            aria-controls="wsb-rp-detail-<?php echo esc_attr( $product->get_id() ); ?>">
                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <polyline points="6 9 12 15 18 9"/>
                        </svg>
                    </button>
                <?php endif; ?>
            </div>

            <?php if ( $has_detail ) : ?>
                <div class="wsb-return-policy__detail"
                     id="wsb-rp-detail-<?php echo esc_attr( $product->get_id() ); ?>"
                     data-wsb-rp-detail
                     aria-hidden="true">
                    <p class="wsb-return-policy__detail-text">
                        <?php echo wp_kses_post( $detail_text ); ?>
                    </p>

                    <?php if ( $link ) : ?>
                        <a href="<?php echo esc_url( $link ); ?>"
                           class="wsb-return-policy__link"
                           target="_blank"
                           rel="noopener noreferrer">
                            <?php echo esc_html( $link_text ); ?>
                            <svg xmlns="http://www.w3.org/2000/svg" width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <path d="M18 13v6a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8a2 2 0 0 1 2-2h6"/>
                                <polyline points="15 3 21 3 21 9"/>
                                <line x1="10" y1="14" x2="21" y2="3"/>
                            </svg>
                        </a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>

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
        $config = $this->resolve_config(
            $product,
            get_option( 'wsb_module_return_policy', array() )
        );

        return array(
            'days'      => absint( $config['days'] ),
            'main_text' => $this->resolve_main_text( $config, absint( $config['days'] ) ),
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
     * Resolve the configuration using multi-level inheritance.
     *
     * Priority: product override -> category config -> global config.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Base (global) configuration.
     * @return array Merged configuration.
     */
    private function resolve_config( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        // Level 3: Category-level override.
        $category_ids = $product->get_category_ids();
        if ( ! empty( $category_ids ) ) {
            foreach ( $category_ids as $cat_id ) {
                $cat_override = get_term_meta( $cat_id, '_wsb_return_policy', true );
                if ( ! empty( $cat_override ) && is_array( $cat_override ) ) {
                    $config = wp_parse_args( $cat_override, $config );
                    break; // Use the first matching category override.
                }
            }
        }

        // Level 1: Product-specific override (highest priority).
        $product_overrides = get_post_meta( $product->get_id(), '_wsb_overrides', true );
        if ( ! empty( $product_overrides ) && is_array( $product_overrides ) ) {
            if ( isset( $product_overrides['return_policy'] ) && is_array( $product_overrides['return_policy'] ) ) {
                $config = wp_parse_args( $product_overrides['return_policy'], $config );
            }
        }

        return $config;
    }

    /**
     * Resolve the main display text.
     *
     * Uses configured main_text if set, otherwise builds a default message.
     *
     * @param array $config The resolved configuration.
     * @param int   $days   Number of return days.
     * @return string
     */
    private function resolve_main_text( $config, $days ) {
        if ( ! empty( $config['main_text'] ) ) {
            return str_replace( '{days}', $days, $config['main_text'] );
        }

        /* translators: %d: number of days for returns */
        return sprintf(
            __( 'Free returns within %d days — no questions asked', 'wsb-pro' ),
            $days
        );
    }
}
