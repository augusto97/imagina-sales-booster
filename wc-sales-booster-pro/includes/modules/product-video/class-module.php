<?php
/**
 * Product Video Module
 *
 * Embeds video in the product page from YouTube, Vimeo,
 * or self-hosted MP4. Supports lazy loading with a click-to-play
 * thumbnail overlay.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WSB_Module_Product_Video {

    /**
     * Module ID.
     *
     * @var string
     */
    const MODULE_ID = 'product_video';

    /**
     * Default configuration.
     *
     * @var array
     */
    private $defaults = array(
        'source'    => 'youtube', // youtube | vimeo | mp4
        'video_url' => '',
        'autoplay'  => false,
        'loop'      => false,
        'muted'     => true,
        'thumbnail' => '',
        'position'  => 'after_gallery', // after_gallery | below_description | tab
        'aspect'    => '16:9',
    );

    /**
     * Extract YouTube video ID from URL.
     *
     * @param string $url YouTube URL.
     * @return string|false Video ID or false.
     */
    private function get_youtube_id( $url ) {
        $pattern = '/(?:youtube\.com\/(?:watch\?v=|embed\/|v\/)|youtu\.be\/)([a-zA-Z0-9_-]{11})/';
        if ( preg_match( $pattern, $url, $matches ) ) {
            return $matches[1];
        }
        return false;
    }

    /**
     * Extract Vimeo video ID from URL.
     *
     * @param string $url Vimeo URL.
     * @return string|false Video ID or false.
     */
    private function get_vimeo_id( $url ) {
        $pattern = '/vimeo\.com\/(?:video\/)?(\d+)/';
        if ( preg_match( $pattern, $url, $matches ) ) {
            return $matches[1];
        }
        return false;
    }

    /**
     * Build the embed URL for the video.
     *
     * @param array $config Module configuration.
     * @return string|false Embed URL or false.
     */
    private function get_embed_url( $config ) {
        $url    = $config['video_url'];
        $source = $config['source'];

        $params = array();

        if ( 'youtube' === $source ) {
            $video_id = $this->get_youtube_id( $url );
            if ( ! $video_id ) {
                return false;
            }

            if ( $config['autoplay'] ) {
                $params['autoplay'] = '1';
            }
            if ( $config['muted'] ) {
                $params['mute'] = '1';
            }
            if ( $config['loop'] ) {
                $params['loop']     = '1';
                $params['playlist'] = $video_id;
            }
            $params['rel'] = '0';

            return 'https://www.youtube-nocookie.com/embed/' . $video_id . '?' . http_build_query( $params );
        }

        if ( 'vimeo' === $source ) {
            $video_id = $this->get_vimeo_id( $url );
            if ( ! $video_id ) {
                return false;
            }

            if ( $config['autoplay'] ) {
                $params['autoplay'] = '1';
            }
            if ( $config['muted'] ) {
                $params['muted'] = '1';
            }
            if ( $config['loop'] ) {
                $params['loop'] = '1';
            }

            return 'https://player.vimeo.com/video/' . $video_id . '?' . http_build_query( $params );
        }

        if ( 'mp4' === $source ) {
            return esc_url( $url );
        }

        return false;
    }

    /**
     * Get a YouTube thumbnail URL for lazy loading.
     *
     * @param string $url YouTube URL.
     * @return string Thumbnail URL.
     */
    private function get_youtube_thumbnail( $url ) {
        $video_id = $this->get_youtube_id( $url );
        if ( $video_id ) {
            return 'https://img.youtube.com/vi/' . $video_id . '/hqdefault.jpg';
        }
        return '';
    }

    /**
     * Get the aspect ratio as a padding percentage.
     *
     * @param string $aspect Aspect ratio (e.g. '16:9').
     * @return float Padding percentage.
     */
    private function get_aspect_padding( $aspect ) {
        $parts = explode( ':', $aspect );
        if ( count( $parts ) === 2 && floatval( $parts[0] ) > 0 ) {
            return ( floatval( $parts[1] ) / floatval( $parts[0] ) ) * 100;
        }
        return 56.25; // Default 16:9.
    }

    /**
     * Get the product video URL.
     *
     * Checks product meta first, then config.
     *
     * @param WC_Product $product The product.
     * @param array      $config  Module configuration.
     * @return array Config with resolved video_url and source.
     */
    private function resolve_video_config( $product, $config ) {
        $product_video = get_post_meta( $product->get_id(), '_wsb_video', true );
        if ( ! empty( $product_video ) && is_array( $product_video ) ) {
            if ( ! empty( $product_video['url'] ) ) {
                $config['video_url'] = $product_video['url'];
            }
            if ( ! empty( $product_video['source'] ) ) {
                $config['source'] = $product_video['source'];
            }
            if ( ! empty( $product_video['thumbnail'] ) ) {
                $config['thumbnail'] = $product_video['thumbnail'];
            }
        }
        return $config;
    }

    /**
     * Render the product video on the frontend.
     *
     * @param WC_Product $product The current product.
     * @param array      $config  Module configuration merged with defaults.
     */
    public function render( $product, $config ) {
        $config = wp_parse_args( $config, $this->defaults );
        $config = $this->resolve_video_config( $product, $config );

        if ( empty( $config['video_url'] ) ) {
            return;
        }

        $embed_url = $this->get_embed_url( $config );
        if ( ! $embed_url ) {
            return;
        }

        $source       = $config['source'];
        $is_mp4       = ( 'mp4' === $source );
        $aspect_pad   = $this->get_aspect_padding( $config['aspect'] );

        // Resolve thumbnail: custom > YouTube auto > none.
        $thumbnail = '';
        if ( ! empty( $config['thumbnail'] ) ) {
            $thumbnail = $config['thumbnail'];
        } elseif ( 'youtube' === $source ) {
            $thumbnail = $this->get_youtube_thumbnail( $config['video_url'] );
        }

        $lazy_load = ! empty( $thumbnail ) && ! $config['autoplay'];

        ?>
        <div class="wsb-product-video"
             data-wsb-module="product_video"
             data-wsb-pv-source="<?php echo esc_attr( $source ); ?>"
             data-wsb-pv-embed="<?php echo esc_attr( $embed_url ); ?>"
             data-wsb-pv-autoplay="<?php echo esc_attr( $config['autoplay'] ? '1' : '0' ); ?>"
             data-wsb-pv-loop="<?php echo esc_attr( $config['loop'] ? '1' : '0' ); ?>"
             data-wsb-pv-muted="<?php echo esc_attr( $config['muted'] ? '1' : '0' ); ?>">

            <div class="wsb-product-video__wrapper" style="padding-bottom:<?php echo esc_attr( $aspect_pad ); ?>%;">

                <?php if ( $lazy_load ) : ?>
                    <!-- Lazy load: show thumbnail, embed on click -->
                    <div class="wsb-product-video__poster" data-wsb-pv-poster>
                        <img class="wsb-product-video__thumb" src="<?php echo esc_url( $thumbnail ); ?>" alt="<?php esc_attr_e( 'Play video', 'wsb-pro' ); ?>" loading="lazy">
                        <button class="wsb-product-video__play" aria-label="<?php esc_attr_e( 'Play video', 'wsb-pro' ); ?>" data-wsb-pv-play>
                            <svg width="64" height="64" viewBox="0 0 64 64" fill="none" aria-hidden="true">
                                <circle cx="32" cy="32" r="32" fill="rgba(0,0,0,0.6)"/>
                                <path d="M26 20v24l20-12z" fill="#ffffff"/>
                            </svg>
                        </button>
                    </div>
                <?php else : ?>
                    <!-- Immediate embed -->
                    <?php if ( $is_mp4 ) : ?>
                        <video class="wsb-product-video__video"
                               src="<?php echo esc_url( $embed_url ); ?>"
                               <?php if ( $config['autoplay'] ) : ?>autoplay<?php endif; ?>
                               <?php if ( $config['loop'] ) : ?>loop<?php endif; ?>
                               <?php if ( $config['muted'] ) : ?>muted<?php endif; ?>
                               playsinline
                               controls>
                        </video>
                    <?php else : ?>
                        <iframe class="wsb-product-video__iframe"
                                src="<?php echo esc_url( $embed_url ); ?>"
                                frameborder="0"
                                allow="autoplay; fullscreen; picture-in-picture"
                                allowfullscreen
                                loading="lazy">
                        </iframe>
                    <?php endif; ?>
                <?php endif; ?>

            </div>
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
        return array();
    }

    /**
     * Whether this module's CSS is critical (above the fold).
     *
     * @return bool
     */
    public function is_critical() {
        return false;
    }
}
