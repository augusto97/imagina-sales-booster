<?php
/**
 * USP Bar Module
 *
 * Horizontal strip of 3-4 key benefits with icons. Supports merge tags
 * like {rating}, {stock}, {sold_count} replaced at render time.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Usp_Bar {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'usp_bar';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'items'           => array(
            array( 'icon' => 'local_shipping', 'text' => '24h Shipping' ),
            array( 'icon' => 'replay',         'text' => 'Free Returns' ),
            array( 'icon' => 'star',           'text' => '4.8/5 Stars' ),
            array( 'icon' => 'lock',           'text' => 'Secure Payment' ),
        ),
        'separator_style' => 'pipe',    // pipe | dot | none
        'layout'          => 'horizontal', // horizontal | vertical
        'colors'          => array(
            'background' => '#f9fafb',
            'text'       => '#374151',
            'icon'       => '#4F46E5',
            'separator'  => '#D1D5DB',
            'border'     => '#E5E7EB',
        ),
        'icon_size'       => '20px',
    );

    /**
     * SVG icon map for built-in icon identifiers.
     *
     * Each value is a minimal inline SVG path (24x24 viewBox).
     *
     * @var array
     */
    private $icon_map = array(
        'local_shipping' => '<path d="M20 8h-3V4H3c-1.1 0-2 .9-2 2v11h2c0 1.66 1.34 3 3 3s3-1.34 3-3h6c0 1.66 1.34 3 3 3s3-1.34 3-3h2v-5l-3-4zM6 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5zm13.5-9 1.96 2.5H17V9.5h2.5zM18 18.5c-.83 0-1.5-.67-1.5-1.5s.67-1.5 1.5-1.5 1.5.67 1.5 1.5-.67 1.5-1.5 1.5z"/>',
        'replay'         => '<path d="M12 5V1L7 6l5 5V7c3.31 0 6 2.69 6 6s-2.69 6-6 6-6-2.69-6-6H4c0 4.42 3.58 8 8 8s8-3.58 8-8-3.58-8-8-8z"/>',
        'star'           => '<path d="M12 17.27 18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>',
        'lock'           => '<path d="M18 8h-1V6c0-2.76-2.24-5-5-5S7 3.24 7 6v2H6c-1.1 0-2 .9-2 2v10c0 1.1.9 2 2 2h12c1.1 0 2-.9 2-2V10c0-1.1-.9-2-2-2zm-6 9c-1.1 0-2-.9-2-2s.9-2 2-2 2 .9 2 2-.9 2-2 2zm3.1-9H8.9V6c0-1.71 1.39-3.1 3.1-3.1s3.1 1.39 3.1 3.1v2z"/>',
        'shield'         => '<path d="M12 1 3 5v6c0 5.55 3.84 10.74 9 12 5.16-1.26 9-6.45 9-12V5l-9-4zm-2 16-4-4 1.41-1.41L10 14.17l6.59-6.59L18 9l-8 8z"/>',
        'verified'       => '<path d="m23 12-2.44-2.79.34-3.69-3.61-.82-1.89-3.2L12 2.96 8.6 1.5 6.71 4.69 3.1 5.5l.34 3.7L1 12l2.44 2.79-.34 3.7 3.61.82L8.6 22.5 12 21.04l3.4 1.46 1.89-3.19 3.61-.82-.34-3.69L23 12zm-12.91 4.72-3.8-3.8 1.48-1.48 2.32 2.33 5.85-5.87 1.48 1.48-7.33 7.34z"/>',
        'thumb_up'       => '<path d="M1 21h4V9H1v12zm22-11c0-1.1-.9-2-2-2h-6.31l.95-4.57.03-.32c0-.41-.17-.79-.44-1.06L14.17 1 7.59 7.59C7.22 7.95 7 8.45 7 9v10c0 1.1.9 2 2 2h9c.83 0 1.54-.5 1.84-1.22l3.02-7.05c.09-.23.14-.47.14-.73v-2z"/>',
        'schedule'       => '<path d="M11.99 2C6.47 2 2 6.48 2 12s4.47 10 9.99 10C17.52 22 22 17.52 22 12S17.52 2 11.99 2zM12 20c-4.42 0-8-3.58-8-8s3.58-8 8-8 8 3.58 8 8-3.58 8-8 8zm.5-13H11v6l5.25 3.15.75-1.23-4.5-2.67V7z"/>',
        'support_agent'  => '<path d="M21 12.22C21 6.73 16.74 3 12 3c-4.69 0-9 3.65-9 9.28-.6.34-1 .98-1 1.72v2c0 1.1.9 2 2 2h1v-6.1c0-3.87 3.13-7 7-7s7 3.13 7 7V19h-8v2h8c1.1 0 2-.9 2-2v-1.22c.59-.31 1-.92 1-1.64v-2.3c0-.7-.41-1.31-1-1.62z"/><circle cx="9" cy="13" r="1"/><circle cx="15" cy="13" r="1"/><path d="M18 11.03A6.04 6.04 0 0 0 12.05 6c-3.03 0-6.29 2.51-6.03 6.45a8.08 8.08 0 0 0 4.86-5.89c1.31 2.63 4 4.44 7.12 4.47z"/>',
    );

    /**
     * Render the USP bar on the frontend.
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

        $items = ! empty( $config['items'] ) ? $config['items'] : $this->defaults['items'];

        if ( empty( $items ) ) {
            return;
        }

        // Build merge tag replacements.
        $merge_tags = $this->build_merge_tags( $product );

        $separator = esc_attr( $config['separator_style'] );
        $layout    = esc_attr( $config['layout'] );
        $icon_size = esc_attr( $config['icon_size'] );

        $inline_style = sprintf(
            '--wsb-usp-bg:%s;--wsb-usp-text:%s;--wsb-usp-icon:%s;--wsb-usp-sep:%s;--wsb-usp-border:%s;--wsb-usp-icon-size:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['separator'] ),
            esc_attr( $colors['border'] ),
            $icon_size
        );

        ?>
        <div class="wsb-usp-bar wsb-usp-bar--<?php echo $layout; ?> wsb-usp-bar--sep-<?php echo $separator; ?>"
             data-wsb-module="usp_bar"
             data-wsb-usp-bar
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="list"
             aria-label="<?php esc_attr_e( 'Product benefits', 'wsb-pro' ); ?>">

            <?php foreach ( $items as $index => $item ) :
                $text = isset( $item['text'] ) ? $item['text'] : '';
                $icon = isset( $item['icon'] ) ? $item['icon'] : '';

                // Replace merge tags in text.
                $text = str_replace(
                    array_keys( $merge_tags ),
                    array_values( $merge_tags ),
                    $text
                );

                $show_separator = ( 'none' !== $config['separator_style'] ) && $index < count( $items ) - 1;
                ?>
                <div class="wsb-usp-bar__item" role="listitem">
                    <?php if ( $icon ) : ?>
                        <span class="wsb-usp-bar__icon" aria-hidden="true">
                            <?php echo $this->render_icon( $icon ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG markup. ?>
                        </span>
                    <?php endif; ?>
                    <span class="wsb-usp-bar__text"><?php echo esc_html( $text ); ?></span>
                </div>
                <?php if ( $show_separator ) : ?>
                    <span class="wsb-usp-bar__separator" aria-hidden="true"></span>
                <?php endif; ?>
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
        return array(
            'rating'     => $product->get_average_rating(),
            'stock'      => $product->get_stock_quantity(),
            'sold_count' => $product->get_total_sales(),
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
     * Build the merge tag replacement array for a product.
     *
     * @param WC_Product $product The current product.
     * @return array Associative array of {tag} => value.
     */
    private function build_merge_tags( $product ) {
        $rating     = $product->get_average_rating();
        $stock      = $product->get_stock_quantity();
        $sold_count = $product->get_total_sales();

        return array(
            '{rating}'     => $rating ? number_format( (float) $rating, 1 ) : '0.0',
            '{stock}'      => null !== $stock ? absint( $stock ) : __( 'In stock', 'wsb-pro' ),
            '{sold_count}' => number_format( absint( $sold_count ) ),
        );
    }

    /**
     * Render an icon by identifier.
     *
     * Returns an inline SVG if the identifier matches the built-in icon map,
     * otherwise returns the identifier as-is (allows custom HTML/emoji).
     *
     * @param string $icon Icon identifier or custom HTML.
     * @return string SVG markup or sanitised HTML.
     */
    private function render_icon( $icon ) {
        if ( isset( $this->icon_map[ $icon ] ) ) {
            return sprintf(
                '<svg class="wsb-usp-bar__svg" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="currentColor" width="24" height="24" aria-hidden="true">%s</svg>',
                $this->icon_map[ $icon ]
            );
        }

        // Allow emoji or plain text icons.
        return esc_html( $icon );
    }
}
