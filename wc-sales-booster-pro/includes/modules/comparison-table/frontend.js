/**
 * Comparison Table — Frontend JS (fallback only)
 *
 * The add-to-cart buttons are WooCommerce's own AJAX buttons. When
 * WooCommerce's add-to-cart script is not working on the page (e.g. block
 * themes print it without its parameters), this does the same job: add via
 * wc-ajax and fire the standard "added_to_cart" event (theme mini cart,
 * Added-to-Cart popup, floating cart listen to it). Without JS the link
 * still adds the product.
 */
( function () {
    'use strict';

    document.addEventListener( 'click', function ( e ) {
        var btn = e.target && e.target.closest ? e.target.closest( '[data-wsb-module="comparison_table"] .ajax_add_to_cart[data-product_id]' ) : null;
        if ( ! btn ) return;
        if ( typeof window.wc_add_to_cart_params !== 'undefined' ) return; // WooCommerce handles it
        if ( typeof wsbData === 'undefined' || ! wsbData.wcAjaxUrl ) return; // plain link

        e.preventDefault();
        if ( btn.classList.contains( 'loading' ) ) return;
        btn.classList.add( 'loading' );
        btn.setAttribute( 'aria-busy', 'true' );

        var $ = window.jQuery;
        var fd = new FormData();
        fd.append( 'product_id', btn.getAttribute( 'data-product_id' ) );
        fd.append( 'wsb_src', 'comparison_table' );
        fd.append( 'quantity', btn.getAttribute( 'data-quantity' ) || '1' );
        if ( $ ) $( document.body ).trigger( 'adding_to_cart', [ $( btn ), {} ] );

        fetch( wsbData.wcAjaxUrl.replace( '%%endpoint%%', 'add_to_cart' ), { method: 'POST', body: fd, credentials: 'same-origin' } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                if ( ! res || res.error ) { window.location.href = btn.getAttribute( 'href' ); return; }
                btn.classList.add( 'added' );
                if ( $ ) $( document.body ).trigger( 'added_to_cart', [ res.fragments, res.cart_hash, $( btn ) ] );
                document.dispatchEvent( new CustomEvent( 'wsb:cart-updated' ) );
            } )
            .catch( function () { window.location.href = btn.getAttribute( 'href' ); } )
            .then( function () { btn.classList.remove( 'loading' ); btn.removeAttribute( 'aria-busy' ); } );
    } );
} )();
