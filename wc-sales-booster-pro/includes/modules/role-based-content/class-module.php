<?php
/**
 * Role-Based Content Module
 *
 * Shows different content blocks depending on the current user's role.
 * Supports guest, customer, subscriber, wholesale, and any custom role.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Role_Based_Content {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'role_based_content';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'blocks' => array(
            array(
                'role'    => 'guest',
                'content' => 'Register for 10% off your first order!',
                'display' => 'banner', // banner | inline | badge
            ),
            array(
                'role'    => 'customer',
                'content' => 'Welcome back! Enjoy your exclusive member pricing.',
                'display' => 'banner',
            ),
        ),
        'colors' => array(
            'background' => '#f0fdf4',
            'text'       => '#166534',
            'accent'     => '#22c55e',
            'border'     => '#22c55e',
        ),
    );

    /**
     * Render the role-based content block on the frontend.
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

        $current_role = $this->get_current_role();
        $block        = $this->find_matching_block( $config['blocks'], $current_role );

        if ( ! $block ) {
            return;
        }

        $display = isset( $block['display'] ) ? $block['display'] : 'banner';
        $content = isset( $block['content'] ) ? $block['content'] : '';

        if ( empty( $content ) ) {
            return;
        }

        // Replace merge tags.
        $content = $this->replace_merge_tags( $content, $product );

        $inline_style = sprintf(
            '--wsb-rbc-bg:%s;--wsb-rbc-text:%s;--wsb-rbc-accent:%s;--wsb-rbc-border:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['accent'] ),
            esc_attr( $colors['border'] )
        );

        $display_class = 'wsb-role-content--' . sanitize_html_class( $display );

        ?>
        <div class="wsb-role-content <?php echo esc_attr( $display_class ); ?>"
             data-wsb-module="role_based_content"
             data-wsb-role-content
             data-role="<?php echo esc_attr( $current_role ); ?>"
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             style="<?php echo $inline_style; ?>"
             role="status"
             aria-label="<?php esc_attr_e( 'Personalized message', 'wsb-pro' ); ?>">

            <?php if ( 'badge' === $display ) : ?>
                <span class="wsb-role-content__badge">
                    <?php echo esc_html( $content ); ?>
                </span>
            <?php else : ?>
                <span class="wsb-role-content__icon" aria-hidden="true">
                    <?php $this->render_icon( $current_role ); ?>
                </span>
                <span class="wsb-role-content__text">
                    <?php echo esc_html( $content ); ?>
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
        return array(
            'role' => $this->get_current_role(),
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
     * Get the current user's role for matching.
     *
     * @return string Role slug or 'guest'.
     */
    private function get_current_role() {
        if ( ! is_user_logged_in() ) {
            return 'guest';
        }

        $user  = wp_get_current_user();
        $roles = $user->roles;

        if ( empty( $roles ) ) {
            return 'subscriber';
        }

        // Return the first role (primary role).
        return reset( $roles );
    }

    /**
     * Find the matching content block for the given role.
     *
     * @param array  $blocks Array of content blocks.
     * @param string $role   Current user role.
     * @return array|null Matching block or null.
     */
    private function find_matching_block( $blocks, $role ) {
        if ( ! is_array( $blocks ) ) {
            return null;
        }

        foreach ( $blocks as $block ) {
            if ( ! isset( $block['role'] ) ) {
                continue;
            }

            if ( $block['role'] === $role ) {
                return $block;
            }
        }

        return null;
    }

    /**
     * Replace merge tags in content.
     *
     * @param string     $content The content string.
     * @param WC_Product $product The current product.
     * @return string
     */
    private function replace_merge_tags( $content, $product ) {
        $user = wp_get_current_user();

        $replacements = array(
            '{product_name}'  => $product->get_name(),
            '{product_price}' => wp_strip_all_tags( wc_price( $product->get_price() ) ),
            '{user_name}'     => $user->exists() ? $user->display_name : __( 'Guest', 'wsb-pro' ),
            '{first_name}'    => $user->exists() ? $user->first_name : '',
        );

        return str_replace( array_keys( $replacements ), array_values( $replacements ), $content );
    }

    /**
     * Render the icon for a given role.
     *
     * @param string $role User role.
     */
    private function render_icon( $role ) {
        switch ( $role ) {
            case 'guest':
                echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>';
                break;
            case 'wholesale':
                echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="7" width="20" height="14" rx="2" ry="2"/><path d="M16 7V5a4 4 0 0 0-8 0v2"/></svg>';
                break;
            default:
                // Default icon for customer, subscriber, etc.
                echo '<svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg>';
                break;
        }
    }
}
