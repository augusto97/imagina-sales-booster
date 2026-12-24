<?php
/**
 * Bought Together Module — platform-specific layouts.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Bought_Together {

    const ENDPOINT = 'wsb_bt_add';

    /** Cart item key holding { id, pct, size } for items added as a bundle. */
    const ITEM_KEY = 'wsb_bundle';

    /** Looks inspired by the large marketplaces. */
    const PALETTES = array(
        'default'      => array(),
        'amazon'       => array( 'bg_color' => '#FFFFFF', 'border_color' => '#D5D9D9', 'text_color' => '#0F1111', 'price_color' => '#0F1111', 'accent_color' => '#C45500', 'btn_bg' => '#FFD814', 'btn_text' => '#0F1111', 'radius' => 8 ),
        'temu'         => array( 'bg_color' => '#FFFFFF', 'border_color' => '#F0E6E3', 'text_color' => '#222222', 'price_color' => '#C2410C', 'accent_color' => '#C2410C', 'btn_bg' => '#D9480F', 'btn_text' => '#FFFFFF', 'radius' => 18 ),
        'aliexpress'   => array( 'bg_color' => '#FFFFFF', 'border_color' => '#E8E8E8', 'text_color' => '#191919', 'price_color' => '#C81E10', 'accent_color' => '#C81E10', 'btn_bg' => '#D3260F', 'btn_text' => '#FFFFFF', 'radius' => 4 ),
        'mercadolibre' => array( 'bg_color' => '#FFFFFF', 'border_color' => '#E6E6E6', 'text_color' => '#333333', 'price_color' => '#333333', 'accent_color' => '#2968C8', 'btn_bg' => '#2968C8', 'btn_text' => '#FFFFFF', 'radius' => 6 ),
    );

    /** Defaults shared by render() and the endpoint. */
    private static function settings( array $config ): array {
        return wp_parse_args( $config['settings'] ?? array(), array(
            'max_products'       => 3,
            'analysis_period'    => '90',
            'discount_percent'   => 0,
            'fee_label'          => __( 'Bundle discount', 'wsb-pro' ),
            'section_title'      => __( 'Frequently Bought Together', 'wsb-pro' ),
            'this_item_text'     => __( 'This item', 'wsb-pro' ),
            'total_text'         => __( 'Total:', 'wsb-pro' ),
            'save_text'          => __( 'Save {percent}%', 'wsb-pro' ),
            'button_text'        => __( 'Add all to cart', 'wsb-pro' ),
            'adding_text'        => __( 'Adding...', 'wsb-pro' ),
            'added_text'         => __( 'Added', 'wsb-pro' ),
            'manual_product_ids' => '',
            'show_related'       => false,
            'size'               => 'medium',
            'width'              => 'auto',
            'margin_top'         => 32,
            'margin_bottom'      => 32,
        ) );
    }

    private static function config(): array {
        $config = json_decode( (string) get_option( 'wsb_module_bought_together', '{}' ), true );
        return is_array( $config ) ? $config : array();
    }

    /**
     * Bundle endpoint + the discount that the block advertises.
     */
    public static function register_hooks(): void {
        add_action( 'wc_ajax_' . self::ENDPOINT, array( __CLASS__, 'ajax_add_bundle' ) );
        add_action( 'woocommerce_cart_calculate_fees', array( __CLASS__, 'apply_bundle_discount' ) );
    }

    /**
     * Add the current product and the selected suggestions in one request.
     *
     * Only products this block actually suggests for the main product are
     * accepted, so the bundle discount cannot be claimed for arbitrary items.
     */
    public static function ajax_add_bundle(): void {
        // Guests: no nonce required (it goes stale on page-cached pages and
        // the action then failed; WooCommerce's own add-to-cart works the same way).
        if ( is_user_logged_in() && ! check_ajax_referer( 'wsb_bt_add', 'nonce', false ) ) {
            wp_send_json_error( array( 'message' => __( 'Your session has expired. Please reload the page.', 'wsb-pro' ) ), 403 );
        }

        $config = self::config();
        $main   = isset( $_POST['main'] ) ? wc_get_product( absint( $_POST['main'] ) ) : null;
        if ( empty( $config['enabled'] ) || ! $main || ! function_exists( 'WC' ) || ! WC()->cart ) {
            wp_send_json( array( 'success' => false, 'messages' => array( __( 'These products could not be added.', 'wsb-pro' ) ) ) );
        }

        $s       = self::settings( $config );
        // Every product the block could have shown for this product. Related
        // products come back in random order, so re-running the selection
        // would not reproduce what the shopper saw.
        /** This filter is documented in render(). */
        $suggested = apply_filters( 'wsb/bought_together/suggestions', ( new self() )->get_suggestion_products( $main, $s ), $main );
        $allowed   = array_merge(
            array_map( static function ( $p ) { return $p->get_id(); }, (array) $suggested ),
            ( new self() )->candidate_ids( $main, $s )
        );
        $ids     = isset( $_POST['ids'] ) ? array_map( 'absint', (array) wp_unslash( $_POST['ids'] ) ) : array();
        $ids     = array_values( array_unique( array_intersect( $ids, $allowed ) ) );
        // In stock and purchasable; a variable one with the option chosen in
        // the block (checked below).
        $ids     = array_values( array_filter( $ids, static function ( $id ) {
            return self::can_bundle( wc_get_product( $id ) );
        } ) );

        $chosen = array_map( 'absint', (array) wp_unslash( $_POST['options'] ?? array() ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput
        $extras = array();
        foreach ( $ids as $id ) {
            $p   = wc_get_product( $id );
            $vid = 0;
            $att = array();
            if ( $p->is_type( 'variable' ) ) {
                $vid = $chosen[ $id ] ?? 0;
                if ( ! isset( self::options( $p )[ $vid ] ) ) {
                    /* translators: %s: product name */
                    wp_send_json( array( 'success' => false, 'messages' => array( sprintf( __( 'Please choose an option for %s.', 'wsb-pro' ), wp_strip_all_tags( $p->get_name() ) ) ) ) );
                }
                $att = wc_get_product( $vid )->get_variation_attributes();
            }
            $extras[] = array( $id, $vid, $att );
        }

        // The current product, as the variation chosen in the page's form.
        $variation_id = 0;
        $variation    = array();
        if ( $main->is_type( 'variable' ) ) {
            $variation_id = isset( $_POST['variation_id'] ) ? absint( $_POST['variation_id'] ) : 0;
            $v            = $variation_id ? wc_get_product( $variation_id ) : null;
            if ( ! $v || $v->get_parent_id() !== $main->get_id() ) {
                wp_send_json( array( 'success' => false, 'messages' => array( __( 'Please choose the product options first.', 'wsb-pro' ) ) ) );
            }
            foreach ( (array) wp_unslash( $_POST['variation'] ?? array() ) as $k => $val ) {
                if ( 0 === strpos( (string) $k, 'attribute_' ) ) {
                    $variation[ sanitize_title( $k ) ] = wc_clean( $val );
                }
            }
        }

        $pct    = max( 0, min( 90, floatval( $s['discount_percent'] ) ) );
        $bundle = array( 'id' => wp_generate_uuid4(), 'pct' => $pct, 'size' => 1 + count( $ids ) );
        $data   = $pct > 0 && $ids ? array( self::ITEM_KEY => $bundle ) : array();

        wc_clear_notices();
        $keys  = array();
        $lines = array_merge( array( array( $main->get_id(), $variation_id, $variation ) ), $extras );
        foreach ( $lines as $line ) {
            list( $pid, $vid, $attrs ) = $line;
            if ( ! apply_filters( 'woocommerce_add_to_cart_validation', true, $pid, 1, $vid, $attrs ) ) {
                continue;
            }
            // The current product was the shopper's own choice; the rest are ours.
            WSB_Ajax_Handler::$source = $pid === $main->get_id() ? '' : 'bought_together';
            $key = WC()->cart->add_to_cart( $pid, 1, $vid, $attrs, $data );
            if ( $key ) {
                $keys[ $key ] = 1;
                do_action( 'woocommerce_ajax_added_to_cart', $pid );
            } elseif ( ! $keys ) {
                break; // the current product could not be added: add nothing
            }
        }

        $errors = wc_get_notices( 'error' );
        wc_clear_notices();
        if ( ! $keys ) {
            $messages = array();
            foreach ( $errors as $n ) {
                $messages[] = trim( html_entity_decode( wp_strip_all_tags( is_array( $n ) ? ( $n['notice'] ?? '' ) : (string) $n ), ENT_QUOTES, 'UTF-8' ) );
            }
            wp_send_json( array( 'success' => false, 'messages' => $messages ?: array( __( 'These products could not be added.', 'wsb-pro' ) ) ) );
        }

        // Partially added: the discount needs the whole bundle.
        if ( $data && count( $keys ) < $bundle['size'] ) {
            foreach ( array_keys( $keys ) as $key ) {
                if ( isset( WC()->cart->cart_contents[ $key ][ self::ITEM_KEY ] ) ) {
                    unset( WC()->cart->cart_contents[ $key ][ self::ITEM_KEY ] );
                }
            }
            WC()->cart->set_session();
        }

        $items = array();
        if ( class_exists( 'WSB_Module_Added_To_Cart_Popup' ) ) {
            foreach ( array_keys( $keys ) as $key ) {
                $item = WC()->cart->get_cart_item( $key );
                if ( $item ) {
                    $items[] = WSB_Module_Added_To_Cart_Popup::describe_item( $item, 1 );
                }
            }
            $summary = WSB_Module_Added_To_Cart_Popup::cart_summary( true );
        } else {
            $summary = array( 'count' => WC()->cart->get_cart_contents_count() );
        }

        wp_send_json( array_merge( array( 'success' => true, 'items' => $items, 'partial' => count( $keys ) < count( $lines ) ), $summary ) );
    }

    /**
     * The advertised bundle discount, as a cart fee: applies while every item
     * of the bundle is still in the cart, on one unit of each.
     *
     * @param WC_Cart $cart Cart.
     */
    public static function apply_bundle_discount( $cart ): void {
        $groups = array();
        foreach ( $cart->get_cart() as $item ) {
            if ( empty( $item[ self::ITEM_KEY ]['id'] ) ) {
                continue;
            }
            $b = $item[ self::ITEM_KEY ];
            $groups[ $b['id'] ]['bundle']  = $b;
            $groups[ $b['id'] ]['items'][] = $item;
        }

        $amount = 0.0;
        foreach ( $groups as $g ) {
            if ( count( $g['items'] ) < (int) $g['bundle']['size'] ) {
                continue; // something was removed: no bundle any more
            }
            foreach ( $g['items'] as $item ) {
                $amount += (float) wc_get_price_excluding_tax( $item['data'] ) * (float) $g['bundle']['pct'] / 100;
            }
        }

        if ( $amount > 0 ) {
            $s = self::settings( self::config() );
            // Taxable: WooCommerce reduces the tax in proportion, so the
            // shopper saves exactly the advertised percentage.
            $cart->add_fee( $s['fee_label'], -1 * round( $amount, wc_get_price_decimals() ), true );
        }
    }

    /**
     * Price shown and summed in the block, following the "display prices
     * including/excluding tax" setting like the rest of the shop.
     */
    private static function display_price( WC_Product $p ): float {
        return (float) wc_get_price_to_display( $p );
    }

    public function render( $product, array $config ): void {
        // The current product is always part of the bundle.
        if ( ! $product->is_purchasable() || ! $product->is_in_stock() || $product->is_type( array( 'grouped', 'external' ) ) ) {
            return;
        }

        $s = self::settings( $config );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'default',
            'layout'        => 'horizontal',
            'image_ratio'   => 'square',
            'bg_color'      => '#FFFFFF',
            'border_color'  => '#E5E7EB',
            'accent_color'  => WSB_UI::accent(),
            'text_color'    => '#111827',
            'price_color'   => '#111827',
            'btn_bg'        => WSB_UI::accent(),
            'btn_text'      => WSB_UI::on_accent(),
            'border_radius' => WSB_UI::radius(),
            'padding'       => '24px',
        ) );

        $suggestions = $this->get_suggestion_products( $product, $s );

        /**
         * Filter the products suggested alongside the current one.
         *
         * @param array      $suggestions Suggested products.
         * @param WC_Product $product     Product being rendered.
         */
        $suggestions = apply_filters( 'wsb/bought_together/suggestions', $suggestions, $product );
        if ( empty( $suggestions ) ) return;

        $discount     = max( 0, min( 90, floatval( $s['discount_percent'] ) ) );
        $all_products = array_merge( array( $product ), $suggestions );
        $total        = 0.0;
        foreach ( $all_products as $p ) $total += self::display_price( $p );
        $final_total = $total - ( $total * $discount / 100 );
        $save_text   = str_replace( '{percent}', $discount, $s['save_text'] );
        $style       = isset( self::PALETTES[ $d['style'] ] ) ? $d['style'] : 'default';
        $layout      = 'vertical' === $d['layout'] ? 'vertical' : 'horizontal';
        $width_css   = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        // A platform look replaces the colours; "default" uses the ones chosen.
        $c = 'default' === $style ? $d : array_merge( $d, self::PALETTES[ $style ] );
        if ( 'default' !== $style ) {
            $c['border_radius'] = self::PALETTES[ $style ]['radius'];
        }
        $css = sprintf( 'margin-top:%dpx;margin-bottom:%dpx;%s', absint( $s['margin_top'] ), absint( $s['margin_bottom'] ), $width_css )
            . WSB_UI::vars( 'wsb-bt', array(
                'bg'       => $c['bg_color'],
                'border'   => $c['border_color'],
                'text'     => $c['text_color'],
                'price'    => $c['price_color'],
                'accent'   => $c['accent_color'],
                'btn-bg'   => $c['btn_bg'],
                'btn-text' => $c['btn_text'],
            ) )
            . '--wsb-bt-radius:' . absint( $c['border_radius'] ) . 'px;'
            . '--wsb-bt-padding:' . ( in_array( $d['padding'], array( '8px', '16px', '24px' ), true ) ? $d['padding'] : '24px' ) . ';'
            // The options inside follow the block's own accent.
            . '--wsb-accent:' . ( sanitize_hex_color( $c['accent_color'] ) ?: '#111827' ) . ';--wsb-on-accent:' . WSB_UI::on( sanitize_hex_color( $c['accent_color'] ) ?: '#111827' ) . ';';

        ?>
        <section class="wsb-bt wsb-bt--<?php echo esc_attr( $layout ); ?> wsb-bt--img-<?php echo 'portrait' === $d['image_ratio'] ? 'portrait' : 'square'; ?> wsb-bt--size-<?php echo esc_attr( $s['size'] ); ?><?php echo esc_attr( WSB_UI::wide() ); ?>"
             data-wsb-module="bought_together"
             data-wsb-bt-discount="<?php echo esc_attr( $discount ); ?>"
             aria-label="<?php echo esc_attr( $s['section_title'] ); ?>"
             style="<?php echo esc_attr( $css ); ?>">

            <h3 class="wsb-bt__title"><?php echo esc_html( $s['section_title'] ); ?></h3>

            <div class="wsb-bt__body">
                <ul class="wsb-bt__items">
                    <?php foreach ( $all_products as $i => $p ) :
                        $is_current = $p->get_id() === $product->get_id();
                        $name       = wp_strip_all_tags( $p->get_name() );
                        ?>
                    <li class="wsb-bt__item<?php echo $is_current ? ' wsb-bt__item--current' : ''; ?>" data-wsb-pick-scope
                        <?php if ( $is_current && $p->is_type( 'variable' ) ) echo 'data-wsb-bt-variable="1"'; ?>
                        data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                        data-wsb-bt-price="<?php echo esc_attr( self::display_price( $p ) ); ?>">
                        <?php if ( $i > 0 ) : ?><span class="wsb-bt__plus" aria-hidden="true"><?php echo WSB_UI::icon( 'plus', '', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span><?php endif; ?>
                        <div class="wsb-bt__media">
                            <?php if ( $is_current ) : ?>
                            <span class="wsb-bt__img" data-wsb-pick-img><?php echo $p->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore ?></span>
                            <span class="wsb-bt__tag"><?php echo esc_html( $s['this_item_text'] ); ?></span>
                            <?php else : ?>
                            <a class="wsb-bt__img" href="<?php echo esc_url( $p->get_permalink() ); ?>" tabindex="-1" aria-hidden="true" data-wsb-pick-img><?php echo $p->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore ?></a>
                            <?php endif; ?>
                            <?php if ( ! $is_current ) : ?>
                            <label class="wsb-bt__check">
                                <input type="checkbox" data-wsb-bt-check aria-label="<?php echo esc_attr( $name ); ?>" checked>
                                <span aria-hidden="true"><?php echo WSB_UI::icon( 'check', '', 14 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
                            </label>
                            <?php endif; ?>
                        </div>
                        <div class="wsb-bt__info">
                            <?php if ( $is_current ) : ?>
                            <span class="wsb-bt__name"><?php echo esc_html( $name ); ?></span>
                            <?php else : ?>
                            <a class="wsb-bt__name" href="<?php echo esc_url( $p->get_permalink() ); ?>"><?php echo esc_html( $name ); ?></a>
                            <?php endif; ?>
                            <span class="wsb-bt__price" data-wsb-pick-price><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
                            <?php WSB_Picker::render( $p, array( 'form' => $is_current ) ); ?>
                        </div>
                    </li>
                    <?php endforeach; ?>
                </ul>

                <div class="wsb-bt__summary">
                    <div class="wsb-bt__total">
                        <span class="wsb-bt__total-label"><?php echo esc_html( $s['total_text'] ); ?></span>
                        <span class="wsb-bt__total-amount"><span data-wsb-bt-total><?php echo wp_kses_post( wc_price( $final_total ) ); ?></span><?php if ( $discount > 0 ) : ?> <del class="wsb-bt__total-regular" data-wsb-bt-regular><?php echo wp_kses_post( wc_price( $total ) ); ?></del><?php endif; ?></span>
                        <?php if ( $discount > 0 ) : ?>
                        <span class="wsb-bt__save" data-wsb-bt-save><?php echo WSB_UI::icon( 'tag', '', 14 ) . esc_html( $save_text ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
                        <?php endif; ?>
                    </div>
                    <button type="button" class="wsb-bt__btn" data-wsb-bt-add
                        data-wsb-bt-main="<?php echo esc_attr( $product->get_id() ); ?>"
                        data-wsb-bt-endpoint="<?php echo esc_attr( WC_AJAX::get_endpoint( self::ENDPOINT ) ); ?>"
                        data-wsb-bt-nonce="<?php echo esc_attr( wp_create_nonce( 'wsb_bt_add' ) ); ?>"
                        data-wsb-bt-adding="<?php echo esc_attr( $s['adding_text'] ); ?>"
                        data-wsb-bt-added="<?php echo esc_attr( $s['added_text'] ); ?>">
                        <?php echo esc_html( $s['button_text'] ); ?>
                    </button>
                    <p class="wsb-bt__note" data-wsb-bt-note role="status" hidden><?php esc_html_e( 'Choose the product options above first.', 'wsb-pro' ); ?></p>
                </div>
            </div>
        </section>
        <?php
    }

    public function get_ajax_data( $product ): array { return array(); }
    public function has_content( $product, array $config ): bool {
        if ( ! $product->is_purchasable() || ! $product->is_in_stock() || $product->is_type( array( 'grouped', 'external' ) ) ) return false;
        return (bool) apply_filters( 'wsb/bought_together/suggestions', $this->get_suggestion_products( $product, self::settings( $config ) ), $product );
    }

    public function is_critical(): bool { return false; }

    /** Memoised per request: has_content() and render() share the result. */
    public function get_suggestion_products( $product, array $s ): array {
        static $memo = array();
        $k = $product->get_id() . '|' . md5( wp_json_encode( array( $s, array( $product->get_upsell_ids(), $product->get_cross_sell_ids() ) ) ) );
        if ( ! array_key_exists( $k, $memo ) ) {
            $memo[ $k ] = $this->get_suggestion_products_uncached( $product, $s );
        }
        return $memo[ $k ];
    }

    public function get_suggestion_products_uncached( $product, array $s ): array {
        $max = absint( $s['max_products'] );
        $pid = $product->get_id();

        // Manual.
        $manual = $s['manual_product_ids'] ?? '';
        if ( ! empty( $manual ) ) {
            $ids = array_diff( array_map( 'absint', array_filter( explode( ',', $manual ) ) ), array( $pid ) );
            $ids = array_slice( $ids, 0, $max );
            self::prime_products( $ids );
            $out = array();
            foreach ( $ids as $id ) {
                $p = wc_get_product( $id );
                if ( self::can_bundle( $p ) ) $out[] = $p;
            }
            if ( ! empty( $out ) ) return $out;
        }

        // Co-purchased.
        $co = $this->get_copurchased( $pid, $max, absint( $s['analysis_period'] ) );
        self::prime_products( $co );
        $out = array();
        foreach ( $co as $id ) {
            $p = wc_get_product( $id );
            if ( self::can_bundle( $p ) ) $out[] = $p;
        }
        if ( ! empty( $out ) ) return $out;

        // Cross-sells.
        $cross = array_slice( $product->get_cross_sell_ids(), 0, $max );
        self::prime_products( $cross );
        $out = array();
        foreach ( $cross as $id ) {
            $p = wc_get_product( $id );
            if ( self::can_bundle( $p ) ) $out[] = $p;
        }
        if ( ! empty( $out ) ) return $out;

        // Related products — only if explicitly enabled (disabled by default).
        if ( ! empty( $s['show_related'] ) ) {
            $related = wc_get_related_products( $pid, $max );
            self::prime_products( $related );
            $out = array();
            foreach ( $related as $id ) {
                $p = wc_get_product( $id );
                if ( self::can_bundle( $p ) ) $out[] = $p;
            }
            return $out;
        }

        return array();
    }

    /**
     * All products the block may suggest for a product (any source, no
     * random sampling) — used to validate a bundle request.
     *
     * @return int[]
     */
    private function candidate_ids( $product, array $s ): array {
        $pid = $product->get_id();
        $ids = array_map( 'absint', array_filter( explode( ',', (string) ( $s['manual_product_ids'] ?? '' ) ) ) );
        $ids = array_merge( $ids, $this->get_copurchased( $pid, 20, absint( $s['analysis_period'] ) ), $product->get_cross_sell_ids() );
        if ( ! empty( $s['show_related'] ) ) {
            $ids = array_merge( $ids, wc_get_related_products( $pid, 100 ) );
        }
        return array_values( array_unique( array_diff( array_map( 'intval', $ids ), array( $pid ) ) ) );
    }

    /** Variations a suggestion can be added as. */
    public static function options( WC_Product $p ): array {
        return WSB_Picker::options( $p );
    }

    /** IDs this block may show (loaded together with the other blocks'). */
    public function related_ids( $product, array $config ): array {
        $s   = self::settings( $config );
        $max = absint( $s['max_products'] );
        $ids = array_map( 'absint', array_filter( explode( ',', (string) ( $s['manual_product_ids'] ?? '' ) ) ) );
        return array_slice( $ids ?: ( $this->get_copurchased( $product->get_id(), $max, absint( $s['analysis_period'] ) ) ?: $product->get_cross_sell_ids() ), 0, $max );
    }

    /**
     * Whether a suggestion can be added with one click: visible, purchasable,
     * in stock and either simple or with options the shopper can pick in the
     * block itself.
     */
    public static function can_bundle( $p ): bool {
        return $p instanceof WC_Product
            && $p->is_visible()
            && $p->is_purchasable()
            && $p->is_in_stock()
            && ( $p->is_type( 'variable' ) ? (bool) self::options( $p ) : $p->supports( 'ajax_add_to_cart' ) );
    }

    /**
     * Products most often bought in the same orders as this one.
     *
     * One indexed query on WooCommerce's order-product lookup table (all
     * orders of the period, HPOS-safe); falls back to the order CRUD on
     * stores without analytics tables. Cached 6 hours.
     */
    public function get_copurchased( int $pid, int $max, int $days ): array {
        global $wpdb;

        $key = 'wsb_bt_' . $pid . '_' . $days;
        $cached = get_transient( $key );
        if ( is_array( $cached ) ) return array_slice( $cached, 0, $max );

        $since  = gmdate( 'Y-m-d H:i:s', time() - $days * DAY_IN_SECONDS );
        $lookup = $wpdb->prefix . 'wc_order_product_lookup';
        $stats  = $wpdb->prefix . 'wc_order_stats';
        $result = array();

        // phpcs:ignore WordPress.DB.DirectDatabaseQuery
        if ( $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $lookup ) ) === $lookup ) {
            // phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared
            $result = array_map( 'intval', (array) $wpdb->get_col( $wpdb->prepare(
                "SELECT l.product_id
                 FROM {$lookup} l
                 INNER JOIN {$lookup} mine ON mine.order_id = l.order_id AND mine.product_id = %d
                 INNER JOIN {$stats} s ON s.order_id = l.order_id
                 WHERE l.product_id <> %d
                   AND l.date_created >= %s
                   AND s.status IN ('wc-completed','wc-processing')
                 GROUP BY l.product_id
                 ORDER BY COUNT(DISTINCT l.order_id) DESC
                 LIMIT 20",
                $pid, $pid, $since
            ) ) );
        }

        if ( ! $result ) {
            $orders = wc_get_orders( array(
                'status' => array( 'wc-completed', 'wc-processing' ),
                'date_after' => gmdate( 'Y-m-d', time() - $days * DAY_IN_SECONDS ), 'limit' => 200, 'return' => 'objects',
            ) );
            $co = array();
            foreach ( $orders as $order ) {
                $pids = array();
                foreach ( $order->get_items() as $item ) $pids[] = (int) $item->get_product_id();
                if ( ! in_array( $pid, $pids, true ) ) continue;
                foreach ( array_unique( $pids ) as $p ) {
                    if ( $p !== $pid ) $co[ $p ] = ( $co[ $p ] ?? 0 ) + 1;
                }
            }
            arsort( $co );
            $result = array_slice( array_keys( $co ), 0, 20 );
        }

        set_transient( $key, $result, 6 * HOUR_IN_SECONDS );
        return array_slice( $result, 0, $max );
    }

    /**
     * Warm post, meta and term caches for a set of product IDs.
     *
     * wc_get_product() on a cold cache costs several queries per product.
     * Priming the whole candidate list first collapses that into a handful
     * of queries regardless of how many products are suggested.
     *
     * @param array $ids Product IDs.
     */
    private static function prime_products( array $ids ): void {
        WSB_Products::prime( $ids );
        WSB_Products::prime_variations( $ids );
    }
}
