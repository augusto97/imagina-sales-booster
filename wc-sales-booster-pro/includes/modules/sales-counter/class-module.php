<?php
/**
 * Sales Counter Module
 *
 * Shows "1,247 people already bought this" using WooCommerce total_sales
 * plus an optional base offset for new stores.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Sales_Counter {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'sales_counter';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'message'     => '{count} people already bought this',
        'format'      => 'rounded', // exact | rounded | friendly
        'base_offset' => 0,
        'icon'        => 'check_circle', // check_circle | shopping_bag | people | none
        'colors'      => array(
            'background' => '#f0fdf4',
            'text'       => '#166534',
            'icon'       => '#22c55e',
            'count'      => '#166534',
        ),
    );

    /**
     * Render the sales counter on the frontend.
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

        $total_sales = (int) $product->get_total_sales();
        $base_offset = absint( $config['base_offset'] );
        $count       = $total_sales + $base_offset;

        if ( $count <= 0 ) {
            return;
        }

        $formatted_count = $this->format_count( $count, $config['format'] );
        $message         = str_replace( '{count}', $formatted_count, $config['message'] );
        $icon_html       = $this->get_icon( $config['icon'] );

        $inline_style = sprintf(
            '--wsb-slc-bg:%s;--wsb-slc-text:%s;--wsb-slc-icon:%s;--wsb-slc-count:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['icon'] ),
            esc_attr( $colors['count'] )
        );

        ?>
        <div class="wsb-sales-counter"
             data-wsb-module="sales_counter"
             data-wsb-sales-counter
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Total sales count', 'wsb-pro' ); ?>">

            <?php if ( ! empty( $icon_html ) ) : ?>
            <span class="wsb-sales-counter__icon" aria-hidden="true">
                <?php echo $icon_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- SVG is hardcoded ?>
            </span>
            <?php endif; ?>

            <span class="wsb-sales-counter__text" data-wsb-slc-text>
                <?php echo esc_html( $message ); ?>
            </span>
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
        $config = wp_parse_args(
            get_option( 'wsb_module_sales_counter', array() ),
            $this->defaults
        );

        $total_sales = (int) $product->get_total_sales();
        $count       = $total_sales + absint( $config['base_offset'] );

        return array(
            'count'           => $count,
            'formatted_count' => $this->format_count( $count, $config['format'] ),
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
     * Format the sales count based on the configured format.
     *
     * @param int    $count  Raw count.
     * @param string $format Format type.
     * @return string Formatted count string.
     */
    private function format_count( $count, $format ) {
        switch ( $format ) {
            case 'rounded':
                if ( $count >= 1000000 ) {
                    return round( $count / 1000000, 1 ) . 'M';
                }
                if ( $count >= 1000 ) {
                    return round( $count / 1000, 1 ) . 'K';
                }
                if ( $count >= 100 ) {
                    return (string) ( (int) round( $count / 10 ) * 10 ) . '+';
                }
                return (string) $count;

            case 'friendly':
                return number_format( $count );

            case 'exact':
            default:
                return (string) $count;
        }
    }

    /**
     * Get the icon HTML.
     *
     * @param string $icon Icon type.
     * @return string SVG HTML or empty string.
     */
    private function get_icon( $icon ) {
        switch ( $icon ) {
            case 'check_circle':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>';

            case 'shopping_bag':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M6 2L3 6v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2V6l-3-4z"/><line x1="3" y1="6" x2="21" y2="6"/><path d="M16 10a4 4 0 0 1-8 0"/></svg>';

            case 'people':
                return '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>';

            case 'none':
            default:
                return '';
        }
    }
}
