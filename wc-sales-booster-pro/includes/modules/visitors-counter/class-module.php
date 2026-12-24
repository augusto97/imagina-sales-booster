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

    /** Settings with their defaults. */
    private static function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'message'          => __( '{count} people are viewing this right now', 'wsb-pro' ),
            'message_one'      => __( '1 person is viewing this right now', 'wsb-pro' ),
            'include_self'     => true,
            'min_count'        => 3,
            'display_format'   => 'exact',
            'update_interval'  => 60,
            'icon'             => 'eye',
            'show_icon'        => true,
            'show_dot'         => true,
            'size'             => 'medium',
            'width'            => 'auto',
            'margin_top'       => 12,
            'margin_bottom'    => 12,
        ) );
    }

    public function render( $product, array $config ): void {
        $s     = self::settings( $config );
        $style = self::style( (array) ( $config['design'] ?? array() ) );
        $d     = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'line',
            'text_color'    => '#374151',
            'number_color'  => '#111827',
            'icon_color'    => '#5B6270',
            'dot_color'     => '#12A150',
            'bg_color'      => '#F6F7F8',
            'font_size'     => '14',
            'font_weight'   => '400',
            'border'        => 'none',
            'border_color'  => '#E5E7EB',
            'border_radius' => WSB_UI::radius(),
            'padding'       => '6px 10px',
        ) );

        $product_id = $product->get_id();
        // Real viewers only. Below the configured minimum the block stays
        // hidden (the script shows it if more people arrive) — it never shows
        // an inflated number.
        $count = $this->get_visitor_count( $product_id, $s );
        $below = $count < max( 1, absint( $s['min_count'] ) );
        $one   = trim( (string) $s['message_one'] );

        $icon = $s['show_icon'] ? ( WSB_UI::icon( (string) $s['icon'] ) ?: WSB_UI::icon( 'eye' ) ) : '';

        // Messages travel ready to print (escaped here); the script only puts
        // the number in.
        $js_config = wp_json_encode( array(
            'productId'      => $product_id,
            'updateInterval' => absint( $s['update_interval'] ) * 1000,
            'displayFormat'  => $s['display_format'],
            'message'        => self::markup( (string) $s['message'] ),
            'messageOne'     => self::markup( $one ),
            'minCount'       => max( 1, absint( $s['min_count'] ) ),
        ), JSON_HEX_AMP | JSON_HEX_TAG ); // esc_attr() leaves entities alone: keep them encoded in the JSON
        $message = str_replace( '{count}', esc_html( $this->format_count( $count, $s ) ), self::markup( 1 === $count && '' !== $one ? $one : (string) $s['message'] ) );

        ?>
        <div class="wsb-visitors-counter wsb-visitors-counter--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="visitors_counter"
             data-wsb-product="<?php echo esc_attr( $product_id ); ?>"
             data-wsb-config="<?php echo esc_attr( $js_config ); ?>"
             style="<?php echo esc_attr( self::css( $s, $d, $style ) ); ?>"
             <?php echo $below ? 'hidden' : ''; ?>
             role="status">
            <?php if ( $icon || $s['show_dot'] ) : ?>
            <span class="wsb-visitors-counter__icon<?php echo $icon ? '' : ' wsb-visitors-counter__icon--dot'; ?>" aria-hidden="true"><?php
                echo $icon; // phpcs:ignore WordPress.Security.EscapeOutput -- own SVG
                echo $s['show_dot'] ? '<span class="wsb-visitors-counter__dot"></span>' : '';
            ?></span>
            <?php endif; ?>
            <span class="wsb-visitors-counter__text" data-wsb-vc-text><?php echo $message; // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in markup() ?></span>
        </div>
        <?php
    }

    /** The message, escaped, with the number emphasised ({count} stays in place). */
    private static function markup( string $message ): string {
        $tag = '<strong class="wsb-visitors-counter__num">';
        return false !== strpos( $message, '{count}' )
            ? str_replace( '{count}', $tag . '{count}</strong>', esc_html( $message ) )
            : (string) preg_replace( '/^\d+/', $tag . '$0</strong>', esc_html( $message ) );
    }

    /** Box, colours and type of the line, as inline CSS (escaped by the caller). */
    private static function css( array $s, array $d, string $style ): string {
        $size = array( 'small' => -1, 'large' => 2 )[ $s['size'] ] ?? 0;
        $font = max( 10, absint( $d['font_size'] ) ?: 14 ) + $size;
        $css  = WSB_UI::vars( 'wsb-vc', array(
            'text'   => $d['text_color'],
            'number' => $d['number_color'],
            'icon'   => $d['icon_color'],
            'bg'     => 'line' === $style ? '' : $d['bg_color'],
            'dot'    => $d['dot_color'],
        ) )
            . sprintf(
                '--wsb-vc-ico:%dpx;font-size:%dpx;font-weight:%d;margin-top:%dpx;margin-bottom:%dpx;',
                18 + $size, $font, absint( $d['font_weight'] ) ?: 400, absint( $s['margin_top'] ), absint( $s['margin_bottom'] )
            );
        if ( 'full' === $s['width'] ) {
            $css .= 'width:100%;';
        } elseif ( preg_match( '/^\d+px$/', (string) $s['width'] ) ) {
            $css .= 'max-width:' . $s['width'] . ';';
        }
        if ( 'line' !== $style ) {
            $pad  = trim( (string) $d['padding'] );
            $css .= 'padding:' . ( preg_match( '/^(\d+(\.\d+)?(px|em|rem)?\s*){1,4}$/', $pad ) ? $pad : '6px 10px' ) . ';'
                . 'border-radius:' . ( 'pill' === $style ? 22 : absint( $d['border_radius'] ) ) . 'px;';
            if ( in_array( $d['border'], array( 'solid', 'dashed' ), true ) ) {
                $css .= 'border:1px ' . $d['border'] . ' ' . ( sanitize_hex_color( $d['border_color'] ) ?: '#E5E7EB' ) . ';';
            }
        }
        return $css;
    }

    /**
     * Style of the block. Designs saved before the style setting existed:
     * a background or border means the box.
     */
    private static function style( array $design ): string {
        if ( in_array( $design['style'] ?? '', array( 'line', 'box', 'pill' ), true ) ) {
            return $design['style'];
        }
        $boxed = ! in_array( $design['bg_color'] ?? '', array( '', 'transparent' ), true ) || ! in_array( $design['border'] ?? '', array( '', 'none' ), true );
        return $boxed ? 'box' : 'line';
    }

    /**
     * AJAX heartbeat: registers this visitor as viewing the product and
     * returns the live count. Writing happens here — never during page render.
     */
    public function get_ajax_data( $product, array $config = array() ): array {
        $s = self::settings( $config );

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

        $others = $s['include_self'] ? 0 : 1; // the shopper counts themselves only if asked to

        return array( 'count' => max( 0, count( $viewers ) - $others ), 'min' => max( 1, absint( $s['min_count'] ) ) );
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
     * Read-only count for page render (the current visitor included, unless turned off).
     */
    private function get_visitor_count( int $product_id, array $s ): int {
        $viewers = $this->get_viewers( $product_id );
        $viewers[ $this->get_visitor_id() ] = time();
        $count = count( $viewers ) - ( $s['include_self'] ? 0 : 1 );

        /**
         * Filter the number of people viewing the product (real count).
         * Used by the admin preview to show a sample figure.
         *
         * @param int $count      Viewers (the current visitor included, unless turned off).
         * @param int $product_id Product ID.
         */
        return (int) apply_filters( 'wsb/visitors_counter/count', $count, $product_id );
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
            // Deterministic bucket of 5: 47 → "45–50".
            $low = (int) ( floor( $count / 5 ) * 5 );
            return max( 1, $low ) . '–' . ( $low + 5 );
        }
        return (string) $count;
    }
}
