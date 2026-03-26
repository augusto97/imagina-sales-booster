<?php
/**
 * Verified Badge Module
 *
 * Shows a "Verified Seller" / "Official Store" / "Original Product" badge
 * next to the product title or on the product image.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Verified_Badge {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'verified_badge';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'badge_text' => 'Official Store',
        'icon'       => 'verified',  // verified | shield | star | none
        'position'   => 'next_to_title', // next_to_title | on_image
        'tooltip'    => 'This is an authorized seller',
        'colors'     => array(
            'background' => '#eff6ff',
            'text'       => '#1d4ed8',
            'icon'       => '#2563eb',
            'border'     => '#2563eb',
        ),
    );

    /**
     * Render the verified badge on the frontend.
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

        $badge_text = $config['badge_text'];
        $icon_html  = $this->get_icon( $config['icon'] );
        $tooltip    = $config['tooltip'];
        $position   = $config['position'];

        if ( empty( $badge_text ) ) {
            return;
        }

        $inline_style = sprintf(
            '--wsb-vb-bg:%s;--wsb-vb-text:%s;--wsb-vb-icon:%s;--wsb-vb-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['border'] )
        );

        $position_class = 'wsb-verified-badge--' . sanitize_html_class( $position );

        ?>
        <div class="wsb-verified-badge <?php echo esc_attr( $position_class ); ?>"
             data-wsb-module="verified_badge"
             data-wsb-verified-badge
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="status"
             <?php if ( ! empty( $tooltip ) ) : ?>
             title="<?php echo esc_attr( $tooltip ); ?>"
             aria-label="<?php echo esc_attr( $tooltip ); ?>"
             <?php else : ?>
             aria-label="<?php echo esc_attr( $badge_text ); ?>"
             <?php endif; ?>>

            <?php if ( ! empty( $icon_html ) ) : ?>
            <span class="wsb-verified-badge__icon" aria-hidden="true">
                <?php echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG is hardcoded ?>
            </span>
            <?php endif; ?>

            <span class="wsb-verified-badge__text">
                <?php echo esc_html( $badge_text ); ?>
            </span>

            <?php if ( ! empty( $tooltip ) ) : ?>
            <span class="wsb-verified-badge__tooltip">
                <?php echo esc_html( $tooltip ); ?>
            </span>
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
        return array(
            'product_id' => $product->get_id(),
        );
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return true;
    }

    /**
     * Get the icon HTML.
     *
     * @param string $icon Icon type.
     * @return string SVG HTML or empty string.
     */
    private function get_icon( $icon ) {
        switch ( $icon ) {
            case 'verified':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="currentColor" stroke="none"><path d="M12 1l3.09 6.26L22 8.27l-5 4.87 1.18 6.88L12 16.77l-6.18 3.25L7 13.14 2 8.27l6.91-1.01L12 1z"/></svg>';

            case 'shield':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><polyline points="9 12 11 14 15 10"/></svg>';

            case 'star':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';

            case 'none':
            default:
                return '';
        }
    }
}
