/**
 * Installments Display — Frontend JS
 * Updates installment price on WooCommerce variation change.
 */
( function () {
    'use strict';

    var el = document.querySelector( '[data-wsb-module="installments_display"]' );
    if ( ! el ) return;

    var count      = parseInt( el.dataset.wsbCount, 10 ) || 4;
    var symbol     = el.dataset.wsbCurrencySymbol || '$';
    var decimals   = parseInt( el.dataset.wsbDecimals, 10 ) || 2;
    var thousandSep = el.dataset.wsbThousandSep || ',';
    var decimalSep = el.dataset.wsbDecimalSep || '.';
    var textEl     = el.querySelector( '[data-wsb-inst-text]' );

    function fmtPrice( amount ) {
        var f = amount.toFixed( decimals ).split( '.' );
        var intPart = f[0].replace( /\B(?=(\d{3})+(?!\d))/g, thousandSep );
        return symbol + intPart + ( decimals > 0 ? decimalSep + f[1] : '' );
    }

    function update( price ) {
        if ( ! textEl ) return;
        if ( ! el.dataset.wsbTemplate ) el.dataset.wsbTemplate = textEl.textContent;

        var tpl = el.dataset.wsbTemplate;
        var esc = symbol.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
        var sepE = thousandSep.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
        var decE = decimalSep.replace( /[.*+?^${}()|[\]\\]/g, '\\$&' );
        var re = new RegExp( esc + '[\\d' + sepE + decE + ']+' );

        el.classList.add( 'wsb-inst--updating' );
        textEl.textContent = tpl.replace( re, fmtPrice( price / count ) );
        setTimeout( function () { el.classList.remove( 'wsb-inst--updating' ); }, 200 );
    }

    if ( window.jQuery ) {
        jQuery( document ).on( 'found_variation', function ( e, v ) {
            if ( v && v.display_price ) update( parseFloat( v.display_price ) );
        } );
        jQuery( document ).on( 'reset_data', function () {
            var orig = parseFloat( el.dataset.wsbPrice );
            if ( orig ) update( orig );
        } );
    }
} )();
