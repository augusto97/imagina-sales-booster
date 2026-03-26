/**
 * Product Video – Frontend JavaScript
 *
 * Handles lazy-loading: replaces thumbnail poster with
 * the actual video embed on click.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Replace the poster with the actual video embed.
     *
     * @param {HTMLElement} container The product video container.
     */
    function loadVideo( container ) {
        var wrapper  = container.querySelector( '.wsb-product-video__wrapper' );
        var poster   = container.querySelector( '[data-wsb-pv-poster]' );
        var source   = container.getAttribute( 'data-wsb-pv-source' );
        var embedUrl = container.getAttribute( 'data-wsb-pv-embed' );
        var autoplay = container.getAttribute( 'data-wsb-pv-autoplay' ) === '1';
        var loop     = container.getAttribute( 'data-wsb-pv-loop' ) === '1';
        var muted    = container.getAttribute( 'data-wsb-pv-muted' ) === '1';

        if ( ! wrapper || ! embedUrl ) {
            return;
        }

        // Remove poster.
        if ( poster ) {
            poster.remove();
        }

        if ( source === 'mp4' ) {
            var video = document.createElement( 'video' );
            video.className = 'wsb-product-video__video';
            video.src = embedUrl;
            video.controls = true;
            video.playsInline = true;
            video.autoplay = true; // Always autoplay on click-to-play.
            if ( loop ) {
                video.loop = true;
            }
            if ( muted ) {
                video.muted = true;
            }
            wrapper.appendChild( video );
        } else {
            // YouTube or Vimeo iframe.
            var separator = embedUrl.indexOf( '?' ) !== -1 ? '&' : '?';
            var src       = embedUrl + separator + 'autoplay=1';

            var iframe = document.createElement( 'iframe' );
            iframe.className = 'wsb-product-video__iframe';
            iframe.src = src;
            iframe.setAttribute( 'frameborder', '0' );
            iframe.setAttribute( 'allow', 'autoplay; fullscreen; picture-in-picture' );
            iframe.setAttribute( 'allowfullscreen', '' );
            wrapper.appendChild( iframe );
        }
    }

    /**
     * Initialize product video modules.
     */
    function init() {
        document.addEventListener( 'click', function ( e ) {
            var playBtn = e.target.closest( '[data-wsb-pv-play]' );
            var poster  = e.target.closest( '[data-wsb-pv-poster]' );

            if ( playBtn || poster ) {
                e.preventDefault();
                var container = ( playBtn || poster ).closest( '[data-wsb-module="product_video"]' );
                if ( container ) {
                    loadVideo( container );
                }
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
