<?php
/**
 * Offer Bar Module
 *
 * Fixed bar at top or bottom of viewport promoting an offer with text,
 * CTA button, optional inline countdown, and dismiss functionality.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Offer_Bar {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'offer_bar';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'position'      => 'top',            // top | bottom
        'text'          => 'Free shipping on orders over $50!',
        'cta_text'      => 'Shop Now',
        'cta_url'       => '#',
        'bg_color'      => '#4F46E5',
        'text_color'    => '#ffffff',
        'dismissible'   => true,
        'dismiss_hours' => 24,
        'animation'     => 'slide',          // slide | shake | pulse | none
    );

    /**
     * Render the offer bar on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $position      = in_array( $config['position'], array( 'top', 'bottom' ), true )
            ? $config['position']
            : 'top';
        $animation     = in_array( $config['animation'], array( 'slide', 'shake', 'pulse', 'none' ), true )
            ? $config['animation']
            : 'slide';
        $dismissible   = (bool) $config['dismissible'];
        $dismiss_hours = absint( $config['dismiss_hours'] );

        $inline_style = sprintf(
            '--wsb-ob-bg:%s;--wsb-ob-text:%s;',
            esc_attr( $config['bg_color'] ),
            esc_attr( $config['text_color'] )
        );

        $wrapper_class  = 'wsb-offer-bar';
        $wrapper_class .= ' wsb-offer-bar--' . esc_attr( $position );
        $wrapper_class .= ' wsb-offer-bar--anim-' . esc_attr( $animation );

        ?>
        <div class="<?php echo esc_attr( $wrapper_class ); ?>"
             data-wsb-module="offer_bar"
             data-wsb-offer-bar
             data-wsb-ob-position="<?php echo esc_attr( $position ); ?>"
             data-wsb-ob-dismiss-hours="<?php echo esc_attr( $dismiss_hours ); ?>"
             style="<?php echo $inline_style; ?>"
             role="complementary"
             aria-label="<?php esc_attr_e( 'Promotional offer', 'wsb-pro' ); ?>">

            <div class="wsb-offer-bar__inner">
                <span class="wsb-offer-bar__text">
                    <?php echo esc_html( $config['text'] ); ?>
                </span>

                <?php if ( ! empty( $config['cta_text'] ) && ! empty( $config['cta_url'] ) ) : ?>
                <a class="wsb-offer-bar__cta"
                   href="<?php echo esc_url( $config['cta_url'] ); ?>">
                    <?php echo esc_html( $config['cta_text'] ); ?>
                </a>
                <?php endif; ?>
            </div>

            <?php if ( $dismissible ) : ?>
            <button class="wsb-offer-bar__close"
                    data-wsb-ob-close
                    type="button"
                    aria-label="<?php esc_attr_e( 'Dismiss offer', 'wsb-pro' ); ?>">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true">
                    <path d="M19 6.41 17.59 5 12 10.59 6.41 5 5 6.41 10.59 12 5 17.59 6.41 19 12 13.41 17.59 19 19 17.59 13.41 12z"/>
                </svg>
            </button>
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
