<?php
/**
 * Guarantee Box Module
 *
 * Visual block with icons and text communicating store guarantees.
 * Supports horizontal, vertical, 2x2 grid, and 3x1 grid layouts
 * with expandable descriptions per item.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Guarantee_Box {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'guarantee_box';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'layout'    => 'horizontal', // horizontal | vertical | grid-2x2 | grid-3x1
        'icon_size' => 32,           // 24 | 32 | 48
        'colors'    => array(
            'background'  => '#f8faf9',
            'border'      => '#e2e8f0',
            'icon'        => '#10b981',
            'title'       => '#1e293b',
            'description' => '#64748b',
        ),
        'items'     => array(),
    );

    /**
     * Built-in icon SVG paths keyed by Material Icons name reference.
     *
     * @var array
     */
    private static $icons = array(
        'local_shipping' => '<path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9 1.96 2.5H17V9.5h2.5zm-1.5 9c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>',
        'replay'         => '<path d="M12 5V1L7 6l5 5V7c3.31 0 6 2.69 6 6s-2.69 6-6 6-6-2.69-6-6H4c0 4.42 3.58 8 8 8s8-3.58 8-8-3.58-8-8-8z"/>',
        'lock'           => '<path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1s3.1 1.39 3.1 3.1v2z"/>',
        'headset_mic'    => '<path d="M12 1c-4.97 0-9 4.03-9 9v7c0 1.66 1.34 3 3 3h3v-8H5v-2c0-3.87 3.13-7 7-7s7 3.13 7 7v2h-4v8h3c1.66 0 3-1.34 3-3v-7c0-4.97-4.03-9-9-9z"/>',
        'verified'       => '<path d="M12 1L3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/>',
        'star'           => '<path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>',
        'thumb_up'       => '<path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.59 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/>',
        'autorenew'      => '<path d="M12 6v3l4-4-4-4v3c-4.42 0-8 3.58-8 8 0 1.57.46 3.03 1.24 4.26L6.7 14.8A5.87 5.87 0 0 1 6 12c0-3.31 2.69-6 6-6zm6.76 1.74L17.3 9.2c.44.84.7 1.79.7 2.8 0 3.31-2.69 6-6 6v-3l-4 4 4 4v-3c4.42 0 8-3.58 8-8 0-1.57-.46-3.03-1.24-4.26z"/>',
    );

    /**
     * Get default guarantee items.
     *
     * @return array
     */
    private function get_default_items() {
        return array(
            array(
                'icon'        => 'local_shipping',
                'title'       => __( 'Free Shipping', 'wsb-pro' ),
                'description' => __( 'Free standard shipping on all orders over the minimum threshold.', 'wsb-pro' ),
                'link'        => '',
            ),
            array(
                'icon'        => 'replay',
                'title'       => __( 'Money Back', 'wsb-pro' ),
                'description' => __( '30-day money-back guarantee if you are not satisfied.', 'wsb-pro' ),
                'link'        => '',
            ),
            array(
                'icon'        => 'lock',
                'title'       => __( 'Secure Payment', 'wsb-pro' ),
                'description' => __( 'Your payment information is processed securely with SSL encryption.', 'wsb-pro' ),
                'link'        => '',
            ),
            array(
                'icon'        => 'headset_mic',
                'title'       => __( '24/7 Support', 'wsb-pro' ),
                'description' => __( 'Our support team is available around the clock to help you.', 'wsb-pro' ),
                'link'        => '',
            ),
        );
    }

    /**
     * Render an SVG icon by name.
     *
     * @param string $name     Icon name.
     * @param int    $size     Icon size in pixels.
     * @param string $color    Icon fill color.
     */
    private function render_icon( $name, $size, $color ) {
        $path = isset( self::$icons[ $name ] ) ? self::$icons[ $name ] : self::$icons['verified'];

        printf(
            '<svg class="wsb-guarantee__icon-svg" width="%1$d" height="%1$d" viewBox="0 0 24 24" fill="%2$s" aria-hidden="true">%3$s</svg>',
            absint( $size ),
            esc_attr( $color ),
            $path // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG path is hardcoded.
        );
    }

    /**
     * Render the guarantee box on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $items = ! empty( $config['items'] ) ? $config['items'] : $this->get_default_items();

        if ( empty( $items ) ) {
            return;
        }

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $layout    = esc_attr( $config['layout'] );
        $icon_size = absint( $config['icon_size'] );

        $inline_style = sprintf(
            '--wsb-gb-bg:%s;--wsb-gb-border:%s;--wsb-gb-icon:%s;--wsb-gb-title:%s;--wsb-gb-desc:%s;--wsb-gb-icon-size:%dpx;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['title'] ),
            esc_attr( $colors['description'] ),
            $icon_size
        );

        ?>
        <div class="wsb-guarantee wsb-guarantee--<?php echo $layout; ?>"
             data-wsb-module="guarantee_box"
             style="<?php echo $inline_style; ?>"
             role="list"
             aria-label="<?php esc_attr_e( 'Store guarantees', 'wsb-pro' ); ?>">

            <?php foreach ( $items as $index => $item ) :
                $has_desc = ! empty( $item['description'] );
                $has_link = ! empty( $item['link'] );
                $item_id  = 'wsb-gb-item-' . absint( $product->get_id() ) . '-' . $index;
            ?>
            <div class="wsb-guarantee__item<?php echo $has_desc ? ' wsb-guarantee__item--expandable' : ''; ?>"
                 role="listitem">

                <div class="wsb-guarantee__header"
                     <?php if ( $has_desc ) : ?>
                     tabindex="0"
                     role="button"
                     aria-expanded="false"
                     aria-controls="<?php echo esc_attr( $item_id ); ?>"
                     data-wsb-gb-toggle
                     <?php endif; ?>>

                    <span class="wsb-guarantee__icon">
                        <?php $this->render_icon( $item['icon'], $icon_size, $colors['icon'] ); ?>
                    </span>

                    <span class="wsb-guarantee__title">
                        <?php echo esc_html( $item['title'] ); ?>
                    </span>

                    <?php if ( $has_desc ) : ?>
                    <span class="wsb-guarantee__chevron" aria-hidden="true">
                        <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M7.41 8.59 12 13.17l4.59-4.58L18 10l-6 6-6-6z"/>
                        </svg>
                    </span>
                    <?php endif; ?>
                </div>

                <?php if ( $has_desc ) : ?>
                <div class="wsb-guarantee__body" id="<?php echo esc_attr( $item_id ); ?>" aria-hidden="true">
                    <p class="wsb-guarantee__description">
                        <?php echo esc_html( $item['description'] ); ?>
                    </p>
                    <?php if ( $has_link ) : ?>
                    <a class="wsb-guarantee__link" href="<?php echo esc_url( $item['link'] ); ?>">
                        <?php esc_html_e( 'Learn more', 'wsb-pro' ); ?>
                    </a>
                    <?php endif; ?>
                </div>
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
        return array();
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }
}
