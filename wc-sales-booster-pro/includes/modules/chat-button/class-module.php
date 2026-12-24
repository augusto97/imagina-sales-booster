<?php
/**
 * Chat Button Module
 *
 * Contact button with pre-filled message. WhatsApp, email, or custom link.
 * Availability indicator based on business hours. On a variable product the
 * message names the chosen variation (frontend.js).
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Chat_Button {

    const MODULE_ID = 'chat_button';

    private const WHATSAPP = '<path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/>';

    public function render( $product, array $config ): void {
        if ( ! $product instanceof WC_Product ) return;

        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'channel'           => 'whatsapp',
            'whatsapp_number'   => '',
            'email_address'     => '',
            'link_url'          => '',
            'button_text'       => __( 'Ask about this product', 'wsb-pro' ),
            'message'           => __( 'Hi, I have a question about {product_name} ({product_url})', 'wsb-pro' ),
            'icon'              => 'whatsapp',
            'display'           => 'inline',
            'float_side'        => 'right',
            'width'             => 'full',
            'margin_top'        => 12,
            'margin_bottom'     => 12,
            'response_time'     => '',
            'show_availability' => false,
            'avail_from'        => '09:00',
            'avail_to'          => '18:00',
            'avail_days'        => 'all',
            'online_text'       => __( 'Online now', 'wsb-pro' ),
            'offline_text'      => __( 'Offline — we\'ll reply as soon as we\'re back', 'wsb-pro' ),
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'outline',
            'bg_color'      => '#007A5A',
            'text_color'    => '#FFFFFF',
            'hover_color'   => '#00634A',
            'border_radius' => WSB_UI::radius(),
        ) );

        $channel = in_array( $s['channel'], array( 'whatsapp', 'email', 'link' ), true ) ? $s['channel'] : 'whatsapp';
        $href    = $this->build_href( $channel, $product, $s );
        if ( empty( $href ) ) return;

        $icon    = 'whatsapp' === $s['icon']
            ? '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true" focusable="false">' . self::WHATSAPP . '</svg>'
            : ( WSB_UI::icon( (string) $s['icon'], '', 20 ) ?: WSB_UI::icon( 'chat', '', 20 ) );
        $display = in_array( $s['display'], array( 'inline', 'floating' ), true ) ? $s['display'] : 'inline';
        $style   = in_array( $d['style'], array( 'outline', 'soft', 'solid' ), true ) ? $d['style'] : 'outline';

        $schedule = null;
        $online   = true;
        if ( ! empty( $s['show_availability'] ) ) {
            $schedule = self::schedule( $s );
            $online   = self::is_open( $schedule, time() );
        }

        $css = WSB_UI::vars( 'wsb-cb', array( 'bg' => $d['bg_color'], 'text' => $d['text_color'], 'hover' => $d['hover_color'] ) )
            . sprintf( '--wsb-cb-radius:%dpx;', absint( $d['border_radius'] ) )
            . ( 'inline' === $display ? sprintf( 'margin-top:%dpx;margin-bottom:%dpx;', absint( $s['margin_top'] ), absint( $s['margin_bottom'] ) ) : '' );

        $classes = array( 'wsb-cb', 'wsb-cb--' . $display, 'wsb-cb--' . $channel, 'wsb-cb--' . $style );
        if ( 'floating' === $display && 'left' === $s['float_side'] ) $classes[] = 'wsb-cb--left';
        if ( 'inline' === $display && 'full' !== $s['width'] ) $classes[] = 'wsb-cb--fit';

        $reply = trim( (string) $s['response_time'] );
        // mailto opens the mail app: no new (empty) tab for it.
        $new_tab = 'email' !== $channel;
        // What the script needs to name the chosen variation in the message.
        $vars = 'link' !== $channel && $product->is_type( 'variable' ) ? array( 'message' => (string) $s['message'] ) + self::message_values( $product ) : null;
        ?>
        <div class="<?php echo esc_attr( implode( ' ', $classes ) ); ?>"
             data-wsb-module="chat_button"
             data-wsb-chat-button
             <?php if ( $schedule ) : ?>data-wsb-cb-schedule="<?php echo esc_attr( wp_json_encode( $schedule ) ); ?>"<?php endif; ?>
             <?php if ( $vars ) : ?>data-wsb-cb-message="<?php echo esc_attr( wp_json_encode( $vars ) ); ?>"<?php endif; ?>
             style="<?php echo esc_attr( $css ); ?>">

            <a class="wsb-cb__link" href="<?php echo esc_url( $href, array( 'https', 'http', 'mailto' ) ); ?>"<?php echo $new_tab ? ' target="_blank" rel="noopener noreferrer"' : ''; ?>>
                <span class="wsb-cb__icon"><?php echo $icon; // phpcs:ignore -- static markup. ?><?php if ( $schedule ) : ?><span class="wsb-cb__dot wsb-cb__dot--<?php echo $online ? 'on' : 'off'; ?>" data-wsb-cb-dot aria-hidden="true"></span><?php endif; ?></span>
                <span class="wsb-cb__body">
                    <span class="wsb-cb__text"><?php echo esc_html( $s['button_text'] ); ?></span>
                    <?php if ( $schedule || '' !== $reply ) : ?>
                    <span class="wsb-cb__meta">
                        <?php if ( $schedule ) : ?><span class="wsb-cb__status" data-wsb-cb-status
                              data-on="<?php echo esc_attr( $s['online_text'] ); ?>"
                              data-off="<?php echo esc_attr( $s['offline_text'] ); ?>"><?php echo esc_html( $online ? $s['online_text'] : $s['offline_text'] ); ?></span><?php endif; ?>
                        <?php if ( '' !== $reply ) : ?><span class="wsb-cb__response"><?php echo esc_html( $reply ); ?></span><?php endif; ?>
                    </span>
                    <?php endif; ?>
                </span>
                <?php if ( 'inline' === $display ) echo WSB_UI::icon( 'chevron-right', 'wsb-cb__arrow', 18 ); // phpcs:ignore -- static markup. ?>
                <?php if ( $new_tab ) : ?><span class="screen-reader-text"> <?php esc_html_e( '(opens in a new tab)', 'wsb-pro' ); ?></span><?php endif; ?>
            </a>
        </div>
        <?php
    }

    /** Configured channel (number / email / link). */
    public function has_content( $product, array $config ): bool {
        $s = (array) ( $config['settings'] ?? array() );
        $c = $s['channel'] ?? 'whatsapp';
        if ( 'email' === $c ) return '' !== sanitize_email( (string) ( $s['email_address'] ?? '' ) );
        if ( 'link' === $c ) return '' !== trim( (string) ( $s['link_url'] ?? '' ) );
        return '' !== preg_replace( '/[^0-9]/', '', (string) ( $s['whatsapp_number'] ?? '' ) );
    }

    public function get_ajax_data( $product ) { return array(); }
    public function is_critical() { return false; }

    /** Values of the message's merge tags. */
    private static function message_values( $product ): array {
        return array(
            'name'  => wp_strip_all_tags( $product->get_name() ),
            'url'   => (string) get_permalink( $product->get_id() ),
            'sku'   => (string) $product->get_sku(),
            'price' => '' !== $product->get_price() ? html_entity_decode( wp_strip_all_tags( wc_price( wc_get_price_to_display( $product ) ) ), ENT_QUOTES, 'UTF-8' ) : '',
        );
    }

    private function build_href( $channel, $product, $s ) {
        $v   = self::message_values( $product );
        $msg = strtr( (string) $s['message'], array( '{product_name}' => $v['name'], '{product_url}' => $v['url'], '{product_sku}' => $v['sku'], '{product_price}' => $v['price'] ) );

        if ( 'whatsapp' === $channel ) {
            $num = preg_replace( '/[^0-9]/', '', (string) $s['whatsapp_number'] );
            return $num ? 'https://wa.me/' . $num . '?text=' . rawurlencode( $msg ) : '';
        }
        if ( 'email' === $channel ) {
            $email = sanitize_email( (string) $s['email_address'] );
            /* translators: %s: product name */
            return $email ? 'mailto:' . $email . '?subject=' . rawurlencode( sprintf( __( 'Question about %s', 'wsb-pro' ), wp_strip_all_tags( $product->get_name() ) ) ) . '&body=' . rawurlencode( $msg ) : '';
        }
        return (string) ( $s['link_url'] ?? '' );
    }

    /**
     * Opening hours in the store's time zone, for the server and the script:
     * minutes from/to (to < from = overnight), days (0 = Sunday … 6) and the
     * store's current UTC offset.
     */
    public static function schedule( array $s ): array {
        $min  = static function ( $hm, $def ) {
            return preg_match( '/^(\d{1,2}):(\d{2})$/', (string) $hm, $m ) ? min( 1440, (int) $m[1] * 60 + (int) $m[2] ) : $def;
        };
        $days = array( 'all' => array( 0, 1, 2, 3, 4, 5, 6 ), 'weekdays' => array( 1, 2, 3, 4, 5 ), 'mon_sat' => array( 1, 2, 3, 4, 5, 6 ) );
        return array(
            'from'   => $min( $s['avail_from'] ?? '', 540 ),
            'to'     => $min( $s['avail_to'] ?? '', 1080 ),
            'days'   => $days[ $s['avail_days'] ?? 'all' ] ?? $days['all'],
            'offset' => (int) wp_timezone()->getOffset( new DateTimeImmutable( 'now' ) ),
        );
    }

    /** Must match isOpen() in frontend.js. */
    public static function is_open( array $sch, int $ts ): bool {
        $local = $ts + $sch['offset'];
        $mins  = intdiv( ( $local % 86400 + 86400 ) % 86400, 60 );
        $dow   = (int) gmdate( 'w', $local );
        if ( $sch['from'] === $sch['to'] ) return in_array( $dow, $sch['days'], true ); // all day
        if ( $sch['from'] < $sch['to'] ) {
            return in_array( $dow, $sch['days'], true ) && $mins >= $sch['from'] && $mins < $sch['to'];
        }
        // Overnight (e.g. 20:00–02:00): the early hours belong to the previous day.
        if ( $mins >= $sch['from'] ) return in_array( $dow, $sch['days'], true );
        if ( $mins < $sch['to'] ) return in_array( ( $dow + 6 ) % 7, $sch['days'], true );
        return false;
    }
}
