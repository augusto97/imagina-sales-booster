<?php
/**
 * Product Video Module
 *
 * Embeds video from YouTube, Vimeo, or self-hosted MP4.
 * Lazy loads with thumbnail poster + play button (click to load).
 * Auto-detects source from URL. Reads from $config['settings'] and $config['design'].
 *
 * @package WSB
 */

defined( 'ABSPATH' ) || exit;

class WSB_Module_Product_Video {

    const MODULE_ID = 'product_video';

    public function render( $product, array $config ): void {
        $s = wp_parse_args( $config['settings'] ?? array(), array(
            'video_url'   => '',
            'autoplay'    => false,
            'loop'        => false,
            'muted'       => true,
            'thumbnail'   => '',
            'aspect'      => '16:9',
            'title'       => '',
            'margin_top'  => 16,
            'margin_bottom' => 16,
        ) );

        $d = wp_parse_args( $config['design'] ?? array(), array(
            'border_radius' => '8',
            'play_color'    => 'rgba(0,0,0,0.6)',
        ) );

        // Product meta override.
        $meta = get_post_meta( $product->get_id(), '_wsb_video', true );
        if ( is_array( $meta ) && ! empty( $meta['url'] ) ) {
            $s['video_url'] = $meta['url'];
            if ( ! empty( $meta['thumbnail'] ) ) $s['thumbnail'] = $meta['thumbnail'];
        }

        if ( empty( $s['video_url'] ) ) return;

        // Auto-detect source from URL.
        $source = $this->detect_source( $s['video_url'] );
        $embed_url = $this->get_embed_url( $s['video_url'], $source, $s );
        if ( ! $embed_url ) return;

        $aspect_pad = $this->get_aspect_padding( $s['aspect'] );

        // Thumbnail: custom > YouTube auto > none.
        $thumb = $s['thumbnail'];
        if ( empty( $thumb ) && 'youtube' === $source ) {
            $vid = $this->get_youtube_id( $s['video_url'] );
            if ( $vid ) $thumb = 'https://img.youtube.com/vi/' . $vid . '/hqdefault.jpg';
        }

        $lazy = ! empty( $thumb ) && ! $s['autoplay'];
        $is_mp4 = 'mp4' === $source;

        $css = sprintf( 'margin-top:%dpx;margin-bottom:%dpx;', (int) $s['margin_top'], (int) $s['margin_bottom'] );
        $wrapper_css = sprintf( 'padding-bottom:%s%%;border-radius:%spx;', esc_attr( $aspect_pad ), (int) $d['border_radius'] );

        ?>
        <div class="wsb-pv"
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

            <div class="wsb-pv__wrapper" style="<?php echo $wrapper_css; ?>">
                <?php if ( $lazy ) : ?>
                    <div class="wsb-pv__poster" data-wsb-pv-poster>
                        <img class="wsb-pv__thumb" src="<?php echo esc_url( $thumb ); ?>" alt="<?php esc_attr_e( 'Play video', 'wsb-pro' ); ?>" loading="lazy">
                        <button class="wsb-pv__play" data-wsb-pv-play aria-label="<?php esc_attr_e( 'Play video', 'wsb-pro' ); ?>">
                            <svg width="64" height="64" viewBox="0 0 64 64" fill="none"><circle cx="32" cy="32" r="32" fill="<?php echo esc_attr( $d['play_color'] ); ?>"/><path d="M26 20v24l20-12z" fill="#fff"/></svg>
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
