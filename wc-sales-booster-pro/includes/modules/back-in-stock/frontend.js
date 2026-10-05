/**
 * Back in Stock — Frontend JS
 *
 * Handles email subscription via AJAX.
 * Saves to wsb_waitlist table.
 */
( function () {
    'use strict';

    function handleSubmit( form ) {
        var container  = form.closest( '[data-wsb-module="back_in_stock"]' );
        if ( ! container ) return;

        var productId  = container.getAttribute( 'data-wsb-bis-product' );
        var successMsg = container.getAttribute( 'data-wsb-bis-success' );
        var errorMsg   = container.getAttribute( 'data-wsb-bis-error' );
        var alreadyMsg = container.getAttribute( 'data-wsb-bis-already' );
        var emailInput = form.querySelector( '[data-wsb-bis-email]' );
        var submitBtn  = form.querySelector( '[data-wsb-bis-submit]' );
        var messageEl  = container.querySelector( '[data-wsb-bis-message]' );
        var nonceInput = form.querySelector( '[name="wsb_bis_nonce"]' );

        if ( ! emailInput || ! emailInput.value.trim() ) return;

        var email = emailInput.value.trim();

        // Store original text and disable.
        if ( ! submitBtn.hasAttribute( 'data-original-text' ) ) {
            submitBtn.setAttribute( 'data-original-text', submitBtn.textContent );
        }
        submitBtn.disabled = true;
        submitBtn.textContent = '...';

        var body = new FormData();
        body.append( 'action', 'wsb_bis_subscribe' );
        body.append( 'nonce', nonceInput ? nonceInput.value : '' );
        body.append( 'product_id', productId );
        body.append( 'email', email );

        var ajaxUrl = ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl )
            ? wsbData.ajaxUrl
            : '/wp-admin/admin-ajax.php';

        fetch( ajaxUrl, {
            method: 'POST',
            credentials: 'same-origin',
            body: body,
        } )
        .then( function ( r ) { return r.json(); } )
        .then( function ( result ) {
            if ( ! messageEl ) return;
            messageEl.style.display = '';

            if ( result.success ) {
                messageEl.className = 'wsb-bis__msg wsb-bis__msg--success';
                messageEl.textContent = successMsg || 'Success!';
                form.style.display = 'none';
            } else {
                var msg = ( result.data && result.data.message ) || errorMsg || 'Error';
                var isDuplicate = result.data && result.data.code === 'already_subscribed';
                messageEl.className = isDuplicate
                    ? 'wsb-bis__msg wsb-bis__msg--info'
                    : 'wsb-bis__msg wsb-bis__msg--error';
                messageEl.textContent = isDuplicate ? ( alreadyMsg || msg ) : msg;
                submitBtn.disabled = false;
                submitBtn.textContent = submitBtn.getAttribute( 'data-original-text' ) || 'Notify Me';
            }
        } )
        .catch( function () {
            if ( messageEl ) {
                messageEl.style.display = '';
                messageEl.className = 'wsb-bis__msg wsb-bis__msg--error';
                messageEl.textContent = errorMsg || 'An error occurred.';
            }
            submitBtn.disabled = false;
            submitBtn.textContent = submitBtn.getAttribute( 'data-original-text' ) || 'Notify Me';
        } );
    }

    function init() {
        document.addEventListener( 'submit', function ( e ) {
            var form = ( e.target.nodeType === 1 ? e.target : e.target.parentElement || document.documentElement ).closest( '[data-wsb-bis-form]' );
            if ( form ) {
                e.preventDefault();
                handleSubmit( form );
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
