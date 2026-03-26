<?php
/**
 * Visitors Counter Module
 *
 * Shows "X people viewing this product now" with transient-based tracking.
 * Reads settings from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Visitors_Counter {

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'message'          => __( '{count} people are viewing this right now', 'wsb-pro' ),
            'min_count'        => 5,
            'display_format'   => 'exact',
            'update_interval'  => 60,
            'icon'             => 'fire',
            'show_icon'        => true,
            'show_dot'         => true,
            'size'             => 'medium',
            'width'            => 'auto',
            'margin_top'       => 8,
            'margin_bottom'    => 8,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'text_color'    => '#DC2626',
            'bg_color'      => 'transparent',
            'icon_color'    => '#DC2626',
            'dot_color'     => '#10B981',
            'font_size'     => '13',
            'font_weight'   => '600',
            'border'        => 'none',
            'border_color'  => '#E5E7EB',
            'border_radius' => '6',
            'padding'       => '6px 10px',
        ) );

        $product_id = $product->get_id();
        $count      = $this->get_visitor_count( $product_id, $s );
        $formatted  = $this->format_count( $count, $s );
        $message    = str_replace( '{count}', $formatted, $s['message'] );

        // Icons.
        $icons = array(
            'fire'   => '🔥',
            'eye'    => '👁',
            'people' => '👥',
            'bolt'   => '⚡',
        );
        $icon = ( $s['show_icon'] ?? true ) ? ( $icons[ $s['icon'] ] ?? '' ) : '';

        // Size class.
        $size_class = 'wsb-visitors-counter--size-' . sanitize_html_class( $s['size'] );

        // Width.
        $width_css = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        // Border.
        $border_css = 'none' !== $d['border'] ? '1px ' . esc_attr( $d['border'] ) . ' ' . esc_attr( $d['border_color'] ) : 'none';

        $css = sprintf(
            '--wsb-vc-text:%s;--wsb-vc-bg:%s;--wsb-vc-icon:%s;--wsb-vc-dot:%s;font-size:%spx;font-weight:%s;border:%s;border-radius:%spx;padding:%s;margin-top:%dpx;margin-bottom:%dpx;%s',
            esc_attr( $d['text_color'] ),
            esc_attr( $d['bg_color'] ),
            esc_attr( $d['icon_color'] ),
            esc_attr( $d['dot_color'] ),
            absint( $d['font_size'] ),
            esc_attr( $d['font_weight'] ),
            $border_css,
            absint( $d['border_radius'] ),
            esc_attr( $d['padding'] ),
            absint( $s['margin_top'] ),
            absint( $s['margin_bottom'] ),
            $width_css
        );

        $js_config = wp_json_encode( array(
            'productId'      => $product_id,
            'updateInterval' => absint( $s['update_interval'] ) * 1000,
            'displayFormat'  => $s['display_format'],
            'message'        => $s['message'],
        ) );

        ?>
        <div class="wsb-visitors-counter <?php echo esc_attr( $size_class ); ?>"
             data-wsb-module="visitors_counter"
             data-wsb-product="<?php echo esc_attr( $product_id ); ?>"
             data-wsb-config="<?php echo esc_attr( $js_config ); ?>"
             style="<?php echo $css; ?>"
             role="status"
             aria-live="polite">

            <?php if ( ! empty( $icon ) ) : ?>
            <span class="wsb-visitors-counter__icon" aria-hidden="true"><?php echo $icon; ?></span>
            <?php endif; ?>

            <span class="wsb-visitors-counter__text" data-wsb-vc-text><?php echo esc_html( $message ); ?></span>

            <?php if ( $s['show_dot'] ) : ?>
            <span class="wsb-visitors-counter__dot" aria-hidden="true"></span>
            <?php endif; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ): array {
        return array( 'count' => $this->get_visitor_count( $product->get_id(), array( 'min_count' => 5 ) ) );
    }

    public function is_critical(): bool {
        return false;
    }

    private function get_visitor_count( int $product_id, array $s ): int {
        $visitor_id = $this->get_visitor_id();
        $viewer_key = 'wsb_vw_' . $product_id . '_' . $visitor_id;
        $count_key  = 'wsb_visitors_' . $product_id;
        $ttl        = 900; // 15 min

        if ( false === get_transient( $viewer_key ) ) {
            set_transient( $viewer_key, 1, $ttl );
            $current = max( 0, (int) get_transient( $count_key ) ) + 1;
            set_transient( $count_key, $current, $ttl );
        }

        $count     = max( 0, (int) get_transient( $count_key ) );
        $min_count = absint( $s['min_count'] ?? 5 );

        return max( $count, $min_count );
    }

    private function get_visitor_id(): string {
        if ( isset( $_COOKIE['wsb_vid'] ) ) {
            return sanitize_text_field( wp_unslash( $_COOKIE['wsb_vid'] ) );
        }
        $ip = $_SERVER['REMOTE_ADDR'] ?? '';
        $ua = $_SERVER['HTTP_USER_AGENT'] ?? '';
        return substr( md5( $ip . $ua ), 0, 12 );
    }

    private function format_count( int $count, array $s ): string {
        $fmt = $s['display_format'] ?? 'exact';
        if ( 'rounded' === $fmt ) {
            return $count >= 100 ? (string) ( round( $count / 10 ) * 10 ) . '+' : ( $count >= 10 ? (string) ( round( $count / 5 ) * 5 ) . '+' : (string) $count );
        }
        if ( 'range' === $fmt ) {
            return max( 1, $count - wp_rand( 2, 5 ) ) . '-' . ( $count + wp_rand( 2, 5 ) );
        }
        return (string) $count;
    }
}
