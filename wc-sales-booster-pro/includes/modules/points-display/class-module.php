<?php
/**
 * Points Display Module
 *
 * Shows loyalty points earned with purchase and optional balance/redemption
 * for logged-in users. Integrates with WooCommerce Points & Rewards,
 * YITH Points, WooRewards, and myCred.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Points_Display {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'points_display';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'points_per_dollar' => 10,
        'point_value'       => 0.01,
        'message'           => 'Earn {points} points ({value} value)',
        'balance_message'   => 'You have {balance} points. Redeem up to {redeem_value}.',
        'show_balance'      => true,
        'show_progress'     => false,
        'progress_target'   => 1000,
        'progress_label'    => 'Next reward at {target} points',
        'icon'              => 'star',
        'integration'       => 'built_in',
        'colors'            => array(
            'background'   => '#FFFBEB',
            'border'       => '#FDE68A',
            'text'         => '#92400E',
            'accent'       => '#F59E0B',
            'progress_bg'  => '#FDE68A',
            'progress_fill' => '#F59E0B',
        ),
    );

    /**
     * Render the points display on the frontend.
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

        $product_id = $product->get_id();
        $price      = (float) $product->get_price();

        if ( $price <= 0 ) {
            return;
        }

        $points_data = $this->calculate_points( $price, $config );
        $balance     = null;

        if ( $config['show_balance'] && is_user_logged_in() ) {
            $balance = $this->get_user_balance( get_current_user_id(), $config );
        }

        $earn_message = $this->build_message( $config['message'], array(
            '{points}' => number_format_i18n( $points_data['points'] ),
            '{value}'  => wc_price( $points_data['value'] ),
        ) );

        $inline_style = sprintf(
            '--wsb-pd-bg:%s;--wsb-pd-border:%s;--wsb-pd-text:%s;--wsb-pd-accent:%s;--wsb-pd-progress-bg:%s;--wsb-pd-progress-fill:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['accent'] ),
            esc_attr( $colors['progress_bg'] ),
            esc_attr( $colors['progress_fill'] )
        );

        ?>
        <div class="wsb-points-display"
             data-wsb-module="points_display"
             data-wsb-points-display
             data-product-id="<?php echo esc_attr( $product_id ); ?>"
             data-points-per-dollar="<?php echo esc_attr( $config['points_per_dollar'] ); ?>"
             data-point-value="<?php echo esc_attr( $config['point_value'] ); ?>"
             style="<?php echo $inline_style; ?>"
             role="region"
             aria-label="<?php esc_attr_e( 'Loyalty points', 'wsb-pro' ); ?>">

            <div class="wsb-points-display__earn">
                <span class="wsb-points-display__icon" aria-hidden="true">
                    <?php echo $this->render_icon( $config['icon'] ); ?>
                </span>
                <span class="wsb-points-display__message">
                    <?php echo wp_kses_post( $earn_message ); ?>
                </span>
            </div>

            <?php if ( null !== $balance ) : ?>
                <?php
                $redeem_value = wc_price( $balance * (float) $config['point_value'] );
                $balance_msg  = $this->build_message( $config['balance_message'], array(
                    '{balance}'      => number_format_i18n( $balance ),
                    '{redeem_value}' => $redeem_value,
                ) );
                ?>
                <div class="wsb-points-display__balance">
                    <?php echo wp_kses_post( $balance_msg ); ?>
                </div>
            <?php endif; ?>

            <?php if ( $config['show_progress'] && null !== $balance ) : ?>
                <?php
                $target   = absint( $config['progress_target'] );
                $progress = $target > 0 ? min( 100, round( ( $balance / $target ) * 100 ) ) : 0;
                $label    = str_replace( '{target}', number_format_i18n( $target ), $config['progress_label'] );
                ?>
                <div class="wsb-points-display__progress">
                    <div class="wsb-points-display__progress-bar">
                        <div class="wsb-points-display__progress-fill"
                             style="width:<?php echo esc_attr( $progress ); ?>%"
                             role="progressbar"
                             aria-valuenow="<?php echo esc_attr( $balance ); ?>"
                             aria-valuemin="0"
                             aria-valuemax="<?php echo esc_attr( $target ); ?>">
                        </div>
                    </div>
                    <span class="wsb-points-display__progress-label">
                        <?php echo esc_html( $label ); ?>
                    </span>
                </div>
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
        $price = (float) $product->get_price();
        return array(
            'price'  => $price,
            'points' => round( $price * 10 ),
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
     * Calculate points earned for a given price.
     *
     * @param float $price  Product price.
     * @param array $config Module configuration.
     * @return array Points data with 'points' and 'value'.
     */
    private function calculate_points( $price, $config ) {
        $integration = $config['integration'];

        // Try external integrations first.
        if ( 'wc_points_rewards' === $integration ) {
            $points = $this->get_wc_points_rewards_points( $price );
            if ( null !== $points ) {
                return array(
                    'points' => $points,
                    'value'  => $points * (float) $config['point_value'],
                );
            }
        }

        if ( 'yith' === $integration ) {
            $points = $this->get_yith_points( $price );
            if ( null !== $points ) {
                return array(
                    'points' => $points,
                    'value'  => $points * (float) $config['point_value'],
                );
            }
        }

        if ( 'mycred' === $integration ) {
            $points = $this->get_mycred_points( $price );
            if ( null !== $points ) {
                return array(
                    'points' => $points,
                    'value'  => $points * (float) $config['point_value'],
                );
            }
        }

        // Built-in calculation.
        $points_per_dollar = (float) $config['points_per_dollar'];
        $point_value       = (float) $config['point_value'];
        $points            = round( $price * $points_per_dollar );

        return array(
            'points' => $points,
            'value'  => $points * $point_value,
        );
    }

    /**
     * Get user's current point balance.
     *
     * @param int   $user_id User ID.
     * @param array $config  Module configuration.
     * @return int|null Point balance or null.
     */
    private function get_user_balance( $user_id, $config ) {
        $integration = $config['integration'];

        if ( 'wc_points_rewards' === $integration && class_exists( 'WC_Points_Rewards_Manager' ) ) {
            return (int) WC_Points_Rewards_Manager::get_users_points( $user_id );
        }

        if ( 'yith' === $integration && function_exists( 'YITH_WC_Points_Rewards' ) ) {
            $points_obj = YITH_WC_Points_Rewards()->get_points_manager();
            if ( method_exists( $points_obj, 'get_user_points' ) ) {
                return (int) $points_obj->get_user_points( $user_id );
            }
        }

        if ( 'mycred' === $integration && function_exists( 'mycred_get_users_balance' ) ) {
            return (int) mycred_get_users_balance( $user_id );
        }

        // Built-in: use user meta.
        $balance = get_user_meta( $user_id, '_wsb_loyalty_points', true );

        return $balance ? (int) $balance : 0;
    }

    /**
     * Get points from WooCommerce Points & Rewards plugin.
     *
     * @param float $price Product price.
     * @return int|null Points or null if plugin not active.
     */
    private function get_wc_points_rewards_points( $price ) {
        if ( ! class_exists( 'WC_Points_Rewards_Manager' ) ) {
            return null;
        }

        return (int) WC_Points_Rewards_Manager::calculate_points( $price );
    }

    /**
     * Get points from YITH WooCommerce Points and Rewards.
     *
     * @param float $price Product price.
     * @return int|null Points or null if plugin not active.
     */
    private function get_yith_points( $price ) {
        if ( ! function_exists( 'YITH_WC_Points_Rewards' ) ) {
            return null;
        }

        return (int) apply_filters( 'ywpar_calculate_points', round( $price ), $price );
    }

    /**
     * Get points from myCred.
     *
     * @param float $price Product price.
     * @return int|null Points or null if plugin not active.
     */
    private function get_mycred_points( $price ) {
        if ( ! function_exists( 'mycred' ) ) {
            return null;
        }

        return (int) apply_filters( 'mycred_woo_reward', round( $price ), $price );
    }

    /**
     * Build a message string with merge tag replacements.
     *
     * @param string $template Template with merge tags.
     * @param array  $tags     Associative array of tag => replacement.
     * @return string Formatted message.
     */
    private function build_message( $template, $tags ) {
        return str_replace( array_keys( $tags ), array_values( $tags ), $template );
    }

    /**
     * Render the points icon.
     *
     * @param string $icon Icon type.
     * @return string SVG markup.
     */
    private function render_icon( $icon ) {
        switch ( $icon ) {
            case 'coin':
                return '<svg width="18" height="18" viewBox="0 0 18 18" fill="none"><circle cx="9" cy="9" r="8" stroke="currentColor" stroke-width="1.5"/><text x="9" y="12" text-anchor="middle" font-size="10" font-weight="bold" fill="currentColor">$</text></svg>';
            case 'gift':
                return '<svg width="18" height="18" viewBox="0 0 18 18" fill="none"><rect x="2" y="8" width="14" height="8" rx="1" stroke="currentColor" stroke-width="1.5"/><rect x="1" y="5" width="16" height="3" rx="1" stroke="currentColor" stroke-width="1.5"/><line x1="9" y1="5" x2="9" y2="16" stroke="currentColor" stroke-width="1.5"/><path d="M9 5C9 3 7 1 5 2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/><path d="M9 5C9 3 11 1 13 2" stroke="currentColor" stroke-width="1.5" stroke-linecap="round"/></svg>';
            default: // star
                return '<svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M9 1.5L11.3 6.2L16.5 6.9L12.7 10.6L13.6 15.8L9 13.3L4.4 15.8L5.3 10.6L1.5 6.9L6.7 6.2L9 1.5Z" fill="currentColor"/></svg>';
        }
    }
}
