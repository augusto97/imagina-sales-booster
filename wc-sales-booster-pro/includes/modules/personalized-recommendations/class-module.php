<?php
/**
 * Personalized Recommendations Module
 *
 * Shows "For You" product recommendations based on browsing history
 * stored in cookies. Falls back to popular or recent products.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Personalized_Recommendations {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'personalized_recommendations';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'count'    => 4,
        'title'    => 'Recommended for You',
        'source'   => 'browsing_history', // browsing_history | same_category | similar_tags
        'fallback' => 'popular',          // popular | recent
        'columns'  => 4,
        'colors'   => array(
            'title_color'  => '#111827',
            'background'   => '#ffffff',
            'card_bg'      => '#ffffff',
            'card_border'  => '#e5e7eb',
            'price_color'  => '#111827',
            'button_bg'    => '#4F46E5',
            'button_text'  => '#ffffff',
        ),
    );

    /**
     * Render the personalized recommendations on the frontend.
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

        $count    = absint( $config['count'] );
        $products = $this->get_recommendations( $product, $config );

        if ( empty( $products ) ) {
            return;
        }

        $inline_style = sprintf(
            '--wsb-pr-title:%s;--wsb-pr-bg:%s;--wsb-pr-card-bg:%s;--wsb-pr-card-border:%s;--wsb-pr-price:%s;--wsb-pr-btn-bg:%s;--wsb-pr-btn-text:%s;--wsb-pr-columns:%d;',
            esc_attr( $colors['title_color'] ),
            esc_attr( $colors['background'] ),
            esc_attr( $colors['card_bg'] ),
            esc_attr( $colors['card_border'] ),
            esc_attr( $colors['price_color'] ),
            esc_attr( $colors['button_bg'] ),
            esc_attr( $colors['button_text'] ),
            min( 6, max( 2, absint( $config['columns'] ) ) )
        );

        // Track browsing history for future recommendations.
        $history_data = wp_json_encode( array(
            'productId'  => $product->get_id(),
            'categories' => $product->get_category_ids(),
        ) );

        ?>
        <div class="wsb-recommendations"
             data-wsb-module="personalized_recommendations"
             data-wsb-recommendations
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-wsb-history="<?php echo esc_attr( $history_data ); ?>"
             style="<?php echo $inline_style; ?>"
             aria-label="<?php esc_attr_e( 'Personalized product recommendations', 'wsb-pro' ); ?>">

            <?php if ( ! empty( $config['title'] ) ) : ?>
            <h3 class="wsb-recommendations__title">
                <?php echo esc_html( $config['title'] ); ?>
            </h3>
            <?php endif; ?>

            <div class="wsb-recommendations__grid">
                <?php foreach ( $products as $rec_product ) : ?>
                    <?php $this->render_card( $rec_product ); ?>
                <?php endforeach; ?>
            </div>
        </div>
        <?php
    }

    /**
     * Render a single product recommendation card.
     *
     * @param WC_Product $product The recommended product.
     */
    private function render_card( $product ) {
        $permalink = $product->get_permalink();
        $image     = $product->get_image( 'woocommerce_thumbnail', array(
            'class'   => 'wsb-recommendations__image',
            'loading' => 'lazy',
        ) );

        ?>
        <div class="wsb-recommendations__card"
             data-product-id="<?php echo esc_attr( $product->get_id() ); ?>">

            <a href="<?php echo esc_url( $permalink ); ?>" class="wsb-recommendations__link">
                <div class="wsb-recommendations__image-wrap">
                    <?php echo $image; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WC image output ?>
                </div>

                <div class="wsb-recommendations__info">
                    <h4 class="wsb-recommendations__name">
                        <?php echo esc_html( $product->get_name() ); ?>
                    </h4>

                    <span class="wsb-recommendations__price">
                        <?php echo $product->get_price_html(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- WC price HTML ?>
                    </span>
                </div>
            </a>

            <?php if ( $product->is_purchasable() && $product->is_in_stock() ) : ?>
            <button class="wsb-recommendations__button"
                    data-wsb-add-to-cart="<?php echo esc_attr( $product->get_id() ); ?>"
                    aria-label="<?php echo esc_attr( sprintf( __( 'Add %s to cart', 'wsb-pro' ), $product->get_name() ) ); ?>">
                <?php esc_html_e( 'Add to Cart', 'wsb-pro' ); ?>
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
        $config = wp_parse_args(
            get_option( 'wsb_module_personalized_recommendations', array() ),
            $this->defaults
        );

        $recommendations = $this->get_recommendations( $product, $config );
        $ids             = array();

        foreach ( $recommendations as $rec ) {
            $ids[] = $rec->get_id();
        }

        return array(
            'product_ids' => $ids,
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
     * Get recommended products based on the configured source.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @return WC_Product[] Array of recommended products.
     */
    private function get_recommendations( $product, $config ) {
        $count      = absint( $config['count'] );
        $exclude_id = $product->get_id();

        switch ( $config['source'] ) {
            case 'browsing_history':
                $products = $this->get_from_browsing_history( $exclude_id, $count );
                break;
            case 'same_category':
                $products = $this->get_from_same_category( $product, $count );
                break;
            case 'similar_tags':
                $products = $this->get_from_similar_tags( $product, $count );
                break;
            default:
                $products = array();
                break;
        }

        // If not enough products, use fallback.
        if ( count( $products ) < $count ) {
            $existing_ids = array( $exclude_id );
            foreach ( $products as $p ) {
                $existing_ids[] = $p->get_id();
            }

            $fallback_products = $this->get_fallback( $config['fallback'], $existing_ids, $count - count( $products ) );
            $products          = array_merge( $products, $fallback_products );
        }

        return array_slice( $products, 0, $count );
    }

    /**
     * Get products from browsing history (category IDs stored in cookie).
     *
     * @param int $exclude_id Current product ID to exclude.
     * @param int $count      Number of products to fetch.
     * @return WC_Product[]
     */
    private function get_from_browsing_history( $exclude_id, $count ) {
        $category_ids = $this->get_browsing_categories();

        if ( empty( $category_ids ) ) {
            return array();
        }

        $args = array(
            'status'   => 'publish',
            'limit'    => $count,
            'exclude'  => array( $exclude_id ),
            'category' => $category_ids,
            'orderby'  => 'popularity',
            'order'    => 'DESC',
        );

        return wc_get_products( $args );
    }

    /**
     * Get products from the same category.
     *
     * @param WC_Product $product The current product.
     * @param int        $count   Number of products.
     * @return WC_Product[]
     */
    private function get_from_same_category( $product, $count ) {
        $category_ids = $product->get_category_ids();

        if ( empty( $category_ids ) ) {
            return array();
        }

        $args = array(
            'status'   => 'publish',
            'limit'    => $count,
            'exclude'  => array( $product->get_id() ),
            'category' => $category_ids,
            'orderby'  => 'popularity',
            'order'    => 'DESC',
        );

        return wc_get_products( $args );
    }

    /**
     * Get products with similar tags.
     *
     * @param WC_Product $product The current product.
     * @param int        $count   Number of products.
     * @return WC_Product[]
     */
    private function get_from_similar_tags( $product, $count ) {
        $tag_ids = $product->get_tag_ids();

        if ( empty( $tag_ids ) ) {
            return array();
        }

        $args = array(
            'status'  => 'publish',
            'limit'   => $count,
            'exclude' => array( $product->get_id() ),
            'tag'     => $tag_ids,
            'orderby' => 'popularity',
            'order'   => 'DESC',
        );

        return wc_get_products( $args );
    }

    /**
     * Get fallback products (popular or recent).
     *
     * @param string $type        Fallback type: popular or recent.
     * @param array  $exclude_ids Product IDs to exclude.
     * @param int    $count       Number of products.
     * @return WC_Product[]
     */
    private function get_fallback( $type, $exclude_ids, $count ) {
        if ( $count <= 0 ) {
            return array();
        }

        $args = array(
            'status'  => 'publish',
            'limit'   => $count,
            'exclude' => $exclude_ids,
        );

        if ( 'popular' === $type ) {
            $args['orderby'] = 'popularity';
            $args['order']   = 'DESC';
        } else {
            $args['orderby'] = 'date';
            $args['order']   = 'DESC';
        }

        return wc_get_products( $args );
    }

    /**
     * Get browsing history category IDs from cookie.
     *
     * @return array Category IDs.
     */
    private function get_browsing_categories() {
        if ( ! isset( $_COOKIE['wsb_browsing_cats'] ) ) {
            return array();
        }

        $raw = sanitize_text_field( wp_unslash( $_COOKIE['wsb_browsing_cats'] ) );
        $ids = json_decode( $raw, true );

        if ( ! is_array( $ids ) ) {
            return array();
        }

        return array_map( 'absint', array_slice( $ids, 0, 20 ) );
    }
}
