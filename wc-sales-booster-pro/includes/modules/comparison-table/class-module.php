<?php
/**
 * Comparison Table Module
 *
 * Amazon-style table comparing 3-5 products side by side.
 * Shows image, name, price, rating, and selected WooCommerce attributes.
 * Current product highlighted. Auto-detects attributes or uses configured list.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Comparison_Table {

    const MODULE_ID = 'comparison_table';

    /** Looks inspired by the large marketplaces; the first three use the colours chosen. */
    const PALETTES = array(
        'default'      => array(),
        'minimal'      => array(),
        'striped'      => array(),
        'amazon'       => array( 'bg_color' => '#FFFFFF', 'border_color' => '#D5D9D9', 'text_color' => '#0F1111', 'header_bg' => '#F7F8F8', 'highlight_bg' => '#FFFBF0', 'highlight_border' => '#C45500', 'button_bg' => '#FFD814', 'button_text' => '#0F1111' ),
        'mercadolibre' => array( 'bg_color' => '#FFFFFF', 'border_color' => '#E6E6E6', 'text_color' => '#333333', 'header_bg' => '#F7F7F7', 'highlight_bg' => '#F3F7FD', 'highlight_border' => '#2968C8', 'button_bg' => '#2968C8', 'button_text' => '#FFFFFF' ),
    );

    /** Settings with their defaults (shared by render() and has_content()). */
    public function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'title'              => __( 'Compare Products', 'wsb-pro' ),
            'max_products'       => 4,
            'source'             => 'upsells_category',
            'attributes'         => '',
            'show_price'         => true,
            'show_rating'        => true,
            'show_button'        => true,
            'highlight_current'  => true,
            'label_product'      => __( 'Product', 'wsb-pro' ),
            'label_price'        => __( 'Price', 'wsb-pro' ),
            'label_rating'       => __( 'Rating', 'wsb-pro' ),
            'this_item_text'     => __( 'This item', 'wsb-pro' ),
            'button_text'        => __( 'Add to Cart', 'wsb-pro' ),
            'view_text'          => __( 'View Product', 'wsb-pro' ),
            'options_text'       => __( 'Choose options', 'wsb-pro' ),
            'show_stock'         => false,
            'label_stock'        => __( 'Availability', 'wsb-pro' ),
            'only_differences'   => false,
            'margin_top'         => 32,
            'margin_bottom'      => 32,
        ) );
    }

    public function render( $product, array $config ): void {
        $s = $this->settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'            => 'default',
            'bg_color'         => '#FFFFFF',
            'border_color'     => '#E5E7EB',
            'text_color'       => '#111827',
            'header_bg'        => '#F6F7F8',
            'highlight_bg'     => '#F6F7F8',
            'highlight_border' => WSB_UI::accent(),
            'button_bg'        => WSB_UI::accent(),
            'button_text'      => WSB_UI::on_accent(),
            'image_size'       => 160,
            'image_ratio'      => '3/4',
            'image_fit'        => 'cover',
        ) );
        $style = array_key_exists( $d['style'], self::PALETTES ) ? $d['style'] : 'default';
        $d     = array_merge( $d, self::PALETTES[ $style ] );

        $products = $this->get_products( $product, $s );

        /**
         * Filter the products shown in the comparison table.
         *
         * @param array      $products Products to compare (current one first).
         * @param WC_Product $product  Product being rendered.
         */
        $products = apply_filters( 'wsb/comparison_table/products', $products, $product );
        if ( count( $products ) < 2 ) return;

        // Auto-detect shared attributes.
        $attr_slugs = $this->attribute_rows( $products, (string) $s['attributes'] );

        // WooCommerce's AJAX add-to-cart script is not always on product
        // pages; the buttons below need it (printed in the footer).
        if ( $s['show_button'] && wp_script_is( 'wc-add-to-cart', 'registered' ) ) {
            wp_enqueue_script( 'wc-add-to-cart' );
        }

        $css = WSB_UI::vars( 'wsb-ct', array(
            'bg'        => $d['bg_color'],
            'border'    => $d['border_color'],
            'text'      => $d['text_color'],
            'header'    => $d['header_bg'],
            'hl-bg'     => $d['highlight_bg'],
            'hl-border' => $d['highlight_border'],
            'hl-on'     => WSB_UI::on( $d['highlight_border'] ),
            'btn-bg'    => $d['button_bg'],
            'btn-text'  => $d['button_text'],
        ) ) . sprintf( 'margin-top:%dpx;margin-bottom:%dpx;', absint( $s['margin_top'] ), absint( $s['margin_bottom'] ) );
        // Every product image in the same box, whatever its original shape.
        $ratio = in_array( (string) $d['image_ratio'], array( '1/1', '3/4', '2/3', '4/3', 'auto' ), true ) ? (string) $d['image_ratio'] : '3/4';
        $css  .= sprintf(
            '--wsb-ct-img-w:%dpx;--wsb-ct-img-ratio:%s;--wsb-ct-img-fit:%s;',
            max( 40, min( 400, absint( $d['image_size'] ) ) ),
            $ratio,
            'contain' === $d['image_fit'] ? 'contain' : 'cover'
        );

        $pid  = $product->get_id();
        $rows = $this->rows( $products, $attr_slugs, $s );
        ?>
        <section class="wsb-ct wsb-ct--<?php echo esc_attr( $style . WSB_UI::wide() . ( $s['highlight_current'] ? ' wsb-ct--hl' : '' ) ); ?>"
             data-wsb-module="comparison_table"
             style="<?php echo esc_attr( $css ); ?>">

            <?php if ( ! empty( $s['title'] ) ) : ?>
                <h3 class="wsb-ct__title"><?php echo esc_html( $s['title'] ); ?></h3>
            <?php endif; ?>

            <div class="wsb-ct__scroll" tabindex="0" role="region" aria-label="<?php echo esc_attr( $s['title'] ?: __( 'Compare Products', 'wsb-pro' ) ); ?>">
                <table class="wsb-ct__table" style="--wsb-ct-n:<?php echo count( $products ); ?>">
                    <thead>
                        <tr>
                            <td class="wsb-ct__label"><span class="screen-reader-text"><?php echo esc_html( $s['label_product'] ); ?></span></td>
                            <?php foreach ( $products as $p ) :
                                $cur = $p->get_id() === $pid;
                                $img = $p->get_image( 'woocommerce_thumbnail', array( 'class' => 'wsb-ct__img', 'alt' => '', 'style' => '', 'loading' => 'lazy' ) );
                                ?>
                                <th scope="col" class="wsb-ct__cell wsb-ct__cell--head<?php echo $cur ? ' is-current' : ''; ?>"<?php echo $cur ? ' aria-current="page"' : ''; ?>>
                                    <span class="wsb-ct__photo"><?php
                                        if ( $cur ) {
                                            echo $img; // phpcs:ignore WordPress.Security.EscapeOutput
                                            if ( $s['highlight_current'] && $s['this_item_text'] ) echo '<span class="wsb-ct__badge">' . esc_html( $s['this_item_text'] ) . '</span>';
                                        } else {
                                            echo '<a href="' . esc_url( $p->get_permalink() ) . '" tabindex="-1" aria-hidden="true">' . $img . '</a>'; // phpcs:ignore WordPress.Security.EscapeOutput
                                        }
                                    ?></span>
                                    <?php if ( $cur ) : ?>
                                        <span class="wsb-ct__link"><?php echo esc_html( $p->get_name() ); ?></span>
                                    <?php else : ?>
                                        <a href="<?php echo esc_url( $p->get_permalink() ); ?>" class="wsb-ct__link"><?php echo esc_html( $p->get_name() ); ?></a>
                                    <?php endif; ?>
                                </th>
                            <?php endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ( $rows as $row ) : ?>
                        <tr class="wsb-ct__row wsb-ct__row--<?php echo esc_attr( $row['type'] ); ?>">
                            <th scope="row" class="wsb-ct__label"><?php echo esc_html( $row['label'] ); ?></th>
                            <?php foreach ( $products as $i => $p ) : ?>
                                <td class="wsb-ct__cell<?php echo $p->get_id() === $pid ? ' is-current' : ''; ?>"><?php echo $row['cells'][ $i ]; // phpcs:ignore WordPress.Security.EscapeOutput -- built escaped in rows(). ?></td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>

                        <?php if ( $s['show_button'] ) : ?>
                        <tr class="wsb-ct__row wsb-ct__row--action">
                            <td class="wsb-ct__label"></td>
                            <?php foreach ( $products as $p ) :
                                $name  = wp_strip_all_tags( $p->get_name() );
                                $ready = $p->is_purchasable() && $p->is_in_stock();
                                ?>
                                <td class="wsb-ct__cell<?php echo $p->get_id() === $pid ? ' is-current' : ''; ?>">
                                    <?php if ( $ready && $p->is_type( 'simple' ) ) : ?>
                                        <?php // WooCommerce's own AJAX add-to-cart button: its script adds it and fires "added_to_cart" (theme mini cart, Added-to-Cart popup); without JS the link still works. ?>
                                        <a href="<?php echo esc_url( $p->add_to_cart_url() ); ?>"
                                           class="wsb-ct__btn add_to_cart_button ajax_add_to_cart"
                                           data-product_id="<?php echo esc_attr( $p->get_id() ); ?>"
                                           data-product_sku="<?php echo esc_attr( $p->get_sku() ); ?>"
                                           data-quantity="1"
                                           rel="nofollow"
                                           aria-label="<?php echo esc_attr( $s['button_text'] . ': ' . $name ); ?>"><?php echo esc_html( $s['button_text'] ); ?></a>
                                    <?php elseif ( WSB_Picker::can_quick( $p ) ) : ?>
                                        <a href="<?php echo esc_url( $p->get_permalink() ); ?>" class="wsb-ct__btn" role="button"
                                           data-wsb-quick="<?php echo esc_attr( $p->get_id() ); ?>" data-wsb-quick-src="comparison_table"
                                           aria-label="<?php echo esc_attr( $s['options_text'] . ': ' . $name ); ?>"><?php echo esc_html( $s['options_text'] ); ?></a>
                                    <?php elseif ( $p->get_id() !== $pid ) : ?>
                                        <a href="<?php echo esc_url( $p->get_permalink() ); ?>" class="wsb-ct__btn wsb-ct__btn--outline"
                                           aria-label="<?php echo esc_attr( $s['view_text'] . ': ' . $name ); ?>"><?php echo esc_html( $s['view_text'] ); ?></a>
                                    <?php endif; ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </section>
        <?php
    }

    /**
     * Rows between the photos and the buttons, with their cells as HTML.
     *
     * @return array[] { type, label, cells }
     */
    private function rows( array $products, array $attr_slugs, array $s ): array {
        $none = '<span role="img" aria-label="' . esc_attr__( 'Not specified', 'wsb-pro' ) . '">—</span>';
        $rows = array();
        if ( $s['show_price'] ) {
            $rows[] = array(
                'type'  => 'price',
                'label' => $s['label_price'],
                'cells' => array_map( static function ( $p ) {
                    $off = WSB_Products::discount_percent( $p );
                    return wp_kses_post( $p->get_price_html() ) . ( $off > 0 ? '<span class="wsb-ct__off">-' . (int) $off . '%</span>' : '' );
                }, $products ),
            );
        }
        if ( $s['show_rating'] ) {
            $rows[] = array(
                'type'  => 'rating',
                'label' => $s['label_rating'],
                'cells' => array_map( static function ( $p ) {
                    $avg = (float) $p->get_average_rating();
                    if ( $avg <= 0 ) {
                        return '<span role="img" aria-label="' . esc_attr__( 'No reviews yet', 'wsb-pro' ) . '">—</span>';
                    }
                    $n = number_format_i18n( $p->get_review_count() );
                    /* translators: 1: average rating, 2: number of reviews */
                    return '<span class="wsb-ct__rating" role="img" aria-label="' . esc_attr( sprintf( __( 'Rated %1$s out of 5 (%2$s reviews)', 'wsb-pro' ), number_format_i18n( $avg, 1 ), $n ) ) . '">'
                        . WSB_Picker::stars( $avg ) . '<span class="wsb-ct__rc" aria-hidden="true">' . esc_html( number_format_i18n( $avg, 1 ) . ' (' . $n . ')' ) . '</span></span>';
                }, $products ),
            );
        }
        if ( $s['show_stock'] ) {
            $rows[] = array(
                'type'  => 'stock',
                'label' => $s['label_stock'],
                'cells' => array_map( static function ( $p ) {
                    return $p->is_in_stock()
                        ? '<span class="wsb-ct__in">' . esc_html__( 'In stock', 'wsb-pro' ) . '</span>'
                        : '<span class="wsb-ct__out">' . esc_html__( 'Out of stock', 'wsb-pro' ) . '</span>';
                }, $products ),
            );
        }
        foreach ( $attr_slugs as $slug ) {
            $label = wc_attribute_label( $slug );
            $cells = array();
            foreach ( $products as $p ) {
                $val = self::attribute_value( $p, $slug );
                $low = function_exists( 'mb_strtolower' ) ? mb_strtolower( trim( $val ) ) : strtolower( trim( $val ) );
                if ( '' === $val ) {
                    $cells[] = $none;
                } elseif ( in_array( $low, array( 'yes', 'sí', 'si' ), true ) ) {
                    $cells[] = '<span class="wsb-ct__yes" role="img" aria-label="' . esc_attr( $val ) . '">' . WSB_UI::icon( 'check', '', 20 ) . '</span>';
                } elseif ( 'no' === $low ) {
                    $cells[] = '<span class="wsb-ct__no" role="img" aria-label="' . esc_attr( $val ) . '">' . WSB_UI::icon( 'close', '', 18 ) . '</span>';
                } else {
                    // Colours: the dots, with the names for screen readers.
                    $dots    = $p->is_type( 'variable' ) && WSB_Picker::is_color( $slug . ' ' . $label ) ? WSB_Picker::dots( $p, 6 ) : '';
                    $cells[] = $dots ? '<span title="' . esc_attr( $val ) . '"><span class="screen-reader-text">' . esc_html( $val ) . '</span>' . $dots . '</span>' : esc_html( $val );
                }
            }
            if ( $s['only_differences'] && 1 === count( array_unique( $cells ) ) ) {
                continue;
            }
            $rows[] = array( 'type' => 'attr', 'label' => $label, 'cells' => $cells );
        }
        return $rows;
    }

    public function has_content( $product, array $config ): bool {
        $products = apply_filters( 'wsb/comparison_table/products', $this->get_products( $product, $this->settings( $config ) ), $product );
        return count( $products ) >= 2;
    }

    public function get_ajax_data( $product ) {
        return array();
    }

    public function is_critical() {
        return false;
    }

    /** Memoised per request: has_content() and render() share the result. */
    private function get_products( $product, $s ) {
        static $memo = array();
        $k = $product->get_id() . '|' . md5( wp_json_encode( array( $s, $product->get_upsell_ids() ) ) );
        if ( ! array_key_exists( $k, $memo ) ) {
            $memo[ $k ] = $this->get_products_uncached( $product, $s );
        }
        return $memo[ $k ];
    }

    /**
     * Products to compare: the current one first, then (by default) its
     * Upsells — the products the store linked for comparison in
     * Product data → Linked Products — topped up with best sellers from its
     * most specific category.
     */
    private function get_products_uncached( $product, $s ) {
        // Cached product IDs; its upsells / categories changing and WooCommerce product cache changes
        // refresh it.
        if ( class_exists( 'WC_Cache_Helper' ) ) {
            $ids = $this->product_ids( $product, $s );
            WSB_Products::prime( $ids );
            $out = array( $product );
            foreach ( $ids as $id ) {
                if ( (int) $id === $product->get_id() ) continue;
                $p = wc_get_product( $id );
                if ( $p && $p->is_visible() ) $out[] = $p;
            }
            return $out;
        }
        return $this->find_products( $product, $s );
    }

    /** IDs of the products to compare, cached. */
    private function product_ids( $product, $s ): array {
        $key = 'wsb_ctab_' . md5( wp_json_encode( array( $product->get_id(), $product->get_upsell_ids(), $product->get_category_ids(), $s['source'], absint( $s['max_products'] ), WC_Cache_Helper::get_transient_version( 'product' ) ) ) );
        $ids = get_transient( $key );
        if ( ! is_array( $ids ) ) {
            $ids = array_map( static function ( $p ) { return $p->get_id(); }, $this->find_products( $product, $s ) );
            set_transient( $key, $ids, 12 * HOUR_IN_SECONDS );
        }
        return array_map( 'intval', $ids );
    }

    private function find_products( $product, $s ) {
        $max      = min( 5, max( 2, absint( $s['max_products'] ) ) );
        $products = array( $product );
        $seen     = array( $product->get_id() => true );
        $pid      = $product->get_parent_id() ?: $product->get_id();

        $add = static function ( $p ) use ( &$products, &$seen, $max ) {
            if ( count( $products ) >= $max || ! $p instanceof WC_Product || isset( $seen[ $p->get_id() ] ) ) return;
            if ( 'publish' !== $p->get_status() || ! $p->is_visible() ) return;
            $products[]             = $p;
            $seen[ $p->get_id() ] = true;
        };

        $source = in_array( $s['source'], array( 'upsells_category', 'upsells', 'category' ), true ) ? $s['source'] : 'upsells_category';

        if ( 'category' !== $source ) {
            foreach ( wc_get_product( $pid )->get_upsell_ids() as $id ) $add( wc_get_product( $id ) );
            if ( 'upsells' === $source ) return $products;
        }

        if ( count( $products ) < $max ) {
            // The deepest of the product's categories ("Shirts", not "Clothing").
            $cats  = wc_get_product_term_ids( $pid, 'product_cat' );
            $depth = array();
            foreach ( $cats as $c ) $depth[ $c ] = count( get_ancestors( $c, 'product_cat', 'taxonomy' ) );
            arsort( $depth );
            $cat = key( $depth );
            $term = $cat ? get_term( $cat, 'product_cat' ) : null;
            if ( $term && ! is_wp_error( $term ) ) {
                foreach ( wc_get_products( array(
                    'status'     => 'publish',
                    'visibility' => 'catalog',
                    'limit'      => $max + 2,
                    'exclude'    => array_keys( $seen ),
                    'category'   => array( $term->slug ),
                    'orderby'    => 'popularity',
                    'order'      => 'DESC',
                ) ) as $p ) {
                    $add( $p );
                }
            }
        }

        return $products;
    }

    /**
     * Attribute rows: the ones chosen in the settings (slugs, comma
     * separated) or, by default, attributes at least two products share.
     */
    private function attribute_rows( array $products, string $chosen ): array {
        $chosen = array_filter( array_map( 'sanitize_title', array_map( 'trim', explode( ',', $chosen ) ) ) );
        if ( $chosen ) {
            $rows = array();
            foreach ( $chosen as $slug ) {
                foreach ( array_unique( array( 0 === strpos( $slug, 'pa_' ) ? $slug : 'pa_' . $slug, $slug ) ) as $try ) { // global attribute first (proper label)
                    foreach ( $products as $p ) {
                        if ( '' !== $p->get_attribute( $try ) ) { $rows[] = $try; break 2; }
                    }
                }
            }
            return array_values( array_unique( $rows ) );
        }
        return $this->detect_shared_attributes( $products );
    }

    /** Value of an attribute; global attributes without a query per product. */
    private static function attribute_value( $p, string $slug ): string {
        return taxonomy_exists( $slug ) ? WSB_Products::attribute_names( $p->get_id(), $slug ) : (string) $p->get_attribute( $slug );
    }

    /** IDs this block will show (loaded together with the other blocks'). */
    public function related_ids( $product, array $config ): array {
        return $this->product_ids( $product, $this->settings( $config ) );
    }

    private function detect_shared_attributes( $products ) {
        $attr_counts = array();
        foreach ( $products as $p ) {
            foreach ( $p->get_attributes() as $slug => $attr ) {
                if ( ! isset( $attr_counts[ $slug ] ) ) $attr_counts[ $slug ] = 0;
                $attr_counts[ $slug ]++;
            }
        }

        $shared = array();
        foreach ( $attr_counts as $slug => $count ) {
            if ( $count >= 2 ) $shared[] = $slug;
        }

        return array_slice( $shared, 0, 6 );
    }
}
