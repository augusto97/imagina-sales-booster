<?php
/**
 * Chat Button Module
 *
 * Contact button with pre-filled message. WhatsApp, email, or custom link.
 * Availability indicator based on business hours.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Chat_Button {

    const MODULE_ID = 'chat_button';

    private static $icons = array(
        'chat'     => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        'whatsapp' => '<svg width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>',
        'email'    => '<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>',
    );

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'channel'          => 'whatsapp',
            'whatsapp_number'  => '',
            'email_address'    => '',
            'link_url'         => '',
            'button_text'      => __( 'Ask about this product', 'wsb-pro' ),
            'message'          => __( 'Hi, I have a question about {product_name} ({product_url})', 'wsb-pro' ),
            'icon'             => 'whatsapp',
            'display'          => 'inline',
            'response_time'    => '',
            'show_availability' => false,
            'avail_from'       => '09:00',
            'avail_to'         => '18:00',
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'bg_color'    => '#25D366',
            'text_color'  => '#FFFFFF',
            'hover_color' => '#1DA851',
        ) );

        $channel = in_array( $s['channel'], array( 'whatsapp', 'email', 'link' ), true ) ? $s['channel'] : 'whatsapp';
        $href    = $this->build_href( $channel, $product, $s );
        if ( empty( $href ) ) return;

        $icon_svg  = self::$icons[ $s['icon'] ] ?? self::$icons['chat'];
        $display   = in_array( $s['display'], array( 'inline', 'floating' ), true ) ? $s['display'] : 'inline';
        $available = $s['show_availability'] ? $this->check_availability( $s ) : true;

        $css = sprintf(
            '--wsb-cb-bg:%s;--wsb-cb-text:%s;--wsb-cb-hover:%s;',
            esc_attr( $d['bg_color'] ), esc_attr( $d['text_color'] ), esc_attr( $d['hover_color'] )
        );

        $avail_json = '';
        if ( $s['show_availability'] ) {
            $avail_json = wp_json_encode( array( 'from' => $s['avail_from'], 'to' => $s['avail_to'] ) );
        }

        ?>
        <div class="wsb-cb wsb-cb--<?php echo esc_attr( $display ); ?> wsb-cb--<?php echo esc_attr( $channel ); ?>"
             data-wsb-module="chat_button"
             data-wsb-chat-button
             <?php if ( $avail_json ) : ?>data-wsb-cb-availability="<?php echo esc_attr( $avail_json ); ?>"<?php endif; ?>
             style="<?php echo $css; ?>">

            <a class="wsb-cb__link" href="<?php echo esc_url( $href ); ?>" target="_blank" rel="noopener noreferrer">
                <span class="wsb-cb__icon"><?php echo $icon_svg; // phpcs:ignore ?></span>
                <span class="wsb-cb__text"><?php echo esc_html( $s['button_text'] ); ?></span>
                <?php if ( $s['show_availability'] ) : ?>
                    <span class="wsb-cb__dot wsb-cb__dot--<?php echo $available ? 'on' : 'off'; ?>" data-wsb-cb-status></span>
                <?php endif; ?>
            </a>

            <?php if ( ! empty( $s['response_time'] ) ) : ?>
                <span class="wsb-cb__response"><?php echo esc_html( $s['response_time'] ); ?></span>
            <?php endif; ?>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) { return array(); }
    public function is_critical() { return false; }

    private function build_href( $channel, $product, $s ) {
        $msg = str_replace(
            array( '{product_name}', '{product_url}', '{product_sku}', '{product_price}' ),
            array( $product->get_name(), get_permalink( $product->get_id() ), $product->get_sku(), html_entity_decode( wp_strip_all_tags( wc_price( $product->get_price() ) ) ) ),
            $s['message']
        );

        if ( 'whatsapp' === $channel ) {
            $num = preg_replace( '/[^0-9]/', '', $s['whatsapp_number'] );
            return $num ? 'https://wa.me/' . $num . '?text=' . rawurlencode( $msg ) : '';
        }
        if ( 'email' === $channel ) {
            $email = sanitize_email( $s['email_address'] );
            return $email ? 'mailto:' . $email . '?subject=' . rawurlencode( sprintf( __( 'Question about %s', 'wsb-pro' ), $product->get_name() ) ) . '&body=' . rawurlencode( $msg ) : '';
        }
        return $s['link_url'] ?? '';
    }

    private function check_availability( $s ) {
        $now  = current_time( 'H:i' );
        $from = $s['avail_from'] ?? '09:00';
        $to   = $s['avail_to'] ?? '18:00';
        return $now >= $from && $now <= $to;
    }
}
