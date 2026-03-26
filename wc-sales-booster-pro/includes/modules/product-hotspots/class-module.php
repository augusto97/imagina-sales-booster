<?php
/**
 * Product Hotspots Module
 *
 * Clickable points on product image revealing info on hover/tap.
 * Each hotspot has position (X,Y %), title, description, icon, and optional link.
 * Renders pulse dots positioned absolutely on the product image.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Product_Hotspots {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'product_hotspots';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'dot_size'       => 24,
        'pulse_enabled'  => true,
        'tooltip_width'  => 220,
        'trigger'        => 'click',
        'colors'         => array(
            'dot_bg'         => '#4F46E5',
            'dot_border'     => '#ffffff',
            'pulse'          => 'rgba(79, 70, 229, 0.4)',
            'tooltip_bg'     => '#1F2937',
            'tooltip_text'   => '#ffffff',
            'tooltip_border' => '#374151',
        ),
    );

    /**
     * Render the product hotspots on the frontend.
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

        $product_id = $product->get_id();
        $hotspots   = get_post_meta( $product_id, '_wsb_hotspots', true );

        if ( empty( $hotspots ) || ! is_array( $hotspots ) ) {
            return;
        }

        $dot_size  = absint( $config['dot_size'] );
        $tip_width = absint( $config['tooltip_width'] );

        $inline_style = sprintf(
            '--wsb-hs-dot-bg:%s;--wsb-hs-dot-border:%s;--wsb-hs-pulse:%s;--wsb-hs-tip-bg:%s;--wsb-hs-tip-text:%s;--wsb-hs-tip-border:%s;--wsb-hs-dot-size:%dpx;--wsb-hs-tip-width:%dpx;',
            esc_attr( $colors['dot_bg'] ),
            esc_attr( $colors['dot_border'] ),
            esc_attr( $colors['pulse'] ),
            esc_attr( $colors['tooltip_bg'] ),
            esc_attr( $colors['tooltip_text'] ),
            esc_attr( $colors['tooltip_border'] ),
            $dot_size,
            $tip_width
        );

        ?>
        <div class="wsb-product-hotspots"
             data-wsb-module="product_hotspots"
             data-wsb-product-hotspots
             data-product-id="<?php echo esc_attr( $product_id ); ?>"
             data-trigger="<?php echo esc_attr( $config['trigger'] ); ?>"
             style="<?php echo $inline_style; ?>"
             role="region"
             aria-label="<?php esc_attr_e( 'Product hotspots', 'wsb-pro' ); ?>">

            <?php foreach ( $hotspots as $index => $hotspot ) : ?>
                <?php
                $x     = isset( $hotspot['x_percent'] ) ? floatval( $hotspot['x_percent'] ) : 0;
                $y     = isset( $hotspot['y_percent'] ) ? floatval( $hotspot['y_percent'] ) : 0;
                $title = isset( $hotspot['title'] ) ? $hotspot['title'] : '';
                $desc  = isset( $hotspot['description'] ) ? $hotspot['description'] : '';
                $icon  = isset( $hotspot['icon'] ) ? $hotspot['icon'] : 'plus';
                $link  = isset( $hotspot['link'] ) ? $hotspot['link'] : '';

                if ( empty( $title ) && empty( $desc ) ) {
                    continue;
                }
                ?>
                <div class="wsb-product-hotspots__dot <?php echo $config['pulse_enabled'] ? 'wsb-product-hotspots__dot--pulse' : ''; ?>"
                     style="left:<?php echo esc_attr( $x ); ?>%;top:<?php echo esc_attr( $y ); ?>%"
                     data-wsb-hs-dot="<?php echo esc_attr( $index ); ?>"
                     tabindex="0"
                     role="button"
                     aria-expanded="false"
                     aria-label="<?php echo esc_attr( $title ); ?>">

                    <span class="wsb-product-hotspots__dot-icon" aria-hidden="true">
                        <?php echo $this->render_icon( $icon ); ?>
                    </span>

                    <div class="wsb-product-hotspots__tooltip"
                         data-wsb-hs-tooltip="<?php echo esc_attr( $index ); ?>"
                         role="tooltip">

                        <?php if ( ! empty( $title ) ) : ?>
                            <div class="wsb-product-hotspots__tooltip-title">
                                <?php echo esc_html( $title ); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ( ! empty( $desc ) ) : ?>
                            <div class="wsb-product-hotspots__tooltip-desc">
                                <?php echo esc_html( $desc ); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ( ! empty( $link ) ) : ?>
                            <a class="wsb-product-hotspots__tooltip-link"
                               href="<?php echo esc_url( $link ); ?>">
                                <?php esc_html_e( 'Learn more', 'wsb-pro' ); ?>
                            </a>
                        <?php endif; ?>
                    </div>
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
        $hotspots = get_post_meta( $product->get_id(), '_wsb_hotspots', true );

        return array(
            'hotspot_count' => is_array( $hotspots ) ? count( $hotspots ) : 0,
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
     * Render an icon for a hotspot dot.
     *
     * @param string $icon Icon type.
     * @return string SVG markup.
     */
    private function render_icon( $icon ) {
        switch ( $icon ) {
            case 'info':
                return '<svg width="12" height="12" viewBox="0 0 12 12" fill="none"><circle cx="6" cy="6" r="5" stroke="currentColor" stroke-width="1.5"/><line x1="6" y1="5" x2="6" y2="9" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><circle cx="6" cy="3.5" r="0.75" fill="currentColor"/></svg>';
            case 'eye':
                return '<svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M1 6C1 6 3 2 6 2C9 2 11 6 11 6C11 6 9 10 6 10C3 10 1 6 1 6Z" stroke="currentColor" stroke-width="1.2"/><circle cx="6" cy="6" r="1.5" stroke="currentColor" stroke-width="1.2"/></svg>';
            case 'pin':
                return '<svg width="12" height="12" viewBox="0 0 12 12" fill="none"><path d="M6 1C4 1 2.5 2.5 2.5 4.5C2.5 7.5 6 11 6 11C6 11 9.5 7.5 9.5 4.5C9.5 2.5 8 1 6 1Z" stroke="currentColor" stroke-width="1.2"/><circle cx="6" cy="4.5" r="1" fill="currentColor"/></svg>';
            default: // plus
                return '<svg width="12" height="12" viewBox="0 0 12 12" fill="none"><line x1="6" y1="2" x2="6" y2="10" stroke="currentColor" stroke-width="2" stroke-linecap="round"/><line x1="2" y1="6" x2="10" y2="6" stroke="currentColor" stroke-width="2" stroke-linecap="round"/></svg>';
        }
    }
}
