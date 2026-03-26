/**
 * Back in Stock – Frontend JavaScript
 *
 * Handles the email subscription form via AJAX.
 * Saves subscriber to the wsb_waitlist table.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Handle form submission for a back-in-stock form.
     *
     * @param {HTMLFormElement} form
     */
    function handleSubmit( form ) {
        var container  = form.closest( '[data-wsb-module="back_in_stock"]' );
        if ( ! container ) {
            return;
        }

        var productId  = container.getAttribute( 'data-wsb-bis-product' );
        var successMsg = container.getAttribute( 'data-wsb-bis-success' );
        var emailInput = form.querySelector( '[data-wsb-bis-email]' );
        var submitBtn  = form.querySelector( '[data-wsb-bis-submit]' );
        var messageEl  = container.querySelector( '[data-wsb-bis-message]' );
        var nonceInput = form.querySelector( '[name="wsb_bis_nonce"]' );

        if ( ! emailInput || ! emailInput.value ) {
            return;
        }

        var email = emailInput.value.trim();
        if ( ! email ) {
            return;
        }

        // Disable form while submitting.
        submitBtn.disabled = true;
        submitBtn.textContent = '...';

        var body = new FormData();
        body.append( 'action', 'wsb_dynamic_data' );
        body.append( 'nonce', nonceInput ? nonceInput.value : '' );
        body.append( 'data[product_id]', productId );
        body.append( 'data[modules][]', 'back_in_stock_subscribe' );
        body.append( 'data[email]', email );

        fetch( ( window.wsb_ajax_url || '/wp-admin/admin-ajax.php' ), {
            method: 'POST',
            credentials: 'same-origin',
            body: body
        } )
        .then( function ( response ) {
            return response.json();
        } )
        .then( function ( result ) {
            if ( messageEl ) {
                messageEl.style.display = '';

                if ( result.success ) {
                    messageEl.className = 'wsb-back-in-stock__message wsb-back-in-stock__message--success';
                    messageEl.textContent = successMsg || 'Success!';
                    form.style.display = 'none';
                } else {
                    messageEl.className = 'wsb-back-in-stock__message wsb-back-in-stock__message--error';
                    messageEl.textContent = ( result.data && result.data.message ) || 'An error occurred.';
                    submitBtn.disabled = false;
                    submitBtn.textContent = submitBtn.getAttribute( 'data-wsb-bis-original-text' ) || 'Notify Me';
                }
            }
        } )
        .catch( function () {
            if ( messageEl ) {
                messageEl.style.display = '';
                messageEl.className = 'wsb-back-in-stock__message wsb-back-in-stock__message--error';
                messageEl.textContent = 'An error occurred. Please try again.';
            }
            submitBtn.disabled = false;
        } );
    }

    /**
     * Initialize all back-in-stock forms on the page.
     */
    function init() {
        // Store original button text.
        var buttons = document.querySelectorAll( '[data-wsb-bis-submit]' );
        buttons.forEach( function ( btn ) {
            btn.setAttribute( 'data-wsb-bis-original-text', btn.textContent );
        } );

        document.addEventListener( 'submit', function ( e ) {
            var form = e.target.closest( '[data-wsb-bis-form]' );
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
