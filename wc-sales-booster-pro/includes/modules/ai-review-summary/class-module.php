<?php
/**
 * AI Review Summary Module
 *
 * Auto-generated summary of product reviews highlighting pros, cons, and
 * general opinion. Supports keyword extraction, manual text, and AI modes.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Ai_Review_Summary {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'ai_review_summary';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'mode'             => 'keyword',
        'min_reviews'      => 5,
        'editable_text'    => '',
        'update_frequency' => 'weekly',
        'design'           => 'card',
        'max_pros'         => 5,
        'max_cons'         => 5,
        'title'            => 'Review Summary',
        'colors'           => array(
            'background' => '#ffffff',
            'border'     => '#e5e7eb',
            'text'       => '#374151',
            'pros'       => '#10B981',
            'cons'       => '#F59E0B',
        ),
    );

    /**
     * Common positive keywords to detect in reviews.
     *
     * @var array
     */
    private $positive_keywords = array(
        'great', 'excellent', 'amazing', 'perfect', 'love', 'fantastic',
        'awesome', 'beautiful', 'quality', 'sturdy', 'comfortable', 'fast',
        'durable', 'reliable', 'recommend', 'wonderful', 'impressive',
        'lightweight', 'easy', 'good', 'best', 'solid', 'premium',
        'smooth', 'elegant', 'quick', 'soft', 'value', 'worth',
    );

    /**
     * Common negative keywords to detect in reviews.
     *
     * @var array
     */
    private $negative_keywords = array(
        'poor', 'bad', 'terrible', 'awful', 'cheap', 'broken', 'flimsy',
        'slow', 'disappointing', 'uncomfortable', 'fragile', 'defective',
        'waste', 'overpriced', 'difficult', 'heavy', 'loud', 'weak',
        'small', 'thin', 'wrong', 'damaged', 'useless', 'ugly',
        'horrible', 'worst', 'unreliable', 'complicated', 'stiff',
    );

    /**
     * Render the AI review summary on the frontend.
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

        $product_id  = $product->get_id();
        $review_count = $product->get_review_count();

        // Do not render if below minimum review threshold.
        if ( $review_count < absint( $config['min_reviews'] ) ) {
            return;
        }

        $summary_data = $this->get_summary_data( $product_id, $config );

        if ( empty( $summary_data ) ) {
            return;
        }

        $inline_style = sprintf(
            '--wsb-ars-bg:%s;--wsb-ars-border:%s;--wsb-ars-text:%s;--wsb-ars-pros:%s;--wsb-ars-cons:%s;',
            esc_attr( $colors['background'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['pros'] ),
            esc_attr( $colors['cons'] )
        );

        $design_class = 'wsb-ai-review-summary--' . sanitize_html_class( $config['design'] );

        ?>
        <div class="wsb-ai-review-summary <?php echo esc_attr( $design_class ); ?>"
             data-wsb-module="ai_review_summary"
             data-wsb-ai-review-summary
             data-product-id="<?php echo esc_attr( $product_id ); ?>"
             style="<?php echo $inline_style; ?>"
             role="region"
             aria-label="<?php esc_attr_e( 'Review summary', 'wsb-pro' ); ?>">

            <h3 class="wsb-ai-review-summary__title">
                <?php echo esc_html( $config['title'] ); ?>
            </h3>

            <?php if ( ! empty( $summary_data['summary'] ) ) : ?>
                <p class="wsb-ai-review-summary__text">
                    <?php echo esc_html( $summary_data['summary'] ); ?>
                </p>
            <?php endif; ?>

            <div class="wsb-ai-review-summary__lists">

                <?php if ( ! empty( $summary_data['pros'] ) ) : ?>
                    <div class="wsb-ai-review-summary__column wsb-ai-review-summary__column--pros">
                        <h4 class="wsb-ai-review-summary__list-title wsb-ai-review-summary__list-title--pros">
                            <?php esc_html_e( 'Pros', 'wsb-pro' ); ?>
                        </h4>
                        <ul class="wsb-ai-review-summary__list">
                            <?php foreach ( $summary_data['pros'] as $pro ) : ?>
                                <li class="wsb-ai-review-summary__item wsb-ai-review-summary__item--pro">
                                    <span class="wsb-ai-review-summary__icon" aria-hidden="true">&#10003;</span>
                                    <?php echo esc_html( $pro ); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

                <?php if ( ! empty( $summary_data['cons'] ) ) : ?>
                    <div class="wsb-ai-review-summary__column wsb-ai-review-summary__column--cons">
                        <h4 class="wsb-ai-review-summary__list-title wsb-ai-review-summary__list-title--cons">
                            <?php esc_html_e( 'Cons', 'wsb-pro' ); ?>
                        </h4>
                        <ul class="wsb-ai-review-summary__list">
                            <?php foreach ( $summary_data['cons'] as $con ) : ?>
                                <li class="wsb-ai-review-summary__item wsb-ai-review-summary__item--con">
                                    <span class="wsb-ai-review-summary__icon" aria-hidden="true">&#9888;</span>
                                    <?php echo esc_html( $con ); ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                <?php endif; ?>

            </div>

            <p class="wsb-ai-review-summary__meta">
                <?php
                printf(
                    /* translators: %d: number of reviews analyzed */
                    esc_html__( 'Based on %d customer reviews', 'wsb-pro' ),
                    absint( $review_count )
                );
                ?>
            </p>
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
            'review_count' => $product->get_review_count(),
            'avg_rating'   => $product->get_average_rating(),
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
     * Get or generate summary data for a product.
     *
     * @param int   $product_id Product ID.
     * @param array $config     Module configuration.
     * @return array Summary data with 'summary', 'pros', 'cons'.
     */
    private function get_summary_data( $product_id, $config ) {
        $mode = $config['mode'];

        if ( 'manual' === $mode ) {
            return $this->get_manual_summary( $config );
        }

        if ( 'ai' === $mode ) {
            return $this->get_ai_summary( $product_id, $config );
        }

        // Default: keyword mode.
        return $this->get_keyword_summary( $product_id, $config );
    }

    /**
     * Get manual summary from admin-configured text.
     *
     * @param array $config Module configuration.
     * @return array
     */
    private function get_manual_summary( $config ) {
        $text = isset( $config['editable_text'] ) ? $config['editable_text'] : '';

        if ( empty( $text ) ) {
            return array();
        }

        return array(
            'summary' => $text,
            'pros'    => array(),
            'cons'    => array(),
        );
    }

    /**
     * Get AI-generated summary (placeholder for API integration).
     *
     * @param int   $product_id Product ID.
     * @param array $config     Module configuration.
     * @return array
     */
    private function get_ai_summary( $product_id, $config ) {
        // Check for cached AI summary.
        $cache_key = 'wsb_ai_summary_' . $product_id;
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        // Placeholder: fall back to keyword mode when no AI API configured.
        $result = $this->get_keyword_summary( $product_id, $config );

        // Cache based on update frequency.
        $ttl = $this->get_cache_ttl( $config['update_frequency'] );
        set_transient( $cache_key, $result, $ttl );

        return $result;
    }

    /**
     * Get keyword-extracted summary from reviews.
     *
     * @param int   $product_id Product ID.
     * @param array $config     Module configuration.
     * @return array
     */
    private function get_keyword_summary( $product_id, $config ) {
        $cache_key = 'wsb_keyword_summary_' . $product_id;
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        $reviews = $this->get_product_reviews( $product_id );

        if ( empty( $reviews ) ) {
            return array();
        }

        $max_pros = absint( $config['max_pros'] );
        $max_cons = absint( $config['max_cons'] );

        $positive_counts = array();
        $negative_counts = array();
        $total_rating    = 0;

        foreach ( $reviews as $review ) {
            $text   = strtolower( $review['content'] );
            $rating = (int) $review['rating'];
            $total_rating += $rating;

            // Count positive keyword occurrences from high-rated reviews.
            if ( $rating >= 4 ) {
                foreach ( $this->positive_keywords as $keyword ) {
                    if ( false !== strpos( $text, $keyword ) ) {
                        if ( ! isset( $positive_counts[ $keyword ] ) ) {
                            $positive_counts[ $keyword ] = 0;
                        }
                        $positive_counts[ $keyword ]++;
                    }
                }
            }

            // Count negative keyword occurrences from low-rated reviews.
            if ( $rating <= 2 ) {
                foreach ( $this->negative_keywords as $keyword ) {
                    if ( false !== strpos( $text, $keyword ) ) {
                        if ( ! isset( $negative_counts[ $keyword ] ) ) {
                            $negative_counts[ $keyword ] = 0;
                        }
                        $negative_counts[ $keyword ]++;
                    }
                }
            }
        }

        arsort( $positive_counts );
        arsort( $negative_counts );

        $pros = array_slice( array_keys( $positive_counts ), 0, $max_pros );
        $cons = array_slice( array_keys( $negative_counts ), 0, $max_cons );

        // Capitalize first letter for display.
        $pros = array_map( 'ucfirst', $pros );
        $cons = array_map( 'ucfirst', $cons );

        // Build summary sentence.
        $avg_rating  = count( $reviews ) > 0 ? round( $total_rating / count( $reviews ), 1 ) : 0;
        $satisfaction = count( $reviews ) > 0
            ? round( ( count( array_filter( $reviews, function ( $r ) { return (int) $r['rating'] >= 4; } ) ) / count( $reviews ) ) * 100 )
            : 0;

        $summary = sprintf(
            /* translators: 1: average rating, 2: satisfaction percentage, 3: review count */
            __( 'Customers rate this product %1$s out of 5 stars with %2$d%% satisfaction across %3$d reviews.', 'wsb-pro' ),
            number_format_i18n( $avg_rating, 1 ),
            $satisfaction,
            count( $reviews )
        );

        $result = array(
            'summary' => $summary,
            'pros'    => $pros,
            'cons'    => $cons,
        );

        $ttl = $this->get_cache_ttl( $config['update_frequency'] );
        set_transient( $cache_key, $result, $ttl );

        return $result;
    }

    /**
     * Fetch product reviews from the database.
     *
     * @param int $product_id Product ID.
     * @return array Array of reviews with 'content' and 'rating'.
     */
    private function get_product_reviews( $product_id ) {
        $comments = get_comments( array(
            'post_id' => $product_id,
            'status'  => 'approve',
            'type'    => 'review',
            'number'  => 200,
        ) );

        $reviews = array();

        foreach ( $comments as $comment ) {
            $rating = (int) get_comment_meta( $comment->comment_ID, 'rating', true );
            if ( $rating < 1 || $rating > 5 ) {
                continue;
            }
            $reviews[] = array(
                'content' => wp_strip_all_tags( $comment->comment_content ),
                'rating'  => $rating,
            );
        }

        return $reviews;
    }

    /**
     * Get cache TTL based on update frequency.
     *
     * @param string $frequency Update frequency setting.
     * @return int TTL in seconds.
     */
    private function get_cache_ttl( $frequency ) {
        switch ( $frequency ) {
            case 'daily':
                return DAY_IN_SECONDS;
            case 'weekly':
                return WEEK_IN_SECONDS;
            case 'monthly':
                return MONTH_IN_SECONDS;
            default:
                return WEEK_IN_SECONDS;
        }
    }
}
