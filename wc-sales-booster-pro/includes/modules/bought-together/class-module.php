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
            'added_text'         => __( '✓ Added!', 'wsb-pro' ),
            'manual_product_ids' => '',
            'show_related'       => false,
            'size'               => 'medium',
            'width'              => 'auto',
            'margin_top'         => 16,
            'margin_bottom'      => 16,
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
            'bg_color'      => '#FFFFFF',
            'border_color'  => '#E5E7EB',
            'accent_color'  => '#4F46E5',
            'text_color'    => '#111827',
            'price_color'   => '#111827',
            'btn_bg'        => '#4F46E5',
            'btn_text'      => '#FFFFFF',
            'border_radius' => '8',
            'padding'       => '16px',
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

        $discount     = floatval( $s['discount_percent'] );
        $all_products = array_merge( array( $product ), $suggestions );
        $total        = 0.0;
        foreach ( $all_products as $p ) $total += self::display_price( $p );
        $final_total = $discount > 0 ? $total - ( $total * $discount / 100 ) : $total;
        $save_text   = str_replace( '{percent}', $discount, $s['save_text'] );
        $style       = in_array( $d['style'], array( 'default', 'amazon', 'temu', 'aliexpress', 'mercadolibre' ), true ) ? $d['style'] : 'default';
        $layout      = 'vertical' === $d['layout'] ? 'vertical' : 'horizontal';
        $width_css   = 'auto' === $s['width'] ? '' : ( 'full' === $s['width'] ? 'width:100%;' : 'max-width:' . esc_attr( $s['width'] ) . ';' );

        $css = sprintf( 'margin-top:%dpx;margin-bottom:%dpx;%s', absint( $s['margin_top'] ), absint( $s['margin_bottom'] ), $width_css );

        // Custom colours drive the "default" style; platform presets keep their own palette.
        if ( 'default' === $style ) {
            $vars = array(
                '--wsb-bt-bg'       => $d['bg_color'],
                '--wsb-bt-border'   => $d['border_color'],
                '--wsb-bt-text'     => $d['text_color'],
                '--wsb-bt-price'    => $d['price_color'],
                '--wsb-bt-accent'   => $d['accent_color'],
                '--wsb-bt-btn-bg'   => $d['btn_bg'],
                '--wsb-bt-btn-text' => $d['btn_text'],
            );
            foreach ( $vars as $var => $value ) {
                $color = sanitize_hex_color( $value );
                if ( $color ) {
                    $css .= $var . ':' . $color . ';';
                }
            }
            $css .= '--wsb-bt-radius:' . absint( $d['border_radius'] ) . 'px;';
            $css .= '--wsb-bt-padding:' . ( in_array( $d['padding'], array( '8px', '16px', '24px' ), true ) ? $d['padding'] : '16px' ) . ';';
        }

        ?>
        <div class="wsb-bt wsb-bt--<?php echo esc_attr( $style ); ?> wsb-bt--<?php echo esc_attr( $layout ); ?> wsb-bt--size-<?php echo esc_attr( $s['size'] ); ?>"
             data-wsb-module="bought_together"
             data-wsb-bt-discount="<?php echo esc_attr( $discount ); ?>"
             style="<?php echo esc_attr( $css ); ?>">

            <h3 class="wsb-bt__title"><?php echo esc_html( $s['section_title'] ); ?></h3>

            <?php if ( 'amazon' === $style || 'default' === $style ) : // AMAZON/DEFAULT: horizontal images + checkboxes + "+" separators ?>
            <div class="wsb-bt__row">
                <?php foreach ( $all_products as $i => $p ) :
                    $is_current = $p->get_id() === $product->get_id();
                ?>
                    <?php if ( $i > 0 ) : ?><span class="wsb-bt__plus">+</span><?php endif; ?>
                    <div class="wsb-bt__card<?php echo $is_current ? ' wsb-bt__card--current' : ''; ?>"
                         <?php if ( $is_current && $p->is_type( 'variable' ) ) echo 'data-wsb-bt-variable="1"'; ?>
                         data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                         data-wsb-bt-price="<?php echo esc_attr( self::display_price( $p ) ); ?>">
                        <label class="wsb-bt__check">
                            <input type="checkbox" data-wsb-bt-check aria-label="<?php echo esc_attr( $p->get_name() ); ?>" checked <?php if ( $is_current ) echo 'disabled'; ?>>
                        </label>
                        <div class="wsb-bt__img"><?php echo $p->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore ?></div>
                        <p class="wsb-bt__name"><?php echo esc_html( $p->get_name() ); ?>
                            <?php if ( $is_current ) : ?><span class="wsb-bt__tag"><?php echo esc_html( $s['this_item_text'] ); ?></span><?php endif; ?>
                        </p>
                        <span class="wsb-bt__price"><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
                        <?php if ( ! $is_current ) self::option_select( $p ); ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php elseif ( 'temu' === $style ) : // TEMU: compact grid cards, discount badge prominent ?>
            <div class="wsb-bt__grid">
                <?php foreach ( $all_products as $p ) :
                    $is_current = $p->get_id() === $product->get_id();
                ?>
                    <div class="wsb-bt__card<?php echo $is_current ? ' wsb-bt__card--current' : ''; ?>"
                         <?php if ( $is_current && $p->is_type( 'variable' ) ) echo 'data-wsb-bt-variable="1"'; ?>
                         data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                         data-wsb-bt-price="<?php echo esc_attr( self::display_price( $p ) ); ?>">
                        <div class="wsb-bt__img"><?php echo $p->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore ?></div>
                        <span class="wsb-bt__price"><?php echo wp_kses_post( wc_price( self::display_price( $p ) ) ); ?></span>
                        <?php if ( $is_current ) : ?><span class="wsb-bt__tag"><?php echo esc_html( $s['this_item_text'] ); ?></span><?php endif; ?>
                        <?php if ( ! $is_current ) self::option_select( $p ); ?>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php elseif ( 'aliexpress' === $style ) : // ALIEXPRESS: vertical list, small images, red prices ?>
            <div class="wsb-bt__list">
                <?php foreach ( $all_products as $p ) :
                    $is_current = $p->get_id() === $product->get_id();
                ?>
                    <div class="wsb-bt__item<?php echo $is_current ? ' wsb-bt__item--current' : ''; ?>"
                         <?php if ( $is_current && $p->is_type( 'variable' ) ) echo 'data-wsb-bt-variable="1"'; ?>
                         data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                         data-wsb-bt-price="<?php echo esc_attr( self::display_price( $p ) ); ?>">
                        <label class="wsb-bt__check">
                            <input type="checkbox" data-wsb-bt-check aria-label="<?php echo esc_attr( $p->get_name() ); ?>" checked <?php if ( $is_current ) echo 'disabled'; ?>>
                        </label>
                        <div class="wsb-bt__img-sm"><?php echo $p->get_image( 'thumbnail' ); // phpcs:ignore ?></div>
                        <div class="wsb-bt__details">
                            <p class="wsb-bt__name"><?php echo esc_html( $p->get_name() ); ?>
                                <?php if ( $is_current ) : ?><span class="wsb-bt__tag"><?php echo esc_html( $s['this_item_text'] ); ?></span><?php endif; ?>
                            </p>
                            <?php if ( ! $is_current ) self::option_select( $p ); ?>
                        </div>
                        <span class="wsb-bt__price"><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
                    </div>
                <?php endforeach; ?>
            </div>

            <?php else : // MERCADOLIBRE / default: clean horizontal cards, no checkbox ?>
            <div class="wsb-bt__row">
                <?php foreach ( $all_products as $i => $p ) :
                    $is_current = $p->get_id() === $product->get_id();
                ?>
                    <?php if ( $i > 0 ) : ?><span class="wsb-bt__plus">+</span><?php endif; ?>
                    <div class="wsb-bt__card<?php echo $is_current ? ' wsb-bt__card--current' : ''; ?>"
                         <?php if ( $is_current && $p->is_type( 'variable' ) ) echo 'data-wsb-bt-variable="1"'; ?>
                         data-wsb-bt-product-id="<?php echo esc_attr( $p->get_id() ); ?>"
                         data-wsb-bt-price="<?php echo esc_attr( self::display_price( $p ) ); ?>">
                        <div class="wsb-bt__img"><?php echo $p->get_image( 'woocommerce_thumbnail' ); // phpcs:ignore ?></div>
                        <p class="wsb-bt__name"><?php echo esc_html( $p->get_name() ); ?></p>
                        <span class="wsb-bt__price"><?php echo wp_kses_post( $p->get_price_html() ); ?></span>
                        <?php if ( ! $is_current ) self::option_select( $p ); ?>
                    </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>

            <div class="wsb-bt__footer">
                <div class="wsb-bt__total">
                    <span class="wsb-bt__total-label"><?php echo esc_html( $s['total_text'] ); ?></span>
                    <?php if ( $discount > 0 ) : ?>
                    <del class="wsb-bt__total-regular" data-wsb-bt-regular><?php echo wp_kses_post( wc_price( $total ) ); ?></del>
                    <?php endif; ?>
                    <span class="wsb-bt__total-amount" data-wsb-bt-total><?php echo wp_kses_post( wc_price( $final_total ) ); ?></span>
                    <?php if ( $discount > 0 ) : ?>
                    <span class="wsb-bt__save"><?php echo esc_html( $save_text ); ?></span>
                    <?php endif; ?>
                </div>
                <p class="wsb-bt__note" data-wsb-bt-note role="status" hidden><?php esc_html_e( 'Choose the product options above first.', 'wsb-pro' ); ?></p>
                <button type="button" class="wsb-bt__btn" data-wsb-bt-add
                    data-wsb-bt-main="<?php echo esc_attr( $product->get_id() ); ?>"
                    data-wsb-bt-endpoint="<?php echo esc_attr( WC_AJAX::get_endpoint( self::ENDPOINT ) ); ?>"
                    data-wsb-bt-nonce="<?php echo esc_attr( wp_create_nonce( 'wsb_bt_add' ) ); ?>"
                    data-wsb-bt-adding="<?php echo esc_attr( $s['adding_text'] ); ?>"
                    data-wsb-bt-added="<?php echo esc_attr( $s['added_text'] ); ?>">
                    <?php echo esc_html( $s['button_text'] ); ?>
                </button>
            </div>
        </div>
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

    /**
     * Whether a suggestion can be added with one click: visible, purchasable,
     * in stock and either simple or with options the shopper can pick in the
     * block itself.
     */
    /**
     * Options of a variable suggestion: its variations that can be bought
     * now and are fully defined (one with an "Any size" attribute would need
     * a second choice, so it is left to its own product page).
     *
     * @return array<int,array{label:string,price:float}> Variation ID => option.
     */
    public static function options( WC_Product $p ): array {
        static $memo = array();
        if ( isset( $memo[ $p->get_id() ] ) ) {
            return $memo[ $p->get_id() ];
        }
        $children = array_slice( array_map( 'intval', $p->get_children() ), 0, 100 );
        _prime_post_caches( $children, true, true );

        // slug => name, from the parent's cached terms (no query per option).
        $names = array();
        foreach ( $p->get_attributes() as $attribute ) {
            if ( $attribute instanceof WC_Product_Attribute && $attribute->is_taxonomy() ) {
                $terms = get_the_terms( $p->get_id(), $attribute->get_name() );
                foreach ( is_array( $terms ) ? $terms : array() as $term ) {
                    $names[ 'attribute_' . sanitize_title( $attribute->get_name() ) ][ $term->slug ] = $term->name;
                }
            }
        }

        $out = array();
        foreach ( $children as $id ) {
            $v = wc_get_product( $id );
            if ( ! $v instanceof WC_Product_Variation || ! $v->variation_is_visible() || ! $v->is_purchasable() || ! $v->is_in_stock() ) {
                continue;
            }
            $attrs = $v->get_variation_attributes();
            if ( ! $attrs || in_array( '', array_map( 'strval', $attrs ), true ) ) {
                continue;
            }
            $label = array();
            foreach ( $attrs as $key => $value ) {
                $label[] = $names[ $key ][ $value ] ?? $value;
            }
            $out[ $id ] = array( 'label' => implode( ', ', $label ), 'price' => self::display_price( $v ) );
        }
        return $memo[ $p->get_id() ] = $out;
    }

    /** Option picker of a variable suggestion. */
    public static function option_select( WC_Product $p ): void {
        if ( ! $p->is_type( 'variable' ) ) {
            return;
        }
        $options = self::options( $p );
        $prices  = array_unique( array_map( 'strval', wp_list_pluck( $options, 'price' ) ) );
        ?>
        <select class="wsb-bt__option" data-wsb-bt-option
                aria-label="<?php echo esc_attr( __( 'Choose an option', 'wsb-pro' ) . ': ' . $p->get_name() ); ?>">
            <?php if ( count( $options ) > 1 ) : ?>
            <option value=""><?php esc_html_e( 'Choose an option', 'wsb-pro' ); ?></option>
            <?php endif; ?>
            <?php foreach ( $options as $id => $o ) : ?>
            <option value="<?php echo esc_attr( $id ); ?>" data-price="<?php echo esc_attr( $o['price'] ); ?>"><?php
                echo esc_html( $o['label'] . ( count( $prices ) > 1 ? ' – ' . html_entity_decode( wp_strip_all_tags( wc_price( $o['price'] ) ), ENT_QUOTES, 'UTF-8' ) : '' ) );
            ?></option>
            <?php endforeach; ?>
        </select>
        <?php
    }

    /** IDs this block may show (loaded together with the other blocks'). */
    public function related_ids( $product, array $config ): array {
        $s   = self::settings( $config );
        $max = absint( $s['max_products'] );
        $ids = array_map( 'absint', array_filter( explode( ',', (string) ( $s['manual_product_ids'] ?? '' ) ) ) );
        return array_slice( $ids ?: ( $this->get_copurchased( $product->get_id(), $max, absint( $s['analysis_period'] ) ) ?: $product->get_cross_sell_ids() ), 0, $max );
    }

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
