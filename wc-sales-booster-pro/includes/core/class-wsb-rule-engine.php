<?php
/**
 * Rule evaluation engine.
 *
 * Evaluates conditions against product, user, cart, and context data
 * to determine whether a module should be displayed.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Rule_Engine {

    /** @var WSB_Cache_Manager */
    private $cache;

    /** @var array Registered condition evaluators. */
    private $evaluators = array();

    /** @var array Runtime context cache. */
    private $context = array();

    public function __construct( WSB_Cache_Manager $cache ) {
        $this->cache = $cache;
        $this->register_default_evaluators();
    }

    /**
     * Evaluate a full rule set for a module.
     *
     * @param array       $rule    Rule JSON (decoded).
     * @param WC_Product  $product Product object.
     * @return bool Whether the module should display.
     */
    public function evaluate( array $rule, $product ): bool {
        // No rules = always show (default behavior).
        if ( empty( $rule ) ) {
            return true;
        }

        if ( isset( $rule['status'] ) && 'active' !== $rule['status'] ) {
            return false;
        }

        // Check schedule first.
        if ( ! empty( $rule['schedule'] ) && ! $this->evaluate_schedule( $rule['schedule'] ) ) {
            return false;
        }

        // Evaluate exclusions — if any exclusion matches, hide the module.
        if ( ! empty( $rule['exclusions']['rules'] ) ) {
            $excluded = $this->evaluate_group( $rule['exclusions'], $product );
            if ( $excluded ) {
                return false;
            }
        }

        // No conditions = show everywhere.
        if ( empty( $rule['conditions']['groups'] ) ) {
            return true;
        }

        $logic = isset( $rule['logic'] ) ? $rule['logic'] : 'show_when';
        $match = $this->evaluate_conditions( $rule['conditions'], $product );

        return 'show_when' === $logic ? $match : ! $match;
    }

    /**
     * Evaluate condition groups (OR relation between groups).
     *
     * @param array      $conditions Conditions config.
     * @param WC_Product $product    Product.
     * @return bool
     */
    private function evaluate_conditions( array $conditions, $product ): bool {
        $relation = isset( $conditions['relation'] ) ? strtoupper( $conditions['relation'] ) : 'OR';
        $groups   = isset( $conditions['groups'] ) ? $conditions['groups'] : array();

        if ( empty( $groups ) ) {
            return true;
        }

        foreach ( $groups as $group ) {
            $result = $this->evaluate_group( $group, $product );

            if ( 'OR' === $relation && $result ) {
                return true;
            }
            if ( 'AND' === $relation && ! $result ) {
                return false;
            }
        }

        return 'AND' === $relation;
    }

    /**
     * Evaluate a single group (AND relation between rules within a group).
     *
     * @param array      $group   Group config.
     * @param WC_Product $product Product.
     * @return bool
     */
    private function evaluate_group( array $group, $product ): bool {
        $relation = isset( $group['relation'] ) ? strtoupper( $group['relation'] ) : 'AND';
        $rules    = isset( $group['rules'] ) ? $group['rules'] : array();

        if ( empty( $rules ) ) {
            return true;
        }

        foreach ( $rules as $rule ) {
            $result = $this->evaluate_single( $rule, $product );

            if ( 'AND' === $relation && ! $result ) {
                return false;
            }
            if ( 'OR' === $relation && $result ) {
                return true;
            }
        }

        return 'AND' === $relation;
    }

    /**
     * Evaluate a single condition.
     *
     * @param array      $condition Condition config.
     * @param WC_Product $product   Product.
     * @return bool
     */
    /** Conditions whose value is Yes / No. */
    const BOOLEAN_TYPES = array( 'on_sale', 'is_featured', 'is_virtual', 'is_downloadable', 'user_logged_in', 'is_returning_customer', 'has_purchased_product' );

    /** Conditions about the product on the page. */
    const PRODUCT_TYPES = array(
        'product_specific', 'category', 'tag', 'product_type', 'stock_status', 'stock_quantity', 'price', 'on_sale',
        'total_sales', 'review_average', 'review_count', 'is_featured', 'sku', 'weight', 'is_virtual',
        'is_downloadable', 'custom_field', 'has_purchased_product',
    );

    private function evaluate_single( array $condition, $product ): bool {
        $type = isset( $condition['type'] ) ? $condition['type'] : '';

        // Pages without a product (home, cart, blog…): "category is X" is not
        // met there; "category is not X" is.
        if ( ! $product instanceof WC_Product && in_array( $type, self::PRODUCT_TYPES, true ) ) {
            return in_array( $condition['operator'] ?? 'is', array( 'is_not', 'has_not', 'not_exists', 'not_contains' ), true );
        }

        if ( ! isset( $this->evaluators[ $type ] ) ) {
            return true; // Unknown condition types pass by default.
        }

        $operator = isset( $condition['operator'] ) ? $condition['operator'] : 'is';
        $value    = isset( $condition['value'] ) ? $condition['value'] : null;

        // Yes/No conditions: the builder shows "Yes" until changed, so an
        // empty value means Yes; "false" / "0" / "no" (imported configs)
        // mean No. A bare string "false" used to count as true.
        if ( in_array( $type, self::BOOLEAN_TYPES, true ) ) {
            $value = ( null === $value || '' === $value ) ? true : ! in_array( strtolower( is_bool( $value ) ? ( $value ? 'true' : 'false' ) : (string) $value ), array( 'false', '0', 'no', 'off' ), true );
        }

        return call_user_func( $this->evaluators[ $type ], $product, $operator, $value, $this->get_context() );
    }

    /**
     * Evaluate schedule constraints.
     *
     * @param array $schedule Schedule config.
     * @return bool
     */
    private function evaluate_schedule( array $schedule ): bool {
        $now = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp

        // Date range.
        if ( ! empty( $schedule['start'] ) ) {
            $start = strtotime( $schedule['start'] );
            if ( $now < $start ) {
                return false;
            }
        }

        if ( ! empty( $schedule['end'] ) ) {
            $end = strtotime( $schedule['end'] );
            if ( $now > $end ) {
                return false;
            }
        }

        // Day of week (1=Mon, 7=Sun).
        if ( ! empty( $schedule['days'] ) ) {
            $current_day = (int) current_time( 'N' );
            if ( ! in_array( $current_day, array_map( 'intval', (array) $schedule['days'] ), true ) ) {
                return false;
            }
        }

        // Hours range.
        if ( ! empty( $schedule['hours']['from'] ) && ! empty( $schedule['hours']['to'] ) ) {
            $current_time = current_time( 'H:i' );
            if ( $current_time < $schedule['hours']['from'] || $current_time > $schedule['hours']['to'] ) {
                return false;
            }
        }

        return true;
    }

    /**
     * Get context data (user, cart, page).
     *
     * @return array
     */
    private function get_context(): array {
        if ( ! empty( $this->context ) ) {
            // Cart data is refreshed on every read: the context may have been
            // built before WC()->cart existed, and the cart changes mid-request.
            $this->refresh_cart_context();
            return $this->context;
        }

        $this->context = array(
            'user_id'       => get_current_user_id(),
            'user_logged_in' => is_user_logged_in(),
            'user_roles'    => is_user_logged_in() ? wp_get_current_user()->roles : array(),
            'device_type'   => $this->detect_device(),
            'is_product'    => is_product(),
            'is_shop'       => is_shop(),
            'is_category'   => is_product_category(),
            'current_url'   => isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '',
            'referrer'      => wp_get_referer() ?: '',
        );

        // Geolocation data (auto-detect: cookie → Cloudflare → server headers → WC GeoIP).
        $geo = $this->detect_geo();
        $this->context['visitor_country'] = $geo['country_code'];
        $this->context['visitor_state']   = $geo['state'];
        $this->context['visitor_city']    = $geo['city'];

        $this->refresh_cart_context();

        return $this->context;
    }

    /**
     * Refresh the cart slice of the context.
     *
     * Kept separate from the rest of the context because the cart is the only
     * part that changes during a request (and may not exist when the context
     * is first built).
     */
    private function refresh_cart_context(): void {
        if ( ! function_exists( 'WC' ) || ! WC()->cart ) {
            return;
        }

        $cart = WC()->cart;

        $this->context['cart_total']       = (float) $cart->get_cart_contents_total();
        $this->context['cart_item_count']  = $cart->get_cart_contents_count();
        $this->context['cart_product_ids'] = array_map( static function ( $item ) {
            return (int) $item['product_id'];
        }, $cart->get_cart() );
        $this->context['cart_coupons']     = $cart->get_applied_coupons();
    }

    /**
     * Detect device type from user agent.
     *
     * @return string desktop|tablet|mobile
     */
    private function detect_device(): string {
        if ( ! isset( $_SERVER['HTTP_USER_AGENT'] ) ) {
            return 'desktop';
        }

        $ua = sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );

        if ( preg_match( '/Mobile|Android.*Mobile|iPhone|iPod/i', $ua ) ) {
            return 'mobile';
        }
        if ( preg_match( '/iPad|Android(?!.*Mobile)|Tablet/i', $ua ) ) {
            return 'tablet';
        }

        return 'desktop';
    }

    /**
     * Register an external condition evaluator.
     *
     * @param string   $type     Condition type ID.
     * @param callable $callback Evaluator callback(product, operator, value, context).
     */
    public function register_evaluator( string $type, callable $callback ): void {
        $this->evaluators[ $type ] = $callback;
    }

    /**
     * Get the condition types registry for the admin UI.
     *
     * @return array
     */
    public function get_condition_types(): array {
        return array(
            // Product conditions.
            array(
                'id'       => 'product_specific',
                'label'    => __( 'Specific Product', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is', 'is_not' ),
                'valueType' => 'product_search',
            ),
            array(
                'id'       => 'category',
                'label'    => __( 'Category', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is', 'is_not', 'contains' ),
                'valueType' => 'category_picker',
            ),
            array(
                'id'       => 'tag',
                'label'    => __( 'Tag', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is', 'is_not', 'contains' ),
                'valueType' => 'tag_picker',
            ),
            array(
                'id'       => 'product_type',
                'label'    => __( 'Product Type', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is', 'is_not' ),
                'valueType' => 'select',
                'valueOptions' => array( 'simple', 'variable', 'grouped', 'external' ),
            ),
            array(
                'id'       => 'stock_status',
                'label'    => __( 'Stock Status', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is' ),
                'valueType' => 'select',
                'valueOptions' => array( 'instock', 'outofstock', 'onbackorder' ),
            ),
            array(
                'id'       => 'stock_quantity',
                'label'    => __( 'Stock Quantity', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'gt', 'lt', 'between', 'eq' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'price',
                'label'    => __( 'Price', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'gt', 'lt', 'between', 'eq' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'on_sale',
                'label'    => __( 'On Sale', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is' ),
                'valueType' => 'boolean',
            ),
            array(
                'id'       => 'total_sales',
                'label'    => __( 'Total Sales', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'gt', 'lt' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'review_average',
                'label'    => __( 'Review Average', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'gt', 'lt', 'between' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'review_count',
                'label'    => __( 'Review Count', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'gt', 'lt' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'is_featured',
                'label'    => __( 'Is Featured', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is' ),
                'valueType' => 'boolean',
            ),
            array(
                'id'       => 'sku',
                'label'    => __( 'SKU', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is', 'contains', 'starts_with' ),
                'valueType' => 'text',
            ),
            array(
                'id'       => 'shipping_class',
                'label'    => __( 'Shipping Class', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is', 'is_not' ),
                'valueType' => 'select',
            ),
            array(
                'id'       => 'weight',
                'label'    => __( 'Weight', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'gt', 'lt' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'is_virtual',
                'label'    => __( 'Is Virtual', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is' ),
                'valueType' => 'boolean',
            ),
            array(
                'id'       => 'is_downloadable',
                'label'    => __( 'Is Downloadable', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'is' ),
                'valueType' => 'boolean',
            ),
            array(
                'id'       => 'custom_field',
                'label'    => __( 'Custom Field', 'wsb-pro' ),
                'category' => 'product',
                'operators' => array( 'exists', 'not_exists', 'value_is' ),
                'valueType' => 'key_value',
            ),
            // User conditions.
            array(
                'id'       => 'user_logged_in',
                'label'    => __( 'User Logged In', 'wsb-pro' ),
                'category' => 'user',
                'operators' => array( 'is' ),
                'valueType' => 'boolean',
            ),
            array(
                'id'       => 'user_role',
                'label'    => __( 'User Role', 'wsb-pro' ),
                'category' => 'user',
                'operators' => array( 'is', 'is_not' ),
                'valueType' => 'role_picker',
            ),
            array(
                'id'       => 'is_returning_customer',
                'label'    => __( 'Returning Customer', 'wsb-pro' ),
                'category' => 'user',
                'operators' => array( 'is' ),
                'valueType' => 'boolean',
            ),
            array(
                'id'       => 'total_spent',
                'label'    => __( 'Total Spent', 'wsb-pro' ),
                'category' => 'user',
                'operators' => array( 'gt', 'lt' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'order_count',
                'label'    => __( 'Order Count', 'wsb-pro' ),
                'category' => 'user',
                'operators' => array( 'gt', 'lt' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'device_type',
                'label'    => __( 'Device Type', 'wsb-pro' ),
                'category' => 'user',
                'operators' => array( 'is' ),
                'valueType' => 'select',
                'valueOptions' => array( 'desktop', 'tablet', 'mobile' ),
            ),
            // Time conditions.
            array(
                'id'       => 'date_range',
                'label'    => __( 'Date Range', 'wsb-pro' ),
                'category' => 'time',
                'operators' => array( 'between' ),
                'valueType' => 'date_range',
            ),
            array(
                'id'       => 'day_of_week',
                'label'    => __( 'Day of Week', 'wsb-pro' ),
                'category' => 'time',
                'operators' => array( 'is', 'is_not' ),
                'valueType' => 'multiselect',
                'valueOptions' => array( 'mon', 'tue', 'wed', 'thu', 'fri', 'sat', 'sun' ),
            ),
            array(
                'id'       => 'time_of_day',
                'label'    => __( 'Time of Day', 'wsb-pro' ),
                'category' => 'time',
                'operators' => array( 'between' ),
                'valueType' => 'time_range',
            ),
            // Cart conditions.
            array(
                'id'       => 'cart_total',
                'label'    => __( 'Cart Total', 'wsb-pro' ),
                'category' => 'cart',
                'operators' => array( 'gt', 'lt', 'between' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'cart_item_count',
                'label'    => __( 'Cart Item Count', 'wsb-pro' ),
                'category' => 'cart',
                'operators' => array( 'gt', 'lt' ),
                'valueType' => 'number',
            ),
            array(
                'id'       => 'cart_has_coupon',
                'label'    => __( 'Cart Has Coupon', 'wsb-pro' ),
                'category' => 'cart',
                'operators' => array( 'has', 'has_not' ),
                'valueType' => 'text',
            ),
            // Page conditions.
            array(
                'id'       => 'page_type',
                'label'    => __( 'Page Type', 'wsb-pro' ),
                'category' => 'page',
                'operators' => array( 'is' ),
                'valueType' => 'select',
                'valueOptions' => array( 'product', 'archive', 'cart', 'checkout', 'category' ),
            ),
            array(
                'id'       => 'url_contains',
                'label'    => __( 'URL Contains', 'wsb-pro' ),
                'category' => 'page',
                'operators' => array( 'contains', 'not_contains' ),
                'valueType' => 'text',
            ),
        );
    }

    /**
     * Register all default condition evaluators.
     */
    private function register_default_evaluators(): void {
        // Product-specific.
        // IDs arrive from the React admin as JSON strings; normalise both sides
        // to integers so strict comparison actually matches.
        $this->evaluators['product_specific'] = static function ( $product, $op, $value, $ctx = array() ) {
            $ids   = self::to_int_list( $value );
            $match = in_array( (int) $product->get_id(), $ids, true )
                     || ( $product->get_parent_id() && in_array( (int) $product->get_parent_id(), $ids, true ) );
            return 'is_not' === $op ? ! $match : $match;
        };

        // Category.
        $this->evaluators['category'] = static function ( $product, $op, $value, $ctx = array() ) {
            $pid   = $product->get_parent_id() ?: $product->get_id();
            $cats  = array_map( 'intval', (array) wc_get_product_cat_ids( $pid ) );
            $ids   = self::to_int_list( $value );
            $match = ! empty( array_intersect( $cats, $ids ) );

            if ( 'is_not' === $op ) return ! $match;
            return $match;
        };

        // Tag.
        $this->evaluators['tag'] = static function ( $product, $op, $value, $ctx = array() ) {
            $pid   = $product->get_parent_id() ?: $product->get_id();
            $terms = wp_get_post_terms( $pid, 'product_tag', array( 'fields' => 'ids' ) );
            $tags  = is_wp_error( $terms ) ? array() : array_map( 'intval', $terms );
            $ids   = self::to_int_list( $value );
            $match = ! empty( array_intersect( $tags, $ids ) );
            return 'is_not' === $op ? ! $match : $match;
        };

        // Product type.
        $this->evaluators['product_type'] = static function ( $product, $op, $value, $ctx = array() ) {
            $match = $product->get_type() === $value;
            return 'is_not' === $op ? ! $match : $match;
        };

        // Stock status.
        $this->evaluators['stock_status'] = static function ( $product, $op, $value, $ctx = array() ) {
            return $product->get_stock_status() === $value;
        };

        // Stock quantity.
        $this->evaluators['stock_quantity'] = static function ( $product, $op, $value, $ctx = array() ) {
            $qty = $product->get_stock_quantity();
            if ( null === $qty ) return false;
            return self::compare_number( $qty, $op, $value );
        };

        // Price.
        $this->evaluators['price'] = static function ( $product, $op, $value, $ctx = array() ) {
            $price = (float) $product->get_price();
            return self::compare_number( $price, $op, $value );
        };

        // On sale.
        $this->evaluators['on_sale'] = static function ( $product, $op, $value, $ctx = array() ) {
            $is_on_sale = $product->is_on_sale();
            return $value ? $is_on_sale : ! $is_on_sale;
        };

        // Total sales.
        $this->evaluators['total_sales'] = static function ( $product, $op, $value, $ctx = array() ) {
            $sales = (int) $product->get_total_sales();
            return self::compare_number( $sales, $op, $value );
        };

        // Review average.
        $this->evaluators['review_average'] = static function ( $product, $op, $value, $ctx = array() ) {
            $avg = (float) $product->get_average_rating();
            return self::compare_number( $avg, $op, $value );
        };

        // Review count.
        $this->evaluators['review_count'] = static function ( $product, $op, $value, $ctx = array() ) {
            $count = (int) $product->get_review_count();
            return self::compare_number( $count, $op, $value );
        };

        // Is featured.
        $this->evaluators['is_featured'] = static function ( $product, $op, $value, $ctx = array() ) {
            return $product->is_featured() === (bool) $value;
        };

        // SKU.
        $this->evaluators['sku'] = static function ( $product, $op, $value, $ctx = array() ) {
            $sku   = (string) $product->get_sku();
            $value = self::to_string( $value );
            if ( '' === $value ) return false;
            if ( 'is' === $op ) return $sku === $value;
            if ( 'contains' === $op ) return false !== strpos( $sku, $value );
            if ( 'starts_with' === $op ) return 0 === strpos( $sku, $value );
            return false;
        };

        // Weight.
        $this->evaluators['weight'] = static function ( $product, $op, $value, $ctx = array() ) {
            $weight = (float) $product->get_weight();
            return self::compare_number( $weight, $op, $value );
        };

        // Is virtual.
        $this->evaluators['is_virtual'] = static function ( $product, $op, $value, $ctx = array() ) {
            return $product->is_virtual() === (bool) $value;
        };

        // Is downloadable.
        $this->evaluators['is_downloadable'] = static function ( $product, $op, $value, $ctx = array() ) {
            return $product->is_downloadable() === (bool) $value;
        };

        // Custom field.
        $this->evaluators['custom_field'] = static function ( $product, $op, $value, $ctx = array() ) {
            $key = is_array( $value ) ? ( $value['key'] ?? '' ) : $value;
            $meta = get_post_meta( $product->get_id(), $key, true );
            if ( 'exists' === $op ) return '' !== $meta && false !== $meta;
            if ( 'not_exists' === $op ) return '' === $meta || false === $meta;
            if ( 'value_is' === $op ) return $meta === ( $value['value'] ?? '' );
            return false;
        };

        // User logged in.
        $this->evaluators['user_logged_in'] = static function ( $product, $op, $value, $ctx ) {
            return $ctx['user_logged_in'] === (bool) $value;
        };

        // User role.
        $this->evaluators['user_role'] = static function ( $product, $op, $value, $ctx ) {
            $roles = (array) $value;
            $match = ! empty( array_intersect( $ctx['user_roles'], $roles ) );
            return 'is_not' === $op ? ! $match : $match;
        };

        // Returning customer.
        $this->evaluators['is_returning_customer'] = static function ( $product, $op, $value, $ctx ) {
            if ( ! $ctx['user_logged_in'] ) return ! (bool) $value;
            $customer = new WC_Customer( $ctx['user_id'] );
            $is_returning = $customer->get_order_count() > 0;
            return $is_returning === (bool) $value;
        };

        // Total spent.
        $this->evaluators['total_spent'] = static function ( $product, $op, $value, $ctx ) {
            if ( ! $ctx['user_logged_in'] ) return false;
            $customer = new WC_Customer( $ctx['user_id'] );
            return self::compare_number( (float) $customer->get_total_spent(), $op, $value );
        };

        // Order count.
        $this->evaluators['order_count'] = static function ( $product, $op, $value, $ctx ) {
            if ( ! $ctx['user_logged_in'] ) return false;
            $customer = new WC_Customer( $ctx['user_id'] );
            return self::compare_number( $customer->get_order_count(), $op, $value );
        };

        // Device type.
        $this->evaluators['device_type'] = static function ( $product, $op, $value, $ctx ) {
            return $ctx['device_type'] === $value;
        };

        // Date range — compares timestamps so date+time values ("2026-07-31T14:00"
        // from the admin's datetime-local input) are honoured, not just the date.
        $this->evaluators['date_range'] = static function ( $product, $op, $value, $ctx = array() ) {
            if ( ! is_array( $value ) ) {
                return true;
            }

            $now   = (int) current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp
            $start = ! empty( $value['start'] ) ? strtotime( (string) $value['start'] ) : false;
            $end   = ! empty( $value['end'] ) ? strtotime( (string) $value['end'] ) : false;

            // A date with no time component ends at 23:59:59, not 00:00:00.
            if ( $end && ! preg_match( '/[T ]\d{1,2}:\d{2}/', (string) $value['end'] ) ) {
                $end += DAY_IN_SECONDS - 1;
            }

            if ( $start && $now < $start ) {
                return false;
            }
            if ( $end && $now > $end ) {
                return false;
            }

            return true;
        };

        // Day of week.
        $this->evaluators['day_of_week'] = static function ( $product, $op, $value, $ctx = array() ) {
            $day_map = array( 'mon' => 1, 'tue' => 2, 'wed' => 3, 'thu' => 4, 'fri' => 5, 'sat' => 6, 'sun' => 7 );
            $current = (int) current_time( 'N' );
            // The admin panel stores ISO day numbers (1-7); older configs use 'mon'..'sun'.
            $days = array_map( static function ( $d ) use ( $day_map ) {
                if ( is_numeric( $d ) ) {
                    return (int) $d;
                }
                return $day_map[ strtolower( substr( (string) $d, 0, 3 ) ) ] ?? 0;
            }, (array) $value );
            $match = in_array( $current, $days, true );
            return 'is_not' === $op ? ! $match : $match;
        };

        // Time of day.
        $this->evaluators['time_of_day'] = static function ( $product, $op, $value, $ctx = array() ) {
            $now  = current_time( 'H:i' );
            $from = $value['start'] ?? $value['from'] ?? '00:00';
            $to   = $value['end'] ?? $value['to'] ?? '23:59';
            // A window like 22:00-02:00 crosses midnight.
            if ( $from > $to ) {
                return $now >= $from || $now <= $to;
            }
            return $now >= $from && $now <= $to;
        };

        // Cart total.
        $this->evaluators['cart_total'] = static function ( $product, $op, $value, $ctx ) {
            $total = $ctx['cart_total'] ?? 0;
            return self::compare_number( $total, $op, $value );
        };

        // Cart item count.
        $this->evaluators['cart_item_count'] = static function ( $product, $op, $value, $ctx ) {
            $count = $ctx['cart_item_count'] ?? 0;
            return self::compare_number( $count, $op, $value );
        };

        // Cart has coupon.
        $this->evaluators['cart_has_coupon'] = static function ( $product, $op, $value, $ctx ) {
            $coupons = (array) ( $ctx['cart_coupons'] ?? array() );
            $code    = strtolower( self::to_string( $value ) );
            if ( '' === $code ) {
                $match = ! empty( $coupons );
            } else {
                $match = in_array( $code, array_map( 'strtolower', $coupons ), true );
            }
            return 'has_not' === $op ? ! $match : $match;
        };

        // Page type.
        $this->evaluators['page_type'] = static function ( $product, $op, $value, $ctx ) {
            $map = array(
                'product'  => $ctx['is_product'] ?? false,
                'archive'  => $ctx['is_shop'] ?? false,
                'category' => $ctx['is_category'] ?? false,
                'cart'     => function_exists( 'is_cart' ) && is_cart(),
                'checkout' => function_exists( 'is_checkout' ) && is_checkout(),
            );
            return ! empty( $map[ $value ] );
        };

        // URL contains.
        $this->evaluators['url_contains'] = static function ( $product, $op, $value, $ctx ) {
            $needle = self::to_string( $value );
            if ( '' === $needle ) return true;
            $url   = (string) ( $ctx['current_url'] ?? '' );
            $match = false !== strpos( $url, $needle );
            return 'not_contains' === $op ? ! $match : $match;
        };

        // Visitor country (geolocation).
        $this->evaluators['visitor_country'] = static function ( $product, $op, $value, $ctx ) {
            $code  = strtoupper( $ctx['visitor_country'] ?? '' );
            $codes = array_map( 'strtoupper', (array) $value );
            $match = in_array( $code, $codes, true );
            return 'is_not' === $op ? ! $match : $match;
        };

        // Visitor state.
        $this->evaluators['visitor_state'] = static function ( $product, $op, $value, $ctx ) {
            $needle = strtolower( self::to_string( $value ) );
            if ( '' === $needle ) return true;
            $state = strtolower( (string) ( $ctx['visitor_state'] ?? '' ) );
            $match = false !== strpos( $state, $needle );
            return 'is_not' === $op ? ! $match : $match;
        };

        // Visitor city.
        $this->evaluators['visitor_city'] = static function ( $product, $op, $value, $ctx ) {
            $needle = strtolower( self::to_string( $value ) );
            if ( '' === $needle ) return true;
            $city  = strtolower( (string) ( $ctx['visitor_city'] ?? '' ) );
            $match = false !== strpos( $city, $needle );
            return 'is_not' === $op ? ! $match : $match;
        };
    }

    /**
     * Normalise a rule value into a list of integers.
     *
     * Values arrive from the React admin as JSON, where IDs are frequently
     * strings. Strict comparisons need both sides to be real integers.
     *
     * @param mixed $value Raw rule value.
     * @return int[]
     */
    private static function to_int_list( $value ): array {
        if ( null === $value || '' === $value ) {
            return array();
        }
        if ( is_string( $value ) && false !== strpos( $value, ',' ) ) {
            $value = explode( ',', $value );
        }
        return array_values( array_filter( array_map( 'intval', (array) $value ) ) );
    }

    /**
     * Normalise a rule value into a scalar string.
     *
     * Guards the string evaluators against array values, which would raise a
     * TypeError on PHP 8 and take down the whole page.
     *
     * @param mixed $value Raw rule value.
     * @return string
     */
    private static function to_string( $value ): string {
        if ( is_array( $value ) ) {
            $value = reset( $value );
        }
        if ( is_scalar( $value ) ) {
            return (string) $value;
        }
        return '';
    }

    /**
     * Numeric comparison helper.
     *
     * @param float       $actual   Actual value.
     * @param string      $operator Operator.
     * @param mixed       $value    Expected value(s).
     * @return bool
     */
    /**
     * Detect visitor geolocation.
     *
     * Tries sources in order: cookie cache → Cloudflare → server headers → WC GeoIP.
     * Does NOT call external APIs during page load (would add latency).
     *
     * @return array {country_code, state, city}
     */
    private function detect_geo(): array {
        $data = array( 'country_code' => '', 'state' => '', 'city' => '' );

        // 1. Cookie cache.
        if ( isset( $_COOKIE['wsb_geo'] ) ) {
            $cached = json_decode( sanitize_text_field( wp_unslash( $_COOKIE['wsb_geo'] ) ), true );
            if ( is_array( $cached ) && ! empty( $cached['country_code'] ) ) {
                return array(
                    'country_code' => sanitize_text_field( $cached['country_code'] ),
                    'state'        => sanitize_text_field( $cached['state'] ?? '' ),
                    'city'         => sanitize_text_field( $cached['city'] ?? '' ),
                );
            }
        }

        // 2. Cloudflare CF-IPCountry header.
        if ( isset( $_SERVER['HTTP_CF_IPCOUNTRY'] ) ) {
            $code = sanitize_text_field( wp_unslash( $_SERVER['HTTP_CF_IPCOUNTRY'] ) );
            if ( $code && 'XX' !== $code && 'T1' !== $code ) {
                $data['country_code'] = strtoupper( $code );
                return $data;
            }
        }

        // 3. Server GeoIP headers (Cloudways, Kinsta, etc.).
        foreach ( array( 'GEOIP_COUNTRY_CODE', 'HTTP_X_COUNTRY_CODE', 'HTTP_X_GEO_COUNTRY' ) as $h ) {
            if ( ! empty( $_SERVER[ $h ] ) ) {
                $code = sanitize_text_field( wp_unslash( $_SERVER[ $h ] ) );
                if ( strlen( $code ) === 2 ) {
                    $data['country_code'] = strtoupper( $code );
                    if ( ! empty( $_SERVER['GEOIP_REGION'] ) ) {
                        $data['state'] = sanitize_text_field( wp_unslash( $_SERVER['GEOIP_REGION'] ) );
                    }
                    if ( ! empty( $_SERVER['GEOIP_CITY'] ) ) {
                        $data['city'] = sanitize_text_field( wp_unslash( $_SERVER['GEOIP_CITY'] ) );
                    }
                    return $data;
                }
            }
        }

        // 4. WooCommerce GeoIP / MaxMind — local database only. With its
        // defaults geolocate_ip() asks external services (public IP + geo
        // API) when there is no database: seconds of latency and a
        // transient written per new visitor IP during the page load.
        if ( class_exists( 'WC_Geolocation' ) ) {
            $geo = WC_Geolocation::geolocate_ip( '', false, false );
            if ( ! empty( $geo['country'] ) ) {
                $data['country_code'] = sanitize_text_field( $geo['country'] );
                $data['state']        = sanitize_text_field( $geo['state'] ?? '' );
                return $data;
            }
        }

        return $data;
    }

    private static function compare_number( float $actual, string $operator, $value ): bool {
        if ( 'between' === $operator ) {
            $min = is_array( $value ) ? (float) ( $value['min'] ?? $value[0] ?? 0 ) : 0;
            $max = is_array( $value ) ? (float) ( $value['max'] ?? $value[1] ?? 0 ) : 0;
            return $actual >= $min && $actual <= $max;
        }

        $expected = (float) ( is_array( $value ) ? ( $value['value'] ?? $value[0] ?? 0 ) : $value );

        switch ( $operator ) {
            case 'gt':
                return $actual > $expected;
            case 'lt':
                return $actual < $expected;
            case 'eq':
                return abs( $actual - $expected ) < 0.01;
            default:
                return false;
        }
    }
}
