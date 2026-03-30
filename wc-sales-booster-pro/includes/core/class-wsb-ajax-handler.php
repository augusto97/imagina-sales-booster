<?php
/**
 * Single consolidated AJAX endpoint for all frontend dynamic data.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Ajax_Handler {

    /** @var WSB_Module_Manager */
    private $module_manager;

    public function __construct( WSB_Module_Manager $module_manager ) {
        $this->module_manager = $module_manager;
    }

    /**
     * Register AJAX hooks.
     */
    public function init(): void {
        add_action( 'wp_ajax_wsb_dynamic_data', array( $this, 'handle_dynamic_data' ) );
        add_action( 'wp_ajax_nopriv_wsb_dynamic_data', array( $this, 'handle_dynamic_data' ) );
        add_action( 'wp_ajax_wsb_load_more_recs', array( $this, 'handle_load_more_recs' ) );
        add_action( 'wp_ajax_nopriv_wsb_load_more_recs', array( $this, 'handle_load_more_recs' ) );
    }

    /**
     * Handle the consolidated AJAX endpoint.
     */
    public function handle_dynamic_data(): void {
        check_ajax_referer( 'wsb_frontend', 'nonce' );

        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $modules    = isset( $_POST['modules'] ) ? array_map( 'sanitize_text_field', (array) $_POST['modules'] ) : array();

        if ( ! $product_id || empty( $modules ) ) {
            wp_send_json_error( array( 'message' => __( 'Invalid request.', 'wsb-pro' ) ) );
        }

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error( array( 'message' => __( 'Product not found.', 'wsb-pro' ) ) );
        }

        $response = array();

        foreach ( $modules as $module_id ) {
            $module = $this->module_manager->get_module( $module_id );
            if ( $module && method_exists( $module, 'get_ajax_data' ) ) {
                $response[ $module_id ] = $module->get_ajax_data( $product );
            }
        }

        wp_send_json_success( $response );
    }

    /**
     * Handle AJAX load more recommendations.
     * Returns rendered HTML cards for the next batch.
     */
    public function handle_load_more_recs(): void {
        // No nonce check needed — public data, read-only, no side effects.
        $product_id = isset( $_POST['product_id'] ) ? absint( $_POST['product_id'] ) : 0;
        $exclude    = isset( $_POST['exclude'] ) ? array_map( 'absint', (array) $_POST['exclude'] ) : array();
        $per_load   = isset( $_POST['per_load'] ) ? min( 12, absint( $_POST['per_load'] ) ) : 6;
        $source     = isset( $_POST['source'] ) ? sanitize_text_field( $_POST['source'] ) : 'mixed';
        $fallback   = isset( $_POST['fallback'] ) ? sanitize_text_field( $_POST['fallback'] ) : 'popular';

        // Settings passed from frontend.
        $show_price    = ! empty( $_POST['show_price'] );
        $show_rating   = ! empty( $_POST['show_rating'] );
        $show_sold     = ! empty( $_POST['show_sold'] );
        $sold_text     = isset( $_POST['sold_text'] ) ? sanitize_text_field( $_POST['sold_text'] ) : '{count} sold';
        $show_shipping = ! empty( $_POST['show_shipping'] );
        $shipping_text = isset( $_POST['shipping_text'] ) ? sanitize_text_field( $_POST['shipping_text'] ) : '';
        $show_button   = ! empty( $_POST['show_button'] );
        $button_text   = isset( $_POST['button_text'] ) ? sanitize_text_field( $_POST['button_text'] ) : __( 'Add to Cart', 'wsb-pro' );

        $product = wc_get_product( $product_id );
        if ( ! $product ) {
            wp_send_json_error();
        }

        // Query products excluding already shown ones.
        $args = array(
            'status'  => 'publish',
            'limit'   => $per_load,
            'exclude' => $exclude,
            'orderby' => 'popularity',
            'order'   => 'DESC',
        );

        if ( 'mixed' === $source || 'same_category' === $source ) {
            $args['category'] = $product->get_category_ids();
        }
        if ( 'mixed' === $source || 'similar_tags' === $source ) {
            $args['tag'] = $product->get_tag_ids();
        }

        $products = wc_get_products( $args );

        // Fallback if not enough.
        if ( count( $products ) < $per_load ) {
            $remaining = $per_load - count( $products );
            $all_exclude = $exclude;
            foreach ( $products as $p ) $all_exclude[] = $p->get_id();
            $fb = wc_get_products( array(
                'status'  => 'publish',
                'limit'   => $remaining,
                'exclude' => $all_exclude,
                'orderby' => 'popular' === $fallback ? 'popularity' : 'date',
                'order'   => 'DESC',
            ) );
            $products = array_merge( $products, $fb );
        }

        if ( empty( $products ) ) {
            wp_send_json_success( array( 'html' => '', 'ids' => array() ) );
        }

        // Render HTML cards.
        ob_start();
        foreach ( $products as $rec ) {
            $sold_count   = (int) $rec->get_total_sales();
            $discount_pct = 0;
            if ( $rec->is_on_sale() ) {
                $regular = (float) $rec->get_regular_price();
                $sale    = (float) $rec->get_sale_price();
                if ( $regular > 0 && $sale > 0 ) {
                    $discount_pct = round( ( ( $regular - $sale ) / $regular ) * 100 );
                }
            }
            ?>
            <div class="wsb-recs__card" data-product-id="<?php echo esc_attr( $rec->get_id() ); ?>">
                <a href="<?php echo esc_url( $rec->get_permalink() ); ?>" class="wsb-recs__link">
                    <div class="wsb-recs__img">
                        <?php echo $rec->get_image( 'woocommerce_thumbnail', array( 'loading' => 'lazy' ) ); // phpcs:ignore ?>
                        <?php if ( $discount_pct > 0 ) : ?>
                            <span class="wsb-recs__badge">-<?php echo $discount_pct; ?>%</span>
                        <?php endif; ?>
                    </div>
                    <div class="wsb-recs__info">
                        <h4 class="wsb-recs__name"><?php echo esc_html( $rec->get_name() ); ?></h4>
                        <?php if ( $show_rating && $rec->get_review_count() > 0 ) : ?>
                            <span class="wsb-recs__rating">⭐ <?php echo esc_html( number_format( (float) $rec->get_average_rating(), 1 ) ); ?> <span class="wsb-recs__rating-count">(<?php echo $rec->get_review_count(); ?>)</span></span>
                        <?php endif; ?>
                        <?php if ( $show_price ) : ?>
                            <span class="wsb-recs__price"><?php echo $rec->get_price_html(); // phpcs:ignore ?></span>
                        <?php endif; ?>
                        <?php if ( $show_sold && $sold_count > 0 ) : ?>
                            <span class="wsb-recs__sold"><?php echo esc_html( str_replace( '{count}', number_format( $sold_count ), $sold_text ) ); ?></span>
                        <?php endif; ?>
                        <?php if ( $show_shipping && $shipping_text ) : ?>
                            <span class="wsb-recs__shipping"><?php echo esc_html( $shipping_text ); ?></span>
                        <?php endif; ?>
                    </div>
                </a>
                <?php if ( $show_button && $rec->is_purchasable() && $rec->is_in_stock() ) : ?>
                    <button class="wsb-recs__btn" data-wsb-add-to-cart="<?php echo esc_attr( $rec->get_id() ); ?>">
                        <?php echo esc_html( $button_text ); ?>
                    </button>
                <?php endif; ?>
            </div>
            <?php
        }
        $html = ob_get_clean();

        $new_ids = array_map( function( $p ) { return $p->get_id(); }, $products );

        wp_send_json_success( array(
            'html' => $html,
            'ids'  => $new_ids,
        ) );
    }
}
