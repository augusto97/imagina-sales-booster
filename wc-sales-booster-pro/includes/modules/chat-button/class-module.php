<?php
/**
 * Chat Button Module
 *
 * Contact button with pre-filled message. Supports WhatsApp, email, and
 * external links. Shows availability indicator based on configured hours.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Chat_Button {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'chat_button';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'channel'           => 'whatsapp',       // whatsapp | email | link
        'whatsapp_number'   => '',
        'email_address'     => '',
        'link_url'          => '',
        'button_text'       => 'Ask about this product',
        'message_template'  => 'Hi, I have a question about {product_name} ({product_url})',
        'icon'              => 'chat',            // chat | whatsapp | email
        'display'           => 'inline',          // inline | floating
        'response_time'     => '',
        'availability_hours' => array(
            'enabled' => false,
            'from'    => '09:00',
            'to'      => '18:00',
            'days'    => array( 1, 2, 3, 4, 5 ), // Mon-Fri
            'timezone' => '',
        ),
        'colors'            => array(
            'background'  => '#25D366',
            'text'        => '#ffffff',
            'hover'       => '#1DA851',
            'online'      => '#10B981',
            'offline'     => '#9CA3AF',
        ),
    );

    /**
     * Icon SVG markup indexed by name.
     *
     * @var array
     */
    private static $icons = array(
        'chat'     => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/></svg>',
        'whatsapp' => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="currentColor"><path d="M17.472 14.382c-.297-.149-1.758-.867-2.03-.967-.273-.099-.471-.148-.67.15-.197.297-.767.966-.94 1.164-.173.199-.347.223-.644.075-.297-.15-1.255-.463-2.39-1.475-.883-.788-1.48-1.761-1.653-2.059-.173-.297-.018-.458.13-.606.134-.133.298-.347.446-.52.149-.174.198-.298.298-.497.099-.198.05-.371-.025-.52-.075-.149-.669-1.612-.916-2.207-.242-.579-.487-.5-.669-.51-.173-.008-.371-.01-.57-.01-.198 0-.52.074-.792.372-.272.297-1.04 1.016-1.04 2.479 0 1.462 1.065 2.875 1.213 3.074.149.198 2.096 3.2 5.077 4.487.709.306 1.262.489 1.694.625.712.227 1.36.195 1.871.118.571-.085 1.758-.719 2.006-1.413.248-.694.248-1.289.173-1.413-.074-.124-.272-.198-.57-.347m-5.421 7.403h-.004a9.87 9.87 0 0 1-5.031-1.378l-.361-.214-3.741.982.998-3.648-.235-.374a9.86 9.86 0 0 1-1.51-5.26c.001-5.45 4.436-9.884 9.888-9.884 2.64 0 5.122 1.03 6.988 2.898a9.825 9.825 0 0 1 2.893 6.994c-.003 5.45-4.437 9.884-9.885 9.884m8.413-18.297A11.815 11.815 0 0 0 12.05 0C5.495 0 .16 5.335.157 11.892c0 2.096.547 4.142 1.588 5.945L.057 24l6.305-1.654a11.882 11.882 0 0 0 5.683 1.448h.005c6.554 0 11.89-5.335 11.893-11.893a11.821 11.821 0 0 0-3.48-8.413z"/></svg>',
        'email'    => '<svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16c1.1 0 2 .9 2 2v12c0 1.1-.9 2-2 2H4c-1.1 0-2-.9-2-2V6c0-1.1.9-2 2-2z"/><polyline points="22,6 12,13 2,6"/></svg>',
    );

    /**
     * Render the chat button on the frontend.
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

        $availability = wp_parse_args(
            isset( $config['availability_hours'] ) ? $config['availability_hours'] : array(),
            $this->defaults['availability_hours']
        );

        $channel = in_array( $config['channel'], array( 'whatsapp', 'email', 'link' ), true )
            ? $config['channel']
            : 'whatsapp';

        $href = $this->build_href( $channel, $product, $config );
        if ( empty( $href ) ) {
            return;
        }

        $icon_name = ! empty( $config['icon'] ) && isset( self::$icons[ $config['icon'] ] )
            ? $config['icon']
            : 'chat';

        $display = in_array( $config['display'], array( 'inline', 'floating' ), true )
            ? $config['display']
            : 'inline';

        $is_available = $this->check_availability( $availability );

        $inline_style = sprintf(
            '--wsb-cb-bg:%s;--wsb-cb-text:%s;--wsb-cb-hover:%s;--wsb-cb-online:%s;--wsb-cb-offline:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['hover'] ),
            esc_attr( $colors['online'] ),
            esc_attr( $colors['offline'] )
        );

        // Pass availability data to JS for real-time updates.
        $availability_json = '';
        if ( $availability['enabled'] ) {
            $availability_json = wp_json_encode( array(
                'from' => $availability['from'],
                'to'   => $availability['to'],
                'days' => $availability['days'],
            ) );
        }

        $wrapper_class  = 'wsb-chat-button';
        $wrapper_class .= ' wsb-chat-button--' . esc_attr( $display );
        $wrapper_class .= ' wsb-chat-button--' . esc_attr( $channel );

        ?>
        <div class="<?php echo esc_attr( $wrapper_class ); ?>"
             data-wsb-module="chat_button"
             data-wsb-chat-button
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>"
             <?php if ( $availability_json ) : ?>
                 data-wsb-cb-availability="<?php echo esc_attr( $availability_json ); ?>"
             <?php endif; ?>
             style="<?php echo $inline_style; ?>">

            <a class="wsb-chat-button__link"
               href="<?php echo esc_url( $href ); ?>"
               target="_blank"
               rel="noopener noreferrer"
               role="button"
               aria-label="<?php echo esc_attr( $config['button_text'] ); ?>">

                <span class="wsb-chat-button__icon" aria-hidden="true">
                    <?php
                    // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Hardcoded SVG.
                    echo self::$icons[ $icon_name ];
                    ?>
                </span>

                <span class="wsb-chat-button__text">
                    <?php echo esc_html( $config['button_text'] ); ?>
                </span>

                <?php if ( $availability['enabled'] ) : ?>
                    <span class="wsb-chat-button__status wsb-chat-button__status--<?php echo $is_available ? 'online' : 'offline'; ?>"
                          data-wsb-cb-status
                          aria-label="<?php echo $is_available ? esc_attr__( 'Online', 'wsb-pro' ) : esc_attr__( 'Offline', 'wsb-pro' ); ?>">
                    </span>
                <?php endif; ?>
            </a>

            <?php if ( ! empty( $config['response_time'] ) ) : ?>
                <span class="wsb-chat-button__response-time">
                    <?php echo esc_html( $config['response_time'] ); ?>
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
        $config = get_option( 'wsb_module_chat_button', array() );
        $config = wp_parse_args( $config, $this->defaults );

        $availability = wp_parse_args(
            isset( $config['availability_hours'] ) ? $config['availability_hours'] : array(),
            $this->defaults['availability_hours']
        );

        return array(
            'available' => $this->check_availability( $availability ),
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
     * Build the link href based on channel type.
     *
     * @param string     $channel The communication channel.
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @return string The generated URL.
     */
    private function build_href( $channel, $product, $config ) {
        $message = $this->replace_merge_tags( $config['message_template'], $product );

        switch ( $channel ) {
            case 'whatsapp':
                $number = preg_replace( '/[^0-9]/', '', $config['whatsapp_number'] );
                if ( empty( $number ) ) {
                    return '';
                }
                return 'https://wa.me/' . $number . '?text=' . rawurlencode( $message );

            case 'email':
                $email = sanitize_email( $config['email_address'] );
                if ( empty( $email ) ) {
                    return '';
                }
                $subject = sprintf(
                    /* translators: %s: product name */
                    __( 'Question about %s', 'wsb-pro' ),
                    $product->get_name()
                );
                return 'mailto:' . $email . '?subject=' . rawurlencode( $subject ) . '&body=' . rawurlencode( $message );

            case 'link':
                return ! empty( $config['link_url'] ) ? $config['link_url'] : '';

            default:
                return '';
        }
    }

    /**
     * Replace merge tags in a message template.
     *
     * @param string     $template The message template.
     * @param WC_Product $product  The current product.
     * @return string Message with tags replaced.
     */
    private function replace_merge_tags( $template, $product ) {
        $replacements = array(
            '{product_name}' => $product->get_name(),
            '{product_url}'  => get_permalink( $product->get_id() ),
            '{product_sku}'  => $product->get_sku(),
            '{product_price}' => strip_tags( wc_price( $product->get_price() ) ),
        );

        return str_replace(
            array_keys( $replacements ),
            array_values( $replacements ),
            $template
        );
    }

    /**
     * Check if the chat is currently available based on configured hours.
     *
     * @param array $availability Availability configuration.
     * @return bool True if currently within available hours.
     */
    private function check_availability( $availability ) {
        if ( empty( $availability['enabled'] ) ) {
            return true; // No schedule = always available.
        }

        $tz_string = ! empty( $availability['timezone'] )
            ? $availability['timezone']
            : wp_timezone_string();

        try {
            $tz  = new \DateTimeZone( $tz_string );
            $now = new \DateTime( 'now', $tz );
        } catch ( \Exception $e ) {
            return true;
        }

        // Check day of week (1=Mon, 7=Sun).
        $day = (int) $now->format( 'N' );
        $allowed_days = isset( $availability['days'] ) ? (array) $availability['days'] : array( 1, 2, 3, 4, 5 );
        if ( ! in_array( $day, $allowed_days, true ) ) {
            return false;
        }

        // Check time range.
        $from = $availability['from'];
        $to   = $availability['to'];

        if ( empty( $from ) || empty( $to ) ) {
            return true;
        }

        $current_time = $now->format( 'H:i' );
        return ( $current_time >= $from && $current_time <= $to );
    }
}
