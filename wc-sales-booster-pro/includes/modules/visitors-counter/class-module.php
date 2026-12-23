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
            'min_count'        => 3,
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
        // Real viewers only. Below the configured minimum the block stays
        // hidden (the script shows it if more people arrive) — it never shows
        // an inflated number.
        $count      = $this->get_visitor_count( $product_id, $s );
        $below      = $count < max( 1, absint( $s['min_count'] ) );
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
            'minCount'       => max( 1, absint( $s['min_count'] ) ),
        ) );

        ?>
        <div class="wsb-visitors-counter <?php echo esc_attr( $size_class ); ?>"
             data-wsb-module="visitors_counter"
             data-wsb-product="<?php echo esc_attr( $product_id ); ?>"
             data-wsb-config="<?php echo esc_attr( $js_config ); ?>"
             style="<?php echo esc_attr( $css ); ?>"
             <?php echo $below ? 'hidden' : ''; ?>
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

    /**
     * AJAX heartbeat: registers this visitor as viewing the product and
     * returns the live count. Writing happens here — never during page render.
     */
    public function get_ajax_data( $product, array $config = array() ): array {
        $s = wp_parse_args( $config['settings'] ?? array(), array( 'min_count' => 3 ) );

        $product_id = $product->get_id();
        $viewers    = $this->get_viewers( $product_id );
        $visitor    = $this->get_visitor_id();
        $now        = time();

        // Refresh at most every 30 s per visitor to keep writes rare.
        if ( ! isset( $viewers[ $visitor ] ) || $now - $viewers[ $visitor ] > 30 ) {
            $viewers[ $visitor ] = $now;
            arsort( $viewers );
            $viewers = array_slice( $viewers, 0, self::MAX_TRACKED, true );
            set_transient( self::key( $product_id ), $viewers, 2 * self::WINDOW );
        }

        return array( 'count' => count( $viewers ), 'min' => max( 1, absint( $s['min_count'] ) ) );
    }

    public function is_critical(): bool {
        return false;
    }

    /** Seconds a viewer counts as "viewing now" after their last heartbeat. */
    const WINDOW = 300;

    /** Upper bound on tracked viewers per product (keeps the transient small). */
    const MAX_TRACKED = 500;

    private static function key( int $product_id ): string {
        return 'wsb_vc_' . $product_id;
    }

    /**
     * Active viewers of a product: visitor hash => last heartbeat timestamp.
     *
     * @return array<string,int>
     */
    private function get_viewers( int $product_id ): array {
        $viewers = get_transient( self::key( $product_id ) );
        if ( ! is_array( $viewers ) ) {
            return array();
        }
        $cutoff = time() - self::WINDOW;
        return array_filter( $viewers, static function ( $ts ) use ( $cutoff ) {
            return (int) $ts >= $cutoff;
        } );
    }

    /**
     * Read-only count for page render (the current visitor is included).
     */
    private function get_visitor_count( int $product_id, array $s ): int {
        $viewers = $this->get_viewers( $product_id );
        $viewers[ $this->get_visitor_id() ] = time();

        /**
         * Filter the number of people viewing the product (real count).
         * Used by the admin preview to show a sample figure.
         *
         * @param int $count      Viewers, including the current visitor.
         * @param int $product_id Product ID.
         */
        return (int) apply_filters( 'wsb/visitors_counter/count', count( $viewers ), $product_id );
    }

    private function get_visitor_id(): string {
        // The visitor's own address, also behind Cloudflare (REMOTE_ADDR is then
        // the Cloudflare server, shared by many shoppers).
        $ip = WSB_Ajax_Handler::client_ip();
        $ua = isset( $_SERVER['HTTP_USER_AGENT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) ) : '';
        // Hashed: no IP address is ever stored.
        return substr( wp_hash( $ip . '|' . $ua ), 0, 12 );
    }

    private function format_count( int $count, array $s ): string {
        $fmt = $s['display_format'] ?? 'exact';
        if ( 'rounded' === $fmt ) {
            return $count >= 100 ? (string) ( floor( $count / 10 ) * 10 ) . '+' : ( $count >= 10 ? (string) ( floor( $count / 5 ) * 5 ) . '+' : (string) $count );
        }
        if ( 'range' === $fmt ) {
            // Deterministic bucket of 5: 47 → "45-50".
            $low = (int) ( floor( $count / 5 ) * 5 );
            return max( 1, $low ) . '-' . ( $low + 5 );
        }
        return (string) $count;
    }
}
