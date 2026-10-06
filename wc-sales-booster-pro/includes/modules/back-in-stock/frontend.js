/**
 * Back in Stock — Frontend JS
 *
 * - Sends the form without reloading (it also works as a normal POST).
 * - Variable products: the form appears for an out-of-stock variation and
 *   subscribes to that variation (jQuery only to hear WooCommerce events).
 */
( function () {
    'use strict';

    function show( box, text, kind ) {
        var el = box.querySelector( '[data-wsb-bis-message]' );
        if ( ! el ) return;
        el.className = 'wsb-bis__msg wsb-bis__msg--' + kind;
        el.textContent = text;
        el.hidden = ! text;
    }

    function submit( form ) {
        var box = form.closest( '[data-wsb-module="back_in_stock"]' );
        var btn = form.querySelector( '[data-wsb-bis-submit]' );
        var email = form.querySelector( '[data-wsb-bis-email]' );
        if ( ! box || ! btn || ! email || ! email.value.trim() ) return;

        var label = btn.textContent;
        btn.disabled = true;
        btn.setAttribute( 'aria-busy', 'true' );

        var url = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) ? wsbData.ajaxUrl : form.action;

        fetch( url, { method: 'POST', credentials: 'same-origin', body: new FormData( form ) } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                var d = res && res.data || {};
                if ( res && res.success ) {
                    show( box, box.getAttribute( 'data-wsb-bis-success' ) || d.message || '', 'success' );
                    form.hidden = true;
                    return;
                }
                if ( d.code === 'already_subscribed' ) {
                    show( box, box.getAttribute( 'data-wsb-bis-already' ) || d.message, 'info' );
                } else {
                    show( box, d.message || box.getAttribute( 'data-wsb-bis-error' ) || 'Error', 'error' );
                }
            } )
            .catch( function () { show( box, box.getAttribute( 'data-wsb-bis-error' ) || 'Error', 'error' ); } )
            .then( function () { btn.disabled = false; btn.removeAttribute( 'aria-busy' ); btn.textContent = label; } );
    }

    function followVariations( box ) {
        var ids;
        try { ids = JSON.parse( box.getAttribute( 'data-wsb-bis-variations' ) || 'null' ); } catch ( e ) { return; }
        var vform = document.querySelector( 'form.variations_form' );
        var form  = box.querySelector( '[data-wsb-bis-form]' );
        var target = box.querySelector( '[data-wsb-bis-target]' );
        if ( ! ids || ! vform || ! form || ! target || ! window.jQuery ) return;

        window.jQuery( vform )
            .on( 'found_variation', function ( e, v ) {
                var waitable = ids.indexOf( v.variation_id ) !== -1;
                box.hidden = ! waitable;
                if ( ! waitable ) return;
                if ( target.value !== String( v.variation_id ) ) {
                    target.value = String( v.variation_id );
                    form.hidden = false;
                    show( box, '', 'info' );
                }
            } )
            .on( 'reset_data', function () { box.hidden = true; } );
    }

    document.addEventListener( 'submit', function ( e ) {
        var form = e.target && e.target.closest ? e.target.closest( '[data-wsb-bis-form]' ) : null;
        if ( ! form ) return;
        e.preventDefault();
        submit( form );
    } );

    function init() {
        document.querySelectorAll( '[data-wsb-bis-variations]' ).forEach( followVariations );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
