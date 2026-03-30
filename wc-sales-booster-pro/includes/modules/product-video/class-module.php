<?php
/**
 * Product Video Module
 *
 * Embeds video from YouTube, Vimeo, or self-hosted MP4.
 * Per-product videos via WooCommerce product metabox.
 * Lazy loads with thumbnail poster + play button.
 * Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Product_Video {

    const MODULE_ID = 'product_video';

    /**
     * Register the WooCommerce product metabox for per-product video URL.
     */
    public static function register_metabox(): void {
        add_action( 'woocommerce_product_options_general_product_data', array( __CLASS__, 'render_metabox_field' ) );
        add_action( 'woocommerce_process_product_meta', array( __CLASS__, 'save_metabox_field' ) );
    }

    public static function render_metabox_field(): void {
        echo '<div class="options_group">';
        woocommerce_wp_text_input( array(
            'id'          => '_wsb_video_url',
            'label'       => __( '🎬 Product Video URL', 'wsb-pro' ),
            'desc_tip'    => true,
            'description' => __( 'Paste a YouTube, Vimeo, or MP4 URL. This video will show on this product page. Leave empty to use the global default.', 'wsb-pro' ),
            'placeholder' => 'https://www.youtube.com/watch?v=...',
        ) );
        echo '</div>';
    }

    public static function save_metabox_field( $post_id ): void {
        $url = isset( $_POST['_wsb_video_url'] ) ? esc_url_raw( wp_unslash( $_POST['_wsb_video_url'] ) ) : '';
        update_post_meta( $post_id, '_wsb_video_url', $url );
    }

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'video_url'     => '',
            'autoplay'      => false,
            'loop'          => false,
            'muted'         => true,
            'thumbnail'     => '',
            'aspect'        => '16:9',
            'title'         => '',
            'show_badge'    => true,
            'badge_text'    => __( 'Video', 'wsb-pro' ),
            'play_text'     => __( 'Play video', 'wsb-pro' ),
            'margin_top'    => 16,
            'margin_bottom' => 16,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'style'         => 'card',
            'border_radius' => '8',
            'play_style'    => 'circle',
        ) );

        // Priority: product meta field > legacy _wsb_video > global config.
        $meta_url = get_post_meta( $product->get_id(), '_wsb_video_url', true );
        if ( ! empty( $meta_url ) ) {
            $s['video_url'] = $meta_url;
        } else {
            $legacy = get_post_meta( $product->get_id(), '_wsb_video', true );
            if ( is_array( $legacy ) && ! empty( $legacy['url'] ) ) {
                $s['video_url'] = $legacy['url'];
                if ( ! empty( $legacy['thumbnail'] ) ) $s['thumbnail'] = $legacy['thumbnail'];
            }
        }

        if ( empty( $s['video_url'] ) ) return;

        $source    = $this->detect_source( $s['video_url'] );
        $embed_url = $this->get_embed_url( $s['video_url'], $source, $s );
        if ( ! $embed_url ) return;

        $aspect_pad = $this->get_aspect_padding( $s['aspect'] );

        // Thumbnail: custom > YouTube auto > product image.
        $thumb = $s['thumbnail'];
        if ( empty( $thumb ) && 'youtube' === $source ) {
            $vid = $this->get_youtube_id( $s['video_url'] );
            if ( $vid ) $thumb = 'https://img.youtube.com/vi/' . $vid . '/maxresdefault.jpg';
        }
        if ( empty( $thumb ) ) {
            $img_id = $product->get_image_id();
            if ( $img_id ) {
                $src = wp_get_attachment_image_src( $img_id, 'woocommerce_single' );
                if ( $src ) $thumb = $src[0];
            }
        }

        $lazy   = ! empty( $thumb ) && ! $s['autoplay'];
        $is_mp4 = 'mp4' === $source;
        $style  = sanitize_html_class( $d['style'] );
        $play   = sanitize_html_class( $d['play_style'] );

        $css = sprintf( '--wsb-pv-radius:%spx;margin-top:%dpx;margin-bottom:%dpx;',
            (int) $d['border_radius'], (int) $s['margin_top'], (int) $s['margin_bottom'] );

        ?>
        <div class="wsb-pv wsb-pv--<?php echo esc_attr( $style ); ?>"
             data-wsb-module="product_video"
             data-wsb-pv-source="<?php echo esc_attr( $source ); ?>"
             data-wsb-pv-embed="<?php echo esc_attr( $embed_url ); ?>"
             data-wsb-pv-autoplay="<?php echo $s['autoplay'] ? '1' : '0'; ?>"
             data-wsb-pv-loop="<?php echo $s['loop'] ? '1' : '0'; ?>"
             data-wsb-pv-muted="<?php echo $s['muted'] ? '1' : '0'; ?>"
             style="<?php echo $css; ?>">

            <?php if ( ! empty( $s['title'] ) ) : ?>
                <h3 class="wsb-pv__title"><?php echo esc_html( $s['title'] ); ?></h3>
            <?php endif; ?>

            <div class="wsb-pv__wrapper" style="padding-bottom:<?php echo esc_attr( $aspect_pad ); ?>%;">
                <?php if ( $lazy ) : ?>
                    <div class="wsb-pv__poster" data-wsb-pv-poster>
                        <img class="wsb-pv__thumb" src="<?php echo esc_url( $thumb ); ?>" alt="<?php echo esc_attr( $s['play_text'] ); ?>" loading="lazy">

                        <?php if ( $s['show_badge'] ) : ?>
                            <span class="wsb-pv__badge">🎬 <?php echo esc_html( $s['badge_text'] ); ?></span>
                        <?php endif; ?>

                        <button class="wsb-pv__play wsb-pv__play--<?php echo esc_attr( $play ); ?>" data-wsb-pv-play aria-label="<?php echo esc_attr( $s['play_text'] ); ?>">
                            <?php if ( 'circle' === $play ) : ?>
                                <svg width="68" height="68" viewBox="0 0 68 68" fill="none"><circle cx="34" cy="34" r="34" fill="rgba(0,0,0,0.55)"/><path d="M28 21v26l22-13z" fill="#fff"/></svg>
                            <?php elseif ( 'rounded' === $play ) : ?>
                                <span class="wsb-pv__play-label">▶ <?php echo esc_html( $s['play_text'] ); ?></span>
                            <?php elseif ( 'minimal' === $play ) : ?>
                                <svg width="48" height="48" viewBox="0 0 48 48" fill="none"><path d="M18 12v24l20-12z" fill="#fff" fill-opacity="0.9"/></svg>
                            <?php endif; ?>
                        </button>
                    </div>
                <?php elseif ( $is_mp4 ) : ?>
                    <video class="wsb-pv__video" src="<?php echo esc_url( $embed_url ); ?>"
                        <?php echo $s['autoplay'] ? 'autoplay' : ''; ?>
                        <?php echo $s['loop'] ? 'loop' : ''; ?>
                        <?php echo $s['muted'] ? 'muted' : ''; ?>
                        playsinline controls></video>
                <?php else : ?>
                    <iframe class="wsb-pv__iframe" src="<?php echo esc_url( $embed_url ); ?>"
                        frameborder="0" allow="autoplay; fullscreen; picture-in-picture"
                        allowfullscreen loading="lazy"></iframe>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function get_ajax_data( $product ) { return array(); }
    public function is_critical() { return false; }

    private function detect_source( $url ) {
        if ( preg_match( '/youtu\.?be/i', $url ) ) return 'youtube';
        if ( preg_match( '/vimeo/i', $url ) ) return 'vimeo';
        if ( preg_match( '/\.mp4(\?|$)/i', $url ) ) return 'mp4';
        return 'youtube';
    }

    private function get_youtube_id( $url ) {
        return preg_match( '/(?:youtube\.com\/(?:watch\?v=|embed\/|v\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/', $url, $m ) ? $m[1] : false;
    }

    private function get_vimeo_id( $url ) {
        return preg_match( '/vimeo\.com\/(?:video\/)?(\d+)/', $url, $m ) ? $m[1] : false;
    }

    private function get_embed_url( $url, $source, $s ) {
        $params = array();
        if ( 'youtube' === $source ) {
            $id = $this->get_youtube_id( $url );
            if ( ! $id ) return false;
            if ( $s['autoplay'] ) $params['autoplay'] = '1';
            if ( $s['muted'] ) $params['mute'] = '1';
            if ( $s['loop'] ) { $params['loop'] = '1'; $params['playlist'] = $id; }
            $params['rel'] = '0';
            return 'https://www.youtube-nocookie.com/embed/' . $id . '?' . http_build_query( $params );
        }
        if ( 'vimeo' === $source ) {
            $id = $this->get_vimeo_id( $url );
            if ( ! $id ) return false;
            if ( $s['autoplay'] ) $params['autoplay'] = '1';
            if ( $s['muted'] ) $params['muted'] = '1';
            if ( $s['loop'] ) $params['loop'] = '1';
            return 'https://player.vimeo.com/video/' . $id . '?' . http_build_query( $params );
        }
        if ( 'mp4' === $source ) return esc_url( $url );
        return false;
    }

    private function get_aspect_padding( $aspect ) {
        $p = explode( ':', $aspect );
        return ( count( $p ) === 2 && floatval( $p[0] ) > 0 ) ? ( floatval( $p[1] ) / floatval( $p[0] ) ) * 100 : 56.25;
    }
}
