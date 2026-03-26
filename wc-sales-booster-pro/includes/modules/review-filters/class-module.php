<?php
/**
 * Review Filters Module
 *
 * Filter bar above reviews with star distribution, clickable star filters,
 * verified purchase filter, and text search.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Review_Filters {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'review_filters';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'show_distribution'    => true,
        'show_verified_filter' => true,
        'show_search'          => true,
        'colors'               => array(
            'bar_fill'    => '#F59E0B',
            'bar_bg'      => '#E5E7EB',
            'active'      => '#4F46E5',
            'text'        => '#374151',
            'border'      => '#E5E7EB',
            'background'  => '#ffffff',
        ),
    );

    /**
     * Render the review filters on the frontend.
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

        $product_id   = $product->get_id();
        $review_count = $product->get_review_count();

        if ( $review_count < 1 ) {
            return;
        }

        $distribution = $this->get_star_distribution( $product_id );
        $avg_rating   = $product->get_average_rating();

        $inline_style = sprintf(
            '--wsb-rf-bar-fill:%s;--wsb-rf-bar-bg:%s;--wsb-rf-active:%s;--wsb-rf-text:%s;--wsb-rf-border:%s;--wsb-rf-bg:%s;',
            esc_attr( $colors['bar_fill'] ),
            esc_attr( $colors['bar_bg'] ),
            esc_attr( $colors['active'] ),
            esc_attr( $colors['text'] ),
            esc_attr( $colors['border'] ),
            esc_attr( $colors['background'] )
        );

        ?>
        <div class="wsb-review-filters"
             data-wsb-module="review_filters"
             data-wsb-review-filters
             data-product-id="<?php echo esc_attr( $product_id ); ?>"
             style="<?php echo $inline_style; ?>"
             role="region"
             aria-label="<?php esc_attr_e( 'Review filters', 'wsb-pro' ); ?>">

            <?php if ( $config['show_distribution'] ) : ?>
                <div class="wsb-review-filters__distribution">
                    <div class="wsb-review-filters__overview">
                        <span class="wsb-review-filters__avg"><?php echo esc_html( number_format_i18n( (float) $avg_rating, 1 ) ); ?></span>
                        <span class="wsb-review-filters__stars" aria-hidden="true">
                            <?php echo $this->render_stars( (float) $avg_rating ); ?>
                        </span>
                        <span class="wsb-review-filters__total">
                            <?php
                            printf(
                                /* translators: %d: number of reviews */
                                esc_html__( '%d reviews', 'wsb-pro' ),
                                absint( $review_count )
                            );
                            ?>
                        </span>
                    </div>

                    <div class="wsb-review-filters__bars">
                        <?php for ( $star = 5; $star >= 1; $star-- ) : ?>
                            <?php
                            $count   = isset( $distribution[ $star ] ) ? $distribution[ $star ] : 0;
                            $percent = $review_count > 0 ? round( ( $count / $review_count ) * 100 ) : 0;
                            ?>
                            <button class="wsb-review-filters__bar-row"
                                    type="button"
                                    data-wsb-rf-star="<?php echo esc_attr( $star ); ?>"
                                    aria-label="<?php
                                        printf(
                                            /* translators: 1: star count, 2: review count */
                                            esc_attr__( 'Filter by %1$d stars (%2$d reviews)', 'wsb-pro' ),
                                            $star,
                                            $count
                                        );
                                    ?>">
                                <span class="wsb-review-filters__bar-label"><?php echo esc_html( $star ); ?></span>
                                <span class="wsb-review-filters__bar-star" aria-hidden="true">&#9733;</span>
                                <span class="wsb-review-filters__bar-track">
                                    <span class="wsb-review-filters__bar-fill" style="width:<?php echo esc_attr( $percent ); ?>%"></span>
                                </span>
                                <span class="wsb-review-filters__bar-count"><?php echo esc_html( $count ); ?></span>
                            </button>
                        <?php endfor; ?>
                    </div>
                </div>
            <?php endif; ?>

            <div class="wsb-review-filters__actions">
                <?php if ( $config['show_verified_filter'] ) : ?>
                    <button class="wsb-review-filters__btn"
                            type="button"
                            data-wsb-rf-verified
                            aria-pressed="false">
                        <?php esc_html_e( 'Verified only', 'wsb-pro' ); ?>
                    </button>
                <?php endif; ?>

                <button class="wsb-review-filters__btn wsb-review-filters__btn--clear"
                        type="button"
                        data-wsb-rf-clear
                        style="display:none;">
                    <?php esc_html_e( 'Clear filters', 'wsb-pro' ); ?>
                </button>

                <?php if ( $config['show_search'] ) : ?>
                    <div class="wsb-review-filters__search">
                        <input class="wsb-review-filters__search-input"
                               type="search"
                               data-wsb-rf-search
                               placeholder="<?php esc_attr_e( 'Search reviews...', 'wsb-pro' ); ?>"
                               aria-label="<?php esc_attr_e( 'Search reviews', 'wsb-pro' ); ?>" />
                    </div>
                <?php endif; ?>
            </div>

            <p class="wsb-review-filters__status" data-wsb-rf-status aria-live="polite" style="display:none;"></p>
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
            'review_count'  => $product->get_review_count(),
            'avg_rating'    => $product->get_average_rating(),
            'distribution'  => $this->get_star_distribution( $product->get_id() ),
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
     * Get the star distribution for a product's reviews.
     *
     * @param int $product_id Product ID.
     * @return array Associative array of star => count.
     */
    private function get_star_distribution( $product_id ) {
        $cache_key = 'wsb_star_dist_' . $product_id;
        $cached    = get_transient( $cache_key );

        if ( false !== $cached ) {
            return $cached;
        }

        global $wpdb;

        $results = $wpdb->get_results(
            $wpdb->prepare(
                "SELECT cm.meta_value AS rating, COUNT(*) AS cnt
                 FROM {$wpdb->comments} c
                 INNER JOIN {$wpdb->commentmeta} cm ON c.comment_ID = cm.comment_id AND cm.meta_key = 'rating'
                 WHERE c.comment_post_ID = %d
                   AND c.comment_approved = '1'
                   AND c.comment_type = 'review'
                 GROUP BY cm.meta_value
                 LIMIT 5",
                $product_id
            ),
            ARRAY_A
        );

        $distribution = array(
            5 => 0,
            4 => 0,
            3 => 0,
            2 => 0,
            1 => 0,
        );

        if ( $results ) {
            foreach ( $results as $row ) {
                $rating = absint( $row['rating'] );
                if ( $rating >= 1 && $rating <= 5 ) {
                    $distribution[ $rating ] = absint( $row['cnt'] );
                }
            }
        }

        set_transient( $cache_key, $distribution, 6 * HOUR_IN_SECONDS );

        return $distribution;
    }

    /**
     * Render star icons for a given rating.
     *
     * @param float $rating Average rating (1-5).
     * @return string HTML string of star characters.
     */
    private function render_stars( $rating ) {
        $output = '';
        for ( $i = 1; $i <= 5; $i++ ) {
            if ( $rating >= $i ) {
                $output .= '<span class="wsb-review-filters__star wsb-review-filters__star--full">&#9733;</span>';
            } elseif ( $rating >= $i - 0.5 ) {
                $output .= '<span class="wsb-review-filters__star wsb-review-filters__star--half">&#9733;</span>';
            } else {
                $output .= '<span class="wsb-review-filters__star wsb-review-filters__star--empty">&#9734;</span>';
            }
        }
        return $output;
    }
}
