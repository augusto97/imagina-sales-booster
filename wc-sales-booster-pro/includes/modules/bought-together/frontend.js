/**
 * Bought Together – Frontend JavaScript
 *
 * Handles checkbox toggles to recalculate total and AJAX add selected to cart.
 * Vanilla ES6+, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Recalculate the total price based on checked products.
     *
     * @param {HTMLElement} container The bought-together root element.
     */
    function recalculate( container ) {
        var discount   = parseFloat( container.dataset.wsbBtDiscount ) || 0;
        var products   = container.querySelectorAll( '[data-wsb-bt-product-id]' );
        var total      = 0;

        products.forEach( function ( product ) {
            var checkbox = product.querySelector( '[data-wsb-bt-check]' );
            var price    = parseFloat( product.dataset.wsbBtPrice ) || 0;
            var checked  = checkbox && ( checkbox.checked || checkbox.disabled );

            if ( checked ) {
                total += price;
                product.classList.remove( 'wsb-bought-together__product--unchecked' );
            } else {
                product.classList.add( 'wsb-bought-together__product--unchecked' );
            }
        } );

        if ( discount > 0 ) {
            total = total - ( total * discount / 100 );
        }

        var totalEl = container.querySelector( '[data-wsb-bt-total]' );
        if ( totalEl && typeof wsbBtFormatPrice === 'function' ) {
            totalEl.innerHTML = wsbBtFormatPrice( total );
        } else if ( totalEl ) {
            totalEl.textContent = '$' + total.toFixed( 2 );
        }
    }

    /**
     * Add all checked products to the cart via AJAX.
     *
     * @param {HTMLElement} container The bought-together root element.
     */
    function addToCart( container ) {
        var button  = container.querySelector( '[data-wsb-bt-add]' );
        var nonce   = button ? button.dataset.wsbBtNonce : '';
        var ids     = [];

        container.querySelectorAll( '[data-wsb-bt-product-id]' ).forEach( function ( product ) {
            var checkbox = product.querySelector( '[data-wsb-bt-check]' );
            if ( checkbox && ( checkbox.checked || checkbox.disabled ) ) {
                ids.push( parseInt( product.dataset.wsbBtProductId, 10 ) );
            }
        } );

        if ( ids.length === 0 || ! button ) {
            return;
        }

        button.disabled = true;
        var originalText = button.textContent;
        button.textContent = button.dataset.wsbBtLoading || 'Adding...';

        var formData = new FormData();
        formData.append( 'action', 'wsb_dynamic_data' );
        formData.append( 'nonce', nonce );
        formData.append( 'data', JSON.stringify( {
            modules: [ 'bought_together_add' ],
            product_ids: ids
        } ) );

        var ajaxUrl = ( typeof wsbFrontend !== 'undefined' && wsbFrontend.ajax_url )
            ? wsbFrontend.ajax_url
            : '/wp-admin/admin-ajax.php';

        fetch( ajaxUrl, {
            method: 'POST',
            body: formData,
            credentials: 'same-origin'
        } )
        .then( function ( response ) {
            return response.json();
        } )
        .then( function ( data ) {
            button.disabled = false;
            if ( data.success ) {
                button.textContent = button.dataset.wsbBtSuccess || 'Added!';
                setTimeout( function () {
                    button.textContent = originalText;
                }, 2000 );

                // Trigger WooCommerce cart update event.
                document.body.dispatchEvent( new CustomEvent( 'wc_fragment_refresh' ) );
            } else {
                button.textContent = originalText;
            }
        } )
        .catch( function () {
            button.disabled    = false;
            button.textContent = originalText;
        } );
    }

    /**
     * Initialize all bought-together instances on the page.
     */
    function init() {
        // Checkbox toggle — recalculate total.
        document.addEventListener( 'change', function ( e ) {
            var checkbox = e.target.closest( '[data-wsb-bt-check]' );
            if ( ! checkbox ) {
                return;
            }
            var container = checkbox.closest( '[data-wsb-module="bought_together"]' );
            if ( container ) {
                recalculate( container );
            }
        } );

        // Add to cart button.
        document.addEventListener( 'click', function ( e ) {
            var button = e.target.closest( '[data-wsb-bt-add]' );
            if ( ! button ) {
                return;
            }
            e.preventDefault();
            var container = button.closest( '[data-wsb-module="bought_together"]' );
            if ( container ) {
                addToCart( container );
            }
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
