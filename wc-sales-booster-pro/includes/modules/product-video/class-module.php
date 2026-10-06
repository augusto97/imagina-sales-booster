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
            'clean_ui'      => true,
            'hide_controls' => false,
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
        // (hqdefault always exists; maxresdefault is missing for many videos
        // and YouTube then serves a grey 120×90 placeholder.)
        $thumb = $s['thumbnail'];
        $thumb_hd = '';
        if ( empty( $thumb ) && 'youtube' === $source ) {
            $vid = self::youtube_id( $s['video_url'] );
            if ( $vid ) {
                $thumb    = 'https://i.ytimg.com/vi/' . $vid . '/hqdefault.jpg';
                $thumb_hd = 'https://i.ytimg.com/vi/' . $vid . '/maxresdefault.jpg';
            }
        }
        if ( empty( $thumb ) ) {
            $img_id = $product->get_image_id();
            if ( $img_id ) {
                $src = wp_get_attachment_image_src( $img_id, 'woocommerce_single' );
                if ( $src ) $thumb = $src[0];
            }
        }

        $lazy   = ! empty( $thumb ) && ! $s['autoplay'];
        $is_mp4 = 'file' === $source;
        /* translators: %s: product name */
        $label  = ! empty( $s['title'] ) ? $s['title'] : sprintf( __( 'Video: %s', 'wsb-pro' ), wp_strip_all_tags( $product->get_name() ) );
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
             data-wsb-pv-label="<?php echo esc_attr( $label ); ?>"
             style="<?php echo esc_attr( $css ); ?>">

            <?php if ( ! empty( $s['title'] ) ) : ?>
                <h3 class="wsb-pv__title"><?php echo esc_html( $s['title'] ); ?></h3>
            <?php endif; ?>

            <div class="wsb-pv__wrapper" style="padding-bottom:<?php echo esc_attr( $aspect_pad ); ?>%;">
                <?php if ( $lazy ) : ?>
                    <div class="wsb-pv__poster" data-wsb-pv-poster data-wsb-pv-thumb="<?php echo esc_attr( $thumb ); ?>"<?php if ( $thumb_hd ) : ?> data-wsb-pv-thumb-hd="<?php echo esc_attr( $thumb_hd ); ?>"<?php endif; ?>>

                        <?php if ( $s['show_badge'] ) : ?>
                            <span class="wsb-pv__badge" aria-hidden="true">🎬 <?php echo esc_html( $s['badge_text'] ); ?></span>
                        <?php endif; ?>

                        <button type="button" class="wsb-pv__play wsb-pv__play--<?php echo esc_attr( $play ); ?>" data-wsb-pv-play aria-label="<?php echo esc_attr( $s['play_text'] ); ?>">
                            <?php if ( 'circle' === $play ) : ?>
                                <svg width="68" height="68" viewBox="0 0 68 68" fill="none" aria-hidden="true" focusable="false"><circle cx="34" cy="34" r="34" fill="rgba(0,0,0,0.55)"/><path d="M28 21v26l22-13z" fill="#fff"/></svg>
                            <?php elseif ( 'rounded' === $play ) : ?>
                                <span class="wsb-pv__play-label">▶ <?php echo esc_html( $s['play_text'] ); ?></span>
                            <?php elseif ( 'minimal' === $play ) : ?>
                                <svg width="48" height="48" viewBox="0 0 48 48" fill="none" aria-hidden="true" focusable="false"><path d="M18 12v24l20-12z" fill="#fff" fill-opacity="0.9"/></svg>
                            <?php endif; ?>
                        </button>
                    </div>
                <?php elseif ( $is_mp4 ) : ?>
                    <video class="wsb-pv__video" src="<?php echo esc_url( $embed_url ); ?>"
                        <?php echo $s['autoplay'] ? 'autoplay' : ''; ?>
                        <?php echo $s['loop'] ? 'loop' : ''; ?>
                        <?php echo $s['muted'] ? 'muted' : ''; ?>
                        playsinline controls preload="metadata" aria-label="<?php echo esc_attr( $label ); ?>"></video>
                <?php else : ?>
                    <iframe class="wsb-pv__iframe" src="<?php echo esc_url( $embed_url ); ?>" title="<?php echo esc_attr( $label ); ?>"
                        frameborder="0" allow="autoplay; fullscreen; picture-in-picture"
                        allowfullscreen loading="lazy"></iframe>
                <?php endif; ?>
            </div>
        </div>
        <?php
    }

    public function has_content( $product, array $config ): bool {
        $id = $product->get_id();
        $legacy = get_post_meta( $id, '_wsb_video', true );
        return '' !== (string) get_post_meta( $id, '_wsb_video_url', true )
            || ( is_array( $legacy ) && ! empty( $legacy['url'] ) )
            || ! empty( $config['settings']['video_url'] );
    }

    public function get_ajax_data( $product ) { return array(); }
    public function is_critical() { return false; }

    private function detect_source( $url ) {
        $host = strtolower( (string) wp_parse_url( $url, PHP_URL_HOST ) );
        if ( preg_match( '/(^|\.)(youtube\.com|youtube-nocookie\.com|youtu\.be)$/', $host ) ) return 'youtube';
        if ( preg_match( '/(^|\.)vimeo\.com$/', $host ) ) return 'vimeo';
        if ( preg_match( '/\.(mp4|m4v|webm|ogv|mov)(\?|#|$)/i', (string) $url ) ) return 'file';
        return '';
    }

    /**
     * YouTube video id from any common link: watch?…&v=ID, youtu.be/ID,
     * /embed/ID, /shorts/ID, /live/ID, m.youtube.com, music.youtube.com.
     */
    public static function youtube_id( $url ) {
        $url   = (string) $url;
        $query = array();
        wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
        if ( ! empty( $query['v'] ) && preg_match( '/^[A-Za-z0-9_-]{11}$/', $query['v'] ) ) return $query['v'];
        return preg_match( '#(?:youtu\.be/|/(?:embed|shorts|live|v)/)([A-Za-z0-9_-]{11})#', $url, $m ) ? $m[1] : false;
    }

    /** Vimeo id (+ private-link hash): vimeo.com/123, /123/abcdef, /video/123, player.vimeo.com/video/123?h=… */
    private static function vimeo_ref( $url ) {
        if ( ! preg_match( '#vimeo\.com/(?:.*?/)?(?:video/)?(\d+)(?:/([0-9a-f]+))?#i', (string) $url, $m ) ) return false;
        $query = array();
        wp_parse_str( (string) wp_parse_url( $url, PHP_URL_QUERY ), $query );
        return array( 'id' => $m[1], 'h' => $m[2] ?? ( $query['h'] ?? '' ) );
    }

    /**
     * Embed URL. "muted" only applies to autoplay on load: a shopper who
     * clicks play gets sound (the click allows it), see frontend.js.
     */
    private function get_embed_url( $url, $source, $s ) {
        $params = array();
        $auto   = ! empty( $s['autoplay'] );
        if ( 'youtube' === $source ) {
            $id = self::youtube_id( $url );
            if ( ! $id ) return false;
            if ( $auto ) { $params['autoplay'] = '1'; $params['mute'] = '1'; }
            if ( $s['loop'] ) { $params['loop'] = '1'; $params['playlist'] = $id; }
            $params['rel']         = '0';
            $params['playsinline'] = '1';
            if ( ! empty( $s['clean_ui'] ) ) {
                $params['iv_load_policy'] = '3';
                $params['color']          = 'white';
            }
            if ( ! empty( $s['hide_controls'] ) ) {
                $params['controls'] = '0';
            }
            return 'https://www.youtube-nocookie.com/embed/' . $id . '?' . http_build_query( $params );
        }
        if ( 'vimeo' === $source ) {
            $ref = self::vimeo_ref( $url );
            if ( ! $ref ) return false;
            if ( $ref['h'] ) $params['h'] = $ref['h'];
            if ( $auto ) { $params['autoplay'] = '1'; $params['muted'] = '1'; }
            if ( $s['loop'] ) $params['loop'] = '1';
            $params['dnt'] = '1';
            if ( ! empty( $s['hide_controls'] ) ) $params['controls'] = '0';
            return 'https://player.vimeo.com/video/' . $ref['id'] . '?' . http_build_query( $params );
        }
        if ( 'file' === $source ) return esc_url_raw( $url );
        return false;
    }

    private function get_aspect_padding( $aspect ) {
        $p = explode( ':', (string) $aspect );
        return ( count( $p ) === 2 && floatval( $p[0] ) > 0 ) ? ( floatval( $p[1] ) / floatval( $p[0] ) ) * 100 : 56.25;
    }
}
