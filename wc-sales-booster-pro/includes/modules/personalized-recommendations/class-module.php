<?php
/**
 * Personalized Recommendations Module
 *
 * Shows product recommendations based on browsing history, same category,
 * similar tags, or mixed (category + tags). Falls back to popular/recent.
 * Platform styles: Amazon carousel, Temu grid, AliExpress grid, MercadoLibre carousel.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Personalized_Recommendations {

    const MODULE_ID = 'personalized_recommendations';

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'title'          => __( 'Recommended for You', 'wsb-pro' ),
            'count'          => 6,
            'columns'        => 4,
            'source'         => 'mixed',
            'fallback'       => 'popular',
            'show_price'     => true,
            'show_button'    => true,
            'show_rating'    => false,
            'show_sold'      => false,
            'show_shipping'  => false,
            'button_text'    => __( 'Add to Cart', 'wsb-pro' ),
            'shipping_text'  => __( 'Free shipping', 'wsb-pro' ),
            'sold_text'      => __( '{count} sold', 'wsb-pro' ),
            'see_all_text'     => '',
            'see_all_url'      => '',
            'show_load_more'   => false,
            'load_more_text'   => __( 'Load more', 'wsb-pro' ),
            'load_more_count'  => 6,
            'margin_top'       => 24,
            'margin_bottom'    => 24,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'card',
            'bg_color'      => '#FFFFFF',
            'title_color'   => '#111827',
            'card_bg'       => '#FFFFFF',
            'card_border'   => '#E5E7EB',
            'price_color'   => '#111827',
            'button_bg'     => '#4F46E5',
            'button_text'   => '#FFFFFF',
            'border_radius' => '8',
        ) );

        $is_grid       = in_array( $d['style'], array( 'card', 'minimal', 'temu', 'aliexpress' ), true );
        $load_more     = $is_grid && ! empty( $s['show_load_more'] );

        // Only fetch the visible count — "load more" fetches via AJAX.
        $products = $this->get_recommendations( $product, $s );
        if ( empty( $products ) ) return;

        $style   = sanitize_html_class( $d['style'] );
        $columns = min( 6, max( 2, absint( $s['columns'] ) ) );

        $css = sprintf(
            '--wsb-pr-title:%s;--wsb-pr-bg:%s;--wsb-pr-card-bg:%s;--wsb-pr-card-border:%s;--wsb-pr-price:%s;--wsb-pr-btn-bg:%s;--wsb-pr-btn-text:%s;--wsb-pr-columns:%d;--wsb-pr-radius:%spx;margin-top:%dpx;margin-bottom:%dpx;',
            esc_attr( $d['title_color'] ), esc_attr( $d['bg_color'] ),
            esc_attr( $d['card_bg'] ), esc_attr( $d['card_border'] ),
            esc_attr( $d['price_color'] ), esc_attr( $d['button_bg'] ),
            esc_attr( $d['button_text'] ), $columns,
            (int) $d['border_radius'], (int) $s['margin_top'], (int) $s['margin_bottom']
        );

        $history_data = wp_json_encode( array(
            'productId'  => $product->get_id(),
            'categories' => $product->get_category_ids(),
        ) );

        $is_carousel = in_array( $style, array( 'amazon', 'mercadolibre', 'carousel' ), true );

        ?>
        <div class="wsb-recs wsb-recs--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="personalized_recommendations"
             data-wsb-recommendations
             data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
             data-wsb-history="<?php echo esc_attr( $history_data ); ?>"
             style="<?php echo $css; ?>">

            <div class="wsb-recs__header">
                <?php if ( ! empty( $s['title'] ) ) : ?>
                    <h3 class="wsb-recs__title"><?php echo esc_html( $s['title'] ); ?></h3>
                <?php endif; ?>
                <?php if ( ! empty( $s['see_all_text'] ) && ! empty( $s['see_all_url'] ) ) : ?>
                    <a href="<?php echo esc_url( $s['see_all_url'] ); ?>" class="wsb-recs__see-all"><?php echo esc_html( $s['see_all_text'] ); ?></a>
                <?php endif; ?>
            </div>

            <div class="wsb-recs__track">
                <?php if ( $is_carousel ) : ?>
                    <button class="wsb-recs__arrow wsb-recs__arrow--prev" data-wsb-recs-prev aria-label="<?php esc_attr_e( 'Previous', 'wsb-pro' ); ?>">‹</button>
                    <button class="wsb-recs__arrow wsb-recs__arrow--next" data-wsb-recs-next aria-label="<?php esc_attr_e( 'Next', 'wsb-pro' ); ?>">›</button>
                <?php endif; ?>

                <div class="wsb-recs__grid" data-wsb-recs-grid>
                    <?php foreach ( $products as $rec ) :
                        $sold_count = (int) $rec->get_total_sales();
                        $discount_pct = WSB_Products::discount_percent( $rec );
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
                                    <?php if ( $s['show_rating'] && $rec->get_review_count() > 0 ) : ?>
                                        <span class="wsb-recs__rating">⭐ <?php echo esc_html( number_format( (float) $rec->get_average_rating(), 1 ) ); ?> <span class="wsb-recs__rating-count">(<?php echo $rec->get_review_count(); ?>)</span></span>
                                    <?php endif; ?>
                                    <?php if ( $s['show_price'] ) : ?>
                                        <span class="wsb-recs__price"><?php echo $rec->get_price_html(); // phpcs:ignore ?></span>
                                    <?php endif; ?>
                                    <?php if ( $s['show_sold'] && $sold_count > 0 ) : ?>
                                        <span class="wsb-recs__sold"><?php echo esc_html( str_replace( '{count}', number_format( $sold_count ), $s['sold_text'] ) ); ?></span>
                                    <?php endif; ?>
                                    <?php if ( $s['show_shipping'] ) : ?>
                                        <span class="wsb-recs__shipping"><?php echo esc_html( $s['shipping_text'] ); ?></span>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <?php if ( $s['show_button'] && $rec->is_purchasable() && $rec->is_in_stock() && $rec->supports( 'ajax_add_to_cart' ) ) : ?>
                                <button class="wsb-recs__btn"
                                        data-wsb-add-to-cart="<?php echo esc_attr( $rec->get_id() ); ?>">
                                    <?php echo esc_html( $s['button_text'] ); ?>
                                </button>
                            <?php endif; ?>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>

            <?php if ( $load_more ) :
                // Data for AJAX load more: product ID, source, exclude IDs already shown.
                $shown_ids = array_map( function( $p ) { return $p->get_id(); }, $products );
                $lm_data = wp_json_encode( array(
                    'product_id'  => $product->get_id(),
                    'source'      => $s['source'],
                    'fallback'    => $s['fallback'],
                    'exclude'     => $shown_ids,
                    'per_load'    => absint( $s['load_more_count'] ),
                    'show_price'  => $s['show_price'],
                    'show_rating' => $s['show_rating'],
                    'show_sold'   => $s['show_sold'],
                    'sold_text'   => $s['sold_text'],
                    'show_shipping' => $s['show_shipping'],
                    'shipping_text' => $s['shipping_text'],
                    'show_button' => $s['show_button'],
                    'button_text' => $s['button_text'],
                ) );
            ?>
                <div class="wsb-recs__load-more-wrap">
                    <button class="wsb-recs__load-more"
                            data-wsb-recs-load-more
                            data-wsb-recs-lm-config="<?php echo esc_attr( $lm_data ); ?>">
                        <?php echo esc_html( $s['load_more_text'] ); ?>
                    </button>
                </div>
            <?php endif; ?>
        </div>
        <?php
    }

    public function has_content( $product, array $config ): bool {
        return (bool) $this->get_recommendations( $product, $this->settings( $config ) );
    }

    public function get_ajax_data( $product ) {
        return array( 'product_ids' => array() );
    }

    public function is_critical() {
        return false;
    }

    /** Memoised per request: has_content() and render() share the result. */
    private function get_recommendations( $product, $s ) {
        static $memo = array();
        $k = $product->get_id() . '|' . md5( wp_json_encode( array( $s, array( $product->get_category_ids(), $product->get_tag_ids() ) ) ) );
        if ( ! array_key_exists( $k, $memo ) ) {
            $memo[ $k ] = $this->get_recommendations_uncached( $product, $s );
        }
        return $memo[ $k ];
    }

    private function get_recommendations_uncached( $product, $s ) {
        // The choice only depends on the catalogue (except browsing history):
        // cache the product IDs; any product change bumps WooCommerce's
        // product cache version and with it this key.
        if ( 'browsing_history' !== $s['source'] && class_exists( 'WC_Cache_Helper' ) ) {
            $ids = $this->product_ids( $product, $s );
            WSB_Products::prime( $ids );
            return array_values( array_filter( array_map( 'wc_get_product', $ids ), static function ( $p ) {
                return $p && $p->is_visible() && $p->is_in_stock();
            } ) );
        }
        return $this->find_recommendations( $product, $s );
    }

    /** IDs of the recommended products, cached. */
    private function product_ids( $product, $s ): array {
        $key = 'wsb_recs_' . md5( wp_json_encode( array( $product->get_id(), $product->get_category_ids(), $product->get_tag_ids(), $s['source'], $s['fallback'], absint( $s['count'] ), WC_Cache_Helper::get_transient_version( 'product' ) ) ) );
        $ids = get_transient( $key );
        if ( ! is_array( $ids ) ) {
            $ids = array_map( static function ( $p ) { return $p->get_id(); }, $this->find_recommendations( $product, $s ) );
            set_transient( $key, $ids, 12 * HOUR_IN_SECONDS );
        }
        return array_map( 'intval', $ids );
    }

    /** IDs this block will show (loaded together with the other blocks'). */
    public function related_ids( $product, array $config ): array {
        $s = $this->settings( $config );
        return 'browsing_history' === $s['source'] ? array() : $this->product_ids( $product, $s );
    }

    private function find_recommendations( $product, $s ) {
        $count      = absint( $s['count'] );
        $exclude_id = $product->get_id();
        $products   = array();

        switch ( $s['source'] ) {
            case 'browsing_history':
                $products = $this->query_products( $exclude_id, $count, $this->get_browsing_categories(), array() );
                break;
            case 'same_category':
                $products = $this->query_products( $exclude_id, $count, $product->get_category_ids(), array() );
                break;
            case 'similar_tags':
                $products = $this->query_products( $exclude_id, $count, array(), $product->get_tag_ids() );
                break;
            case 'mixed':
                // Same category first, then products sharing a tag.
                $products = $this->query_products( $exclude_id, $count, $product->get_category_ids(), array() );
                if ( count( $products ) < $count ) {
                    $have     = array_map( static function ( $p ) { return $p->get_id(); }, $products );
                    $products = array_merge( $products, $this->query_products( $exclude_id, $count - count( $products ), array(), $product->get_tag_ids(), $have ) );
                }
                break;
        }

        if ( count( $products ) < $count ) {
            $ids = array( $exclude_id );
            foreach ( $products as $p ) $ids[] = $p->get_id();
            $remaining = $count - count( $products );
            $products = array_merge( $products, wc_get_products( array(
                'status' => 'publish', 'visibility' => 'catalog', 'stock_status' => 'instock', 'limit' => $remaining, 'exclude' => $ids,
                'orderby' => 'popular' === $s['fallback'] ? 'popularity' : 'date', 'order' => 'DESC',
            ) ) );
        }

        return array_slice( $products, 0, $count );
    }

    private function query_products( $exclude_id, $count, $cat_ids, $tag_ids, array $also_exclude = array() ) {
        if ( empty( $cat_ids ) && empty( $tag_ids ) ) return array();

        $args = array(
            'status'     => 'publish',
            'visibility' => 'catalog', 'stock_status' => 'instock',
            'limit'      => $count,
            'exclude'    => array_merge( array( $exclude_id ), $also_exclude ),
            'orderby'    => 'popularity',
            'order'      => 'DESC',
        );

        // wc_get_products() matches term slugs, not IDs (with IDs it found nothing).
        $slugs = static function ( array $ids, string $tax ): array {
            $ids   = array_filter( array_map( 'absint', $ids ) );
            $terms = $ids ? get_terms( array( 'taxonomy' => $tax, 'include' => $ids, 'fields' => 'id=>slug', 'hide_empty' => false ) ) : array();
            return is_array( $terms ) ? array_values( $terms ) : array();
        };
        if ( ! empty( $cat_ids ) ) $args['category'] = $slugs( (array) $cat_ids, 'product_cat' );
        if ( ! empty( $tag_ids ) ) $args['tag'] = $slugs( (array) $tag_ids, 'product_tag' );
        if ( empty( $args['category'] ) && empty( $args['tag'] ) ) return array();

        return wc_get_products( $args );
    }

    private function get_browsing_categories() {
        if ( ! isset( $_COOKIE['wsb_browsing_cats'] ) ) return array();
        $ids = json_decode( sanitize_text_field( wp_unslash( $_COOKIE['wsb_browsing_cats'] ) ), true );
        return is_array( $ids ) ? array_map( 'absint', array_slice( $ids, 0, 20 ) ) : array();
    }
}
