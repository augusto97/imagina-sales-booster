<?php
/**
 * Review Filters Module — star breakdown, "verified purchase", topics, search
 * and sorting above a product's reviews.
 *
 * Without a filter the theme's own list stays as it is. With one, the
 * matching reviews are asked to the server, so it also works when reviews
 * are split in pages.
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Review_Filters {

	const MODULE_ID = 'review_filters';
	const ENDPOINT  = 'wsb_reviews';

	/** @var WSB_Module_Manager|null */
	private $manager = null;

	/** @var bool Printed once per page. */
	private $printed = false;

	private static function settings( array $config ): array {
		return wp_parse_args( $config['settings'] ?? array(), array(
			'min_reviews'   => 3,
			'show_bars'     => true,
			'show_verified' => true,
			'show_search'   => true,
			'show_sort'     => true,
			'bar_value'     => 'percent',
			'show_write'    => true,
			'write_text'    => __( 'Write a review', 'wsb-pro' ),
			'topics'        => '',
			'per_page'      => 10,
			'title'         => __( 'Customer reviews', 'wsb-pro' ),
			'count_text'    => __( '{count} reviews', 'wsb-pro' ),
			'verified_text' => __( 'Verified purchase', 'wsb-pro' ),
			'empty_text'    => __( 'No review matches this filter.', 'wsb-pro' ),
		) );
	}

	public static function register_hooks(): void {
		add_action( 'wc_ajax_' . self::ENDPOINT, array( __CLASS__, 'ajax_reviews' ) );
	}

	public function register_frontend( WSB_Module_Manager $manager, array $config ): void {
		$this->manager = $manager;
		// Classic reviews template: right above the list.
		add_filter( 'comments_template', array( $this, 'before_template' ), 99 );
		// Reviews made of blocks.
		add_filter( 'render_block_woocommerce/product-reviews', array( $this, 'before_block' ), 20 );
	}

	public function before_template( $template ) {
		if ( is_product() ) {
			echo $this->html(); // phpcs:ignore WordPress.Security.EscapeOutput -- escaped in render().
		}
		return $template;
	}

	public function before_block( $html ) {
		return is_product() && '' !== trim( (string) $html ) ? $this->html() . $html : $html;
	}

	private function html(): string {
		$product = wc_get_product( get_queried_object_id() );
		if ( $this->printed || ! $product || ! $this->manager || ! $this->manager->shows_for( self::MODULE_ID, $product ) ) {
			return '';
		}
		ob_start();
		$this->render( $product, $this->manager->config_for( self::MODULE_ID, $product ) );
		$html = (string) ob_get_clean();
		if ( '' !== trim( $html ) ) {
			$this->printed = true;
			do_action( 'wsb_module_rendered', self::MODULE_ID, $this );
		}
		return $html;
	}

	/** Five drawn stars, the coloured ones clipped to the average. */
	private static function stars( float $average ): string {
		$row = '';
		for ( $i = 0; $i < 5; $i++ ) {
			$row .= '<path transform="translate(' . ( $i * 24 ) . ')" d="M12 2.6l2.9 5.9 6.5.9-4.7 4.6 1.1 6.5L12 17.4l-5.8 3.1 1.1-6.5L2.6 9.4l6.5-.9z"/>';
		}
		$svg = '<svg viewBox="0 0 120 24" width="110" height="22" fill="currentColor" stroke="currentColor" stroke-width="1.4" stroke-linejoin="round" aria-hidden="true" focusable="false">' . $row . '</svg>';
		return $svg . '<span class="wsb-rf__stars-on" style="width:' . round( max( 0, min( 5, $average ) ) * 20, 1 ) . '%">' . $svg . '</span>';
	}

	public function has_content( $product, array $config ): bool {
		return wc_review_ratings_enabled() && $product->get_review_count() >= max( 1, absint( self::settings( $config )['min_reviews'] ) );
	}

	public function render( $product, array $config ): void {
		if ( ! $this->has_content( $product, $config ) ) {
			return;
		}
		$s      = self::settings( $config );
		$counts = array_map( 'intval', (array) $product->get_rating_counts() );
		$total  = array_sum( $counts );
		if ( ! $total ) {
			return;
		}
		$average = (float) $product->get_average_rating();
		$d       = wp_parse_args( $config['design'] ?? array(), array(
			'star_color'    => '#F59E0B',
			'track_color'   => '#E5E7EB',
			'text_color'    => '#111827',
			'accent_color'  => WSB_UI::accent(),
			'border_radius' => WSB_UI::radius(),
		) );
		$css = '--wsb-rf-radius:' . absint( $d['border_radius'] ) . 'px;';
		$accent = sanitize_hex_color( $d['accent_color'] ) ?: WSB_UI::accent();
		$css   .= WSB_UI::vars( 'wsb-rf', array( 'star' => $d['star_color'], 'track' => $d['track_color'], 'text' => $d['text_color'], 'accent' => $accent, 'on-accent' => WSB_UI::on( $accent ) ) );
		$topics = array_slice( array_filter( array_map( 'trim', explode( ',', (string) $s['topics'] ) ) ), 0, 12 );
		$id     = 'wsb-rf-' . $product->get_id();
		?>
		<div class="wsb-rf" data-wsb-module="review_filters" data-wsb-product="<?php echo esc_attr( $product->get_id() ); ?>"
			data-wsb-rf-url="<?php echo esc_url( WC_AJAX::get_endpoint( self::ENDPOINT ) ); ?>"
			data-wsb-rf-empty="<?php echo esc_attr( $s['empty_text'] ); ?>" style="<?php echo esc_attr( $css ); ?>">
			<?php if ( '' !== $s['title'] ) : ?><p class="wsb-rf__title"><?php echo esc_html( $s['title'] ); ?></p><?php endif; ?>
			<div class="wsb-rf__top">
				<div class="wsb-rf__summary">
					<span class="wsb-rf__average"><?php echo esc_html( number_format_i18n( $average, 1 ) ); ?></span>
					<span class="wsb-rf__rating">
						<span class="wsb-rf__stars" role="img" aria-label="<?php
							/* translators: %s: average rating */
							echo esc_attr( sprintf( __( '%s out of 5 stars', 'wsb-pro' ), number_format_i18n( $average, 1 ) ) ); ?>"><?php echo self::stars( $average ); // phpcs:ignore WordPress.Security.EscapeOutput -- static SVG and a number. ?></span>
						<span class="wsb-rf__count"><?php echo esc_html( str_replace( '{count}', number_format_i18n( $product->get_review_count() ), $s['count_text'] ) ); ?></span>
					</span>
				</div>
				<?php if ( $s['show_bars'] ) : ?>
				<div class="wsb-rf__bars" role="group" aria-label="<?php esc_attr_e( 'Filter by stars', 'wsb-pro' ); ?>">
					<?php for ( $star = 5; $star >= 1; $star-- ) :
						$n       = $counts[ $star ] ?? 0;
						$percent = (int) round( 100 * $n / $total );
						?>
					<button type="button" class="wsb-rf__bar" data-wsb-rf-rating="<?php echo esc_attr( $star ); ?>" aria-pressed="false"<?php disabled( 0, $n ); ?>
						aria-label="<?php
							/* translators: 1: number of stars, 2: number of reviews, 3: percentage */
							echo esc_attr( sprintf( _n( '%1$s star: %2$s reviews (%3$s%%)', '%1$s stars: %2$s reviews (%3$s%%)', $star, 'wsb-pro' ), $star, $n, $percent ) ); ?>">
						<span class="wsb-rf__bar-star"><?php echo esc_html( $star ); ?><svg viewBox="0 0 24 24" width="14" height="14" fill="currentColor" aria-hidden="true" focusable="false"><path d="M12 2l3.1 6.3 6.9 1-5 4.9 1.2 6.8-6.2-3.2L5.8 21 7 14.2 2 9.3l6.9-1z"/></svg></span>
						<span class="wsb-rf__track"><span class="wsb-rf__fill" style="width:<?php echo esc_attr( $percent ); ?>%"></span></span>
						<span class="wsb-rf__bar-n"><?php echo esc_html( 'count' === $s['bar_value'] ? number_format_i18n( $n ) : $percent . '%' ); ?></span>
					</button>
					<?php endfor; ?>
				</div>
				<?php endif; ?>
				<?php if ( $s['show_write'] && '' !== $s['write_text'] && comments_open( $product->get_id() ) ) : ?>
				<a class="wsb-rf__write" href="#review_form_wrapper" data-wsb-rf-write><?php echo esc_html( $s['write_text'] ); ?></a>
				<?php endif; ?>
			</div>
			<?php
			$verified = $s['show_verified'] && 'yes' === get_option( 'woocommerce_review_rating_verification_label', 'yes' );
			if ( $verified || $topics || $s['show_search'] || $s['show_sort'] ) :
				?>
			<div class="wsb-rf__controls">
				<?php if ( $verified || $topics ) : ?>
				<div class="wsb-rf__chips">
					<?php if ( $verified ) : ?>
					<button type="button" class="wsb-rf__chip" data-wsb-rf-verified aria-pressed="false"><?php echo WSB_UI::icon( 'verified', '', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?><?php echo esc_html( $s['verified_text'] ); ?></button>
					<?php endif; ?>
					<?php foreach ( $topics as $topic ) : ?>
					<button type="button" class="wsb-rf__chip" data-wsb-rf-topic="<?php echo esc_attr( $topic ); ?>" aria-pressed="false"><?php echo esc_html( $topic ); ?></button>
					<?php endforeach; ?>
				</div>
				<?php endif; ?>
				<?php if ( $s['show_search'] || $s['show_sort'] ) : ?>
				<div class="wsb-rf__tools">
					<?php if ( $s['show_search'] ) : ?>
					<span class="wsb-rf__box wsb-rf__box--search"><?php echo WSB_UI::icon( 'search', '', 18 ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
						<input type="search" class="wsb-rf__field" data-wsb-rf-search maxlength="60" enterkeyhint="search"
							aria-label="<?php esc_attr_e( 'Search in reviews', 'wsb-pro' ); ?>" placeholder="<?php esc_attr_e( 'Search in reviews', 'wsb-pro' ); ?>"></span>
					<?php endif; ?>
					<?php if ( $s['show_sort'] ) : ?>
					<span class="wsb-rf__box wsb-rf__box--sort"><select class="wsb-rf__field" data-wsb-rf-sort id="<?php echo esc_attr( $id ); ?>" aria-label="<?php esc_attr_e( 'Sort reviews', 'wsb-pro' ); ?>">
						<option value=""><?php esc_html_e( 'Sort by', 'wsb-pro' ); ?></option>
						<option value="new"><?php esc_html_e( 'Newest first', 'wsb-pro' ); ?></option>
						<option value="high"><?php esc_html_e( 'Highest rated', 'wsb-pro' ); ?></option>
						<option value="low"><?php esc_html_e( 'Lowest rated', 'wsb-pro' ); ?></option>
					</select><?php echo WSB_UI::icon( 'chevron', '', 16 ); // phpcs:ignore WordPress.Security.EscapeOutput ?></span>
					<?php endif; ?>
				</div>
				<?php endif; ?>
			</div>
			<?php endif; ?>
			<div class="wsb-rf__bottom">
				<p class="wsb-rf__status" data-wsb-rf-status role="status"></p>
				<button type="button" class="wsb-rf__clear" data-wsb-rf-clear hidden><?php esc_html_e( 'Clear filters', 'wsb-pro' ); ?></button>
			</div>
			<div class="wsb-rf__results woocommerce-Reviews" data-wsb-rf-results hidden>
				<ol class="commentlist" data-wsb-rf-list></ol>
				<button type="button" class="wsb-rf__chip wsb-rf__more" data-wsb-rf-more hidden><?php esc_html_e( 'Show more reviews', 'wsb-pro' ); ?></button>
			</div>
		</div>
		<?php
	}

	/** Reviews matching the filters (public, read only). */
	public static function ajax_reviews(): void {
		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- public reading, nothing changes.
		$manager = WSB_Module_Manager::current();
		$product = wc_get_product( absint( $_GET['product_id'] ?? 0 ) );
		if ( ! $manager || ! $product || 'publish' !== $product->get_status() || post_password_required( $product->get_id() ) || empty( $manager->get_config( self::MODULE_ID )['enabled'] ) ) {
			wp_send_json_error( null, 404 );
		}
		$s      = self::settings( $manager->config_for( self::MODULE_ID, $product ) );
		$per    = max( 1, min( 50, absint( $s['per_page'] ) ) );
		$page   = max( 1, min( 200, absint( $_GET['paged'] ?? 1 ) ) );
		$rating = absint( $_GET['rating'] ?? 0 );
		$sort   = sanitize_key( $_GET['sort'] ?? '' );
		$search = trim( mb_substr( sanitize_text_field( wp_unslash( $_GET['q'] ?? '' ) ), 0, 60 ) );

		$args = array(
			'post_id' => $product->get_id(),
			'status'  => 'approve',
			'type'    => 'review',
			'parent'  => 0,
			'number'  => $per,
			'offset'  => ( $page - 1 ) * $per,
			'orderby' => 'comment_date_gmt',
			'order'   => 'DESC',
			'no_found_rows' => false,
		);
		$meta = array();
		if ( $rating >= 1 && $rating <= 5 ) {
			$meta['stars'] = array( 'key' => 'rating', 'value' => $rating, 'type' => 'NUMERIC' );
		} elseif ( in_array( $sort, array( 'high', 'low' ), true ) ) {
			$meta['stars']   = array( 'key' => 'rating', 'compare' => 'EXISTS', 'type' => 'NUMERIC' );
			$args['orderby'] = array( 'stars' => 'high' === $sort ? 'DESC' : 'ASC', 'comment_date_gmt' => 'DESC' );
		}
		if ( ! empty( $_GET['verified'] ) ) {
			$meta['verified'] = array( 'key' => 'verified', 'value' => '1' );
		}
		if ( $meta ) {
			$args['meta_query'] = $meta; // phpcs:ignore WordPress.DB.SlowDBQuery -- limited to one product's reviews.
		}
		if ( '' !== $search ) {
			$args['search'] = $search;
		}
		// phpcs:enable

		$query    = new WP_Comment_Query( $args );
		$comments = $query->comments;
		$total    = (int) $query->found_comments;
		if ( $comments ) {
			// The store's answers go with their review.
			$replies = get_comments( array( 'parent__in' => wp_list_pluck( $comments, 'comment_ID' ), 'status' => 'approve', 'number' => 100, 'order' => 'ASC' ) );
			$comments = array_merge( $comments, $replies );
		}

		$GLOBALS['product'] = $product;
		$GLOBALS['post']    = get_post( $product->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
		setup_postdata( $GLOBALS['post'] );
		$html = $comments ? wp_list_comments( array_merge(
			apply_filters( 'woocommerce_product_review_list_args', array( 'callback' => 'woocommerce_comments' ) ),
			array( 'echo' => false, 'per_page' => -1, 'page' => 1, 'reverse_top_level' => false, 'max_depth' => 5 )
		), $comments ) : '';

		wp_send_json_success( array(
			'html'  => $html,
			'total' => $total,
			/* translators: %s: number of reviews */
			'text'  => $total ? sprintf( _n( '%s review found', '%s reviews found', $total, 'wsb-pro' ), number_format_i18n( $total ) ) : $s['empty_text'],
			'more'  => $total > $page * $per,
		) );
	}

	public function get_ajax_data( $product ): array {
		return array();
	}

	public function is_critical(): bool {
		return false;
	}
}
