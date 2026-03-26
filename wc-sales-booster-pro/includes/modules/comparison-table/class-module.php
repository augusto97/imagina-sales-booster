<?php
/**
 * Comparison Table Module
 *
 * Amazon-style product comparison table showing 3-5 products
 * in columns with image, name, price, rating, selected attributes,
 * and add-to-cart buttons. Current product column is highlighted.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Comparison_Table {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'comparison_table';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'products'          => array(),      // Manual product IDs; empty = auto by category.
        'max_products'      => 4,
        'attributes'        => array(),      // Attribute slugs to compare.
        'highlight_current' => true,
        'heading'           => '',
        'colors'            => array(
            'background'       => '#ffffff',
            'border'           => '#e2e8f0',
            'text'             => '#1e293b',
            'header_bg'        => '#f8fafc',
            'highlight_bg'     => '#eef2ff',
            'highlight_border' => '#6366f1',
            'button_bg'        => '#6366f1',
            'button_text'      => '#ffffff',
        ),
    );

    /**
     * Get products to compare.
     *
     * Falls back to same-category products when manual list is empty.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration.
     * @return WC_Product[] Array of products including the current one.
     */
    private function get_comparison_products( $product, $config ) {
        $max        = absint( $config['max_products'] );
        $product_id = $product->get_id();
        $products   = array( $product );

        // Try manual product list.
        if ( ! empty( $config['products'] ) ) {
            $ids = array_map( 'absint', $config['products'] );
            $ids = array_diff( $ids, array( $product_id ) );

            foreach ( array_slice( $ids, 0, $max - 1 ) as $pid ) {
                $p = wc_get_product( $pid );
                if ( $p && $p->is_visible() ) {
                    $products[] = $p;
                }
            }

            if ( count( $products ) > 1 ) {
                return $products;
            }
        }

        // Auto: get products from same category.
        $category_ids = $product->get_category_ids();
        if ( empty( $category_ids ) ) {
            return $products;
        }

        $args = array(
            'status'   => 'publish',
            'limit'    => $max,
            'exclude'  => array( $product_id ),
            'category' => array(),
            'orderby'  => 'popularity',
            'order'    => 'DESC',
            'return'   => 'objects',
        );

        // Use the first category for the query.
        $term = get_term( $category_ids[0], 'product_cat' );
        if ( $term && ! is_wp_error( $term ) ) {
            $args['category'] = array( $term->slug );
        }

        $related = wc_get_products( $args );

        foreach ( $related as $p ) {
            if ( count( $products ) >= $max ) {
                break;
            }
            if ( $p->get_id() !== $product_id && $p->is_visible() ) {
                $products[] = $p;
            }
        }

        return $products;
    }

    /**
     * Get attribute value for a product.
     *
     * @param WC_Product $product        The product.
     * @param string     $attribute_slug The attribute slug (e.g., 'pa_color').
     * @return string Formatted attribute value or em-dash.
     */
    private function get_attribute_value( $product, $attribute_slug ) {
        $value = $product->get_attribute( $attribute_slug );
        return $value ? $value : '&mdash;';
    }

    /**
     * Render the comparison table on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );

        $products = $this->get_comparison_products( $product, $config );

        if ( count( $products ) < 2 ) {
            return;
        }

        $colors = wp_parse_args(
            isset( $config['colors'] ) ? $config['colors'] : array(),
            $this->defaults['colors']
        );

        $attributes        = is_array( $config['attributes'] ) ? $config['attributes'] : array();
        $highlight_current = (bool) $config['highlight_current'];

        $heading = ! empty( $config['heading'] )
            ? $config['heading']
            : __( 'Compare Products', 'wsb-pro' );

        $inline_style = sprintf(
            '--wsb-ct-bg:%s;--wsb-ct-border:%s;--wsb-ct-text:%s;--wsb-ct-header-bg:%s;--wsb-ct-hl-bg:%s;--wsb-ct-hl-border:%s;--wsb-ct-btn-bg:%s;--wsb-ct-btn-text:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['header_bg'] ),
            esc_attr( $colors['highlight_bg'] ),
            esc_attr( $colors['highlight_border'] ),
            esc_attr( $colors['button_bg'] ),
            esc_attr( $colors['button_text'] )
        );

        ?>
        <div class="wsb-comparison-table"
             data-wsb-module="comparison_table"
             style="<?php echo $inline_style; ?>">

            <h3 class="wsb-comparison-table__heading">
                <?php echo esc_html( $heading ); ?>
            </h3>

            <div class="wsb-comparison-table__scroll">
                <table class="wsb-comparison-table__table">
                    <!-- Product Images -->
                    <thead>
                        <tr class="wsb-comparison-table__row wsb-comparison-table__row--images">
                            <th class="wsb-comparison-table__label-cell">&nbsp;</th>
                            <?php foreach ( $products as $p ) :
                                $is_current = ( $p->get_id() === $product->get_id() );
                                $col_class  = $highlight_current && $is_current ? ' wsb-comparison-table__cell--highlight' : '';
                            ?>
                                <td class="wsb-comparison-table__cell wsb-comparison-table__cell--image<?php echo esc_attr( $col_class ); ?>">
                                    <?php echo $p->get_image( 'woocommerce_thumbnail', array( 'class' => 'wsb-comparison-table__image' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </thead>

                    <tbody>
                        <!-- Product Names -->
                        <tr class="wsb-comparison-table__row">
                            <th class="wsb-comparison-table__label-cell">
                                <?php esc_html_e( 'Product', 'wsb-pro' ); ?>
                            </th>
                            <?php foreach ( $products as $p ) :
                                $is_current = ( $p->get_id() === $product->get_id() );
                                $col_class  = $highlight_current && $is_current ? ' wsb-comparison-table__cell--highlight' : '';
                            ?>
                                <td class="wsb-comparison-table__cell<?php echo esc_attr( $col_class ); ?>">
                                    <a href="<?php echo esc_url( $p->get_permalink() ); ?>" class="wsb-comparison-table__product-link">
                                        <?php echo esc_html( $p->get_name() ); ?>
                                    </a>
                                    <?php if ( $is_current && $highlight_current ) : ?>
                                        <span class="wsb-comparison-table__current-badge">
                                            <?php esc_html_e( 'This item', 'wsb-pro' ); ?>
                                        </span>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <!-- Price -->
                        <tr class="wsb-comparison-table__row">
                            <th class="wsb-comparison-table__label-cell">
                                <?php esc_html_e( 'Price', 'wsb-pro' ); ?>
                            </th>
                            <?php foreach ( $products as $p ) :
                                $is_current = ( $p->get_id() === $product->get_id() );
                                $col_class  = $highlight_current && $is_current ? ' wsb-comparison-table__cell--highlight' : '';
                            ?>
                                <td class="wsb-comparison-table__cell wsb-comparison-table__cell--price<?php echo esc_attr( $col_class ); ?>">
                                    <?php echo wp_kses_post( $p->get_price_html() ); ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <!-- Rating -->
                        <tr class="wsb-comparison-table__row">
                            <th class="wsb-comparison-table__label-cell">
                                <?php esc_html_e( 'Rating', 'wsb-pro' ); ?>
                            </th>
                            <?php foreach ( $products as $p ) :
                                $is_current = ( $p->get_id() === $product->get_id() );
                                $col_class  = $highlight_current && $is_current ? ' wsb-comparison-table__cell--highlight' : '';
                                $rating     = $p->get_average_rating();
                                $count      = $p->get_review_count();
                            ?>
                                <td class="wsb-comparison-table__cell<?php echo esc_attr( $col_class ); ?>">
                                    <?php if ( $rating > 0 ) : ?>
                                        <span class="wsb-comparison-table__rating">
                                            <?php echo esc_html( $rating ); ?>/5
                                            <span class="wsb-comparison-table__review-count">
                                                (<?php echo esc_html( $count ); ?>)
                                            </span>
                                        </span>
                                    <?php else : ?>
                                        &mdash;
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>

                        <!-- Custom Attributes -->
                        <?php foreach ( $attributes as $attr_slug ) :
                            $attr_label = wc_attribute_label( $attr_slug );
                        ?>
                        <tr class="wsb-comparison-table__row">
                            <th class="wsb-comparison-table__label-cell">
                                <?php echo esc_html( $attr_label ); ?>
                            </th>
                            <?php foreach ( $products as $p ) :
                                $is_current = ( $p->get_id() === $product->get_id() );
                                $col_class  = $highlight_current && $is_current ? ' wsb-comparison-table__cell--highlight' : '';
                            ?>
                                <td class="wsb-comparison-table__cell<?php echo esc_attr( $col_class ); ?>">
                                    <?php echo wp_kses_post( $this->get_attribute_value( $p, $attr_slug ) ); ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>

                        <!-- Add to Cart -->
                        <tr class="wsb-comparison-table__row wsb-comparison-table__row--actions">
                            <th class="wsb-comparison-table__label-cell">&nbsp;</th>
                            <?php foreach ( $products as $p ) :
                                $is_current = ( $p->get_id() === $product->get_id() );
                                $col_class  = $highlight_current && $is_current ? ' wsb-comparison-table__cell--highlight' : '';
                            ?>
                                <td class="wsb-comparison-table__cell wsb-comparison-table__cell--action<?php echo esc_attr( $col_class ); ?>">
                                    <?php if ( $p->is_in_stock() && $p->is_type( 'simple' ) ) : ?>
                                        <a href="<?php echo esc_url( $p->add_to_cart_url() ); ?>"
                                           class="wsb-comparison-table__add-btn"
                                           data-product_id="<?php echo esc_attr( $p->get_id() ); ?>">
                                            <?php echo esc_html( $p->add_to_cart_text() ); ?>
                                        </a>
                                    <?php else : ?>
                                        <a href="<?php echo esc_url( $p->get_permalink() ); ?>"
                                           class="wsb-comparison-table__view-btn">
                                            <?php esc_html_e( 'View Product', 'wsb-pro' ); ?>
                                        </a>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                    </tbody>
                </table>
            </div>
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
