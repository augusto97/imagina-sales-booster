/**
 * Added to Cart Popup — Frontend JS
 *
 * Two separate flows:
 * 1. Add to Cart button: intercepts form, AJAX POST, shows popup (no reload)
 * 2. Floating cart button: opens popup with current cart items via AJAX
 */
( function () {
    'use strict';

    var popup          = null;
    var config         = {};
    var autoCloseTimer = null;
    var previousFocus  = null;

    function parseConfig() {
        popup = document.querySelector( '[data-wsb-atc-popup]' );
        if ( ! popup ) return false;
        try { config = JSON.parse( popup.dataset.wsbAtcConfig || '{}' ); } catch ( e ) { config = {}; }
        return true;
    }

    /* ── Show / Hide ── */

    // A toast ("notification" style) must not lock scrolling or steal focus.
    function isModal() {
        return config.style !== 'notification';
    }

    function showPopup() {
        if ( ! popup ) return;
        stopAutoClose();
        if ( ! popup.classList.contains( 'wsb-atc-popup--active' ) ) previousFocus = document.activeElement;
        popup.removeAttribute( 'hidden' );
        void popup.offsetWidth;
        popup.classList.add( 'wsb-atc-popup--active' );
        popup.setAttribute( 'aria-hidden', 'false' );
        if ( isModal() ) {
            document.body.style.overflow = 'hidden';
            var closeBtn = popup.querySelector( '[data-wsb-atc-close]' );
            if ( closeBtn ) setTimeout( function () { closeBtn.focus( { preventScroll: true } ); }, 100 );
        }
        startAutoClose();
    }

    function hidePopup() {
        if ( ! popup || ! popup.classList.contains( 'wsb-atc-popup--active' ) ) return;
        popup.classList.remove( 'wsb-atc-popup--active' );
        popup.setAttribute( 'aria-hidden', 'true' );
        document.body.style.overflow = '';
        stopAutoClose();
        if ( isModal() && previousFocus && typeof previousFocus.focus === 'function' ) previousFocus.focus( { preventScroll: true } );
        setTimeout( function () {
            if ( ! popup.classList.contains( 'wsb-atc-popup--active' ) ) popup.setAttribute( 'hidden', '' );
        }, 350 );
    }

    /* ── Auto-close ── */

    function startAutoClose() {
        var duration = ( config.autoClose || 0 ) * 1000;
        // The cart view stays until closed: the shopper is working in it.
        if ( ! duration || ! config.showAutoClose || popup.classList.contains( 'wsb-atc-popup--cart-view' ) ) return;
        var bar = popup.querySelector( '[data-wsb-atc-progress]' );
        if ( bar ) {
            bar.style.transition = 'none'; bar.style.transform = 'scaleX(1)'; void bar.offsetWidth;
            bar.style.transition = 'transform ' + duration + 'ms linear';
            bar.classList.add( 'wsb-atc-popup__progress-bar--running' );
        }
        autoCloseTimer = setTimeout( hidePopup, duration );
    }

    function stopAutoClose() {
        if ( autoCloseTimer ) { clearTimeout( autoCloseTimer ); autoCloseTimer = null; }
        var bar = popup ? popup.querySelector( '[data-wsb-atc-progress]' ) : null;
        if ( bar ) { bar.classList.remove( 'wsb-atc-popup__progress-bar--running' ); bar.style.transition = 'none'; bar.style.transform = 'scaleX(1)'; }
    }

    /* ── Focus trap ── */

    function trapFocus( e ) {
        if ( ! popup || ! isModal() || ! popup.classList.contains( 'wsb-atc-popup--active' ) ) return;
        if ( e.key !== 'Tab' ) return;
        var focusable = Array.prototype.filter.call(
            popup.querySelectorAll( 'button, [href], input, select, textarea, [tabindex]:not([tabindex="-1"])' ),
            function ( el ) { return el.offsetParent !== null; }
        );
        if ( ! focusable.length ) return;
        var first = focusable[0], last = focusable[ focusable.length - 1 ];
        if ( e.shiftKey ) { if ( document.activeElement === first ) { e.preventDefault(); last.focus(); } }
        else { if ( document.activeElement === last ) { e.preventDefault(); first.focus(); } }
    }

    /* ── Rendering ── */

    function ajaxUrl() {
        return ( typeof wsbData !== 'undefined' && wsbData.ajaxUrl ) ? wsbData.ajaxUrl : '/wp-admin/admin-ajax.php';
    }

    // Product names and prices are store data: built with DOM APIs, never HTML.
    function itemRow( item, editable ) {
        var row = document.createElement( 'div' );
        row.className = 'wsb-atc-popup__product';

        if ( config.showImage !== false && item.image ) {
            var imgBox = document.createElement( 'div' );
            imgBox.className = 'wsb-atc-popup__image';
            var img = document.createElement( 'img' );
            img.className = 'wsb-atc-popup__img';
            img.src = item.image;
            img.alt = '';
            img.loading = 'lazy';
            imgBox.appendChild( img );
            row.appendChild( imgBox );
        }

        var details = document.createElement( 'div' );
        details.className = 'wsb-atc-popup__details';

        var nameEl = document.createElement( 'span' );
        nameEl.className = 'wsb-atc-popup__name';
        nameEl.textContent = item.name || '';
        if ( item.qty > 1 && ! editable ) {
            var qtyEl = document.createElement( 'span' );
            qtyEl.className = 'wsb-atc-popup__qty';
            qtyEl.textContent = ' ×' + item.qty;
            nameEl.appendChild( qtyEl );
        }
        details.appendChild( nameEl );
        if ( item.meta ) {
            var metaEl = document.createElement( 'span' );
            metaEl.className = 'wsb-atc-popup__meta';
            metaEl.textContent = item.meta;
            details.appendChild( metaEl );
        }

        var priceEl = document.createElement( 'span' );
        priceEl.className = 'wsb-atc-popup__price';
        priceEl.textContent = item.price || '';
        details.appendChild( priceEl );
        if ( editable && item.key ) details.appendChild( lineControls( item ) );

        row.appendChild( details );
        return row;
    }

    // Quantity and "remove" of a line in the cart view.
    function lineControls( item ) {
        var t   = config.labels || {};
        var box = document.createElement( 'div' );
        box.className = 'wsb-atc-popup__line';
        function button( cls, text, label, qty, off ) {
            var b = document.createElement( 'button' );
            b.type = 'button';
            b.className = cls;
            b.textContent = text;
            b.setAttribute( 'aria-label', ( label || '' ) + ': ' + item.name );
            b.disabled = !! off;
            b.addEventListener( 'click', function () { changeLine( item, qty, cls ); } );
            box.appendChild( b );
        }
        if ( ! item.single ) {
            button( 'wsb-atc-popup__step', '\u2212', t.less, item.qty - 1, item.qty <= 1 );
            var n = document.createElement( 'span' );
            n.className = 'wsb-atc-popup__line-qty';
            n.textContent = item.qty;
            box.appendChild( n );
            button( 'wsb-atc-popup__step wsb-atc-popup__step--more', '+', t.more, item.qty + 1, item.max > 0 && item.qty >= item.max );
        }
        button( 'wsb-atc-popup__remove', t.remove || '\u00d7', t.remove, 0 );
        return box;
    }

    function changeLine( item, qty, cls ) {
        var list = popup.querySelector( '[data-wsb-atc-cart-list]' );
        if ( list.getAttribute( 'aria-busy' ) === 'true' ) return;
        list.setAttribute( 'aria-busy', 'true' );
        stopAutoClose();
        fetchCart( { line: item.key, qty: qty } ).then( function ( data ) {
            fillCart( data );
            setSummary( data );
            // Keep keyboard users where they were.
            var row = [].filter.call( list.children, function ( r ) { return r.dataset.key === item.key; } )[ 0 ];
            var next = row && row.querySelector( '.' + cls.split( ' ' ).pop() + ':not([disabled])' );
            ( next || popup.querySelector( '[data-wsb-atc-close]' ) ).focus( { preventScroll: true } );
            announce( data );
        } ).catch( function () {} ).then( function () { list.removeAttribute( 'aria-busy' ); } );
    }

    // Mini-carts and the other blocks follow the change.
    function announce( data ) {
        ownTrigger = true;
        if ( window.jQuery ) {
            window.jQuery.each( data.fragments || {}, function ( sel, html ) { window.jQuery( sel ).replaceWith( html ); } );
            window.jQuery( document.body ).trigger( 'wc_fragments_loaded' );
        }
        document.body.dispatchEvent( new CustomEvent( 'wc-blocks_removed_from_cart', { bubbles: true, cancelable: true } ) );
        document.dispatchEvent( new CustomEvent( 'wsb:cart-updated' ) );
        ownTrigger = false;
    }

    function setSummary( data ) {
        var subtotalEl = popup.querySelector( '[data-wsb-atc-subtotal]' );
        if ( subtotalEl && data.subtotal !== undefined ) subtotalEl.textContent = data.subtotal;
        var countEl = popup.querySelector( '[data-wsb-atc-count]' );
        if ( countEl && data.count !== undefined ) {
            countEl.textContent = ( config.countText || '({count})' ).replace( '{count}', data.count );
        }
        updateFloatingCount( data.count );
    }

    function setTitle( text ) {
        var title = popup.querySelector( '[data-wsb-atc-title]' );
        if ( title ) title.textContent = text || '';
        popup.classList.toggle( 'wsb-atc-popup--cart-view', text === config.cartTitle );
    }

    // "Added" view: only what was just added.
    function showAdded( items, summary ) {
        var added = popup.querySelector( '[data-wsb-atc-added]' );
        var list  = popup.querySelector( '[data-wsb-atc-cart-list]' );
        if ( added ) {
            added.textContent = '';
            items.forEach( function ( item ) { added.appendChild( itemRow( item ) ); } );
            added.hidden = false;
        }
        if ( list ) list.hidden = true;
        setTitle( config.successText );
        setSummary( summary );
        showPopup();
    }

    function fillCart( data ) {
        var list  = popup.querySelector( '[data-wsb-atc-cart-list]' );
        if ( list ) {
            list.textContent = '';
            if ( data.items && data.items.length ) {
                data.items.forEach( function ( item ) {
                    var row = itemRow( item, true );
                    row.dataset.key = item.key || '';
                    list.appendChild( row );
                } );
            } else {
                var empty = document.createElement( 'p' );
                empty.className = 'wsb-atc-popup__empty';
                empty.textContent = config.emptyText || '';
                list.appendChild( empty );
            }
            list.hidden = false;
        }
    }

    // "Cart" view: every line, opened from the floating button.
    function showCart( data ) {
        var added = popup.querySelector( '[data-wsb-atc-added]' );
        fillCart( data );
        if ( added ) added.hidden = true;
        setTitle( config.cartTitle );
        setSummary( data );
        showPopup();
    }

    function fetchCart( change ) {
        var fd = new FormData();
        fd.append( 'action', 'wsb_mini_cart' );
        if ( change ) {
            fd.append( 'line', change.line );
            fd.append( 'qty', change.qty );
        }
        if ( typeof wsbData !== 'undefined' && wsbData.nonce ) fd.append( 'nonce', wsbData.nonce );
        return fetch( ajaxUrl(), { method: 'POST', body: fd, credentials: 'same-origin' } )
            .then( function ( r ) { return r.json(); } )
            .then( function ( res ) {
                if ( ! res || ! res.success || ! res.data ) throw new Error( 'cart' );
                return res.data;
            } );
    }

    /* ═══════════════════════════════════════════════════
       FLOW 1: product form → lightweight AJAX → popup
       ═══════════════════════════════════════════════════ */

    var ownTrigger = false;

    function showFormError( form, messages ) {
        var box = form.parentNode.querySelector( '.wsb-atc-error' );
        if ( ! box ) {
            box = document.createElement( 'div' );
            box.className = 'wsb-atc-error';
            box.setAttribute( 'role', 'alert' );
            form.parentNode.insertBefore( box, form );
        }
        box.textContent = '';
        messages.forEach( function ( m ) {
            var p = document.createElement( 'p' );
            p.textContent = m;
            box.appendChild( p );
        } );
        box.hidden = false;
        box.scrollIntoView( { behavior: 'smooth', block: 'center' } );
    }

    function clearFormError( form ) {
        var box = form.parentNode.querySelector( '.wsb-atc-error' );
        if ( box ) box.hidden = true;
    }

    function interceptFormSubmit() {
        var form = document.querySelector( 'form.cart' );
        if ( ! form || ! config.endpoint ) return;

        // External/affiliate products use a GET form that leaves the store.
        if ( ( form.getAttribute( 'method' ) || 'get' ).toLowerCase() !== 'post' ) return;

        // A simple product carries its ID only on the submit button
        // (name="add-to-cart"), which FormData( form ) leaves out.
        function ensureProductField( target, btn ) {
            if ( target.querySelector( '[name="add-to-cart"]:not(button)' ) ) return;
            var hidden = document.createElement( 'input' );
            hidden.type = 'hidden';
            hidden.name = 'add-to-cart';
            hidden.value = btn && btn.value ? btn.value : '';
            target.appendChild( hidden );
        }

        function nativeSubmit( btn ) {
            var newForm = form.cloneNode( true );
            form.parentNode.replaceChild( newForm, form );
            ensureProductField( newForm, btn );
            newForm.submit();
        }

        form.addEventListener( 'submit', function ( e ) {
            var btn = e.submitter || form.querySelector( '.single_add_to_cart_button' );
            // Other submit buttons in the form (e.g. "Buy now" from another
            // plugin) keep their own behaviour.
            if ( ! btn || ! btn.classList.contains( 'single_add_to_cart_button' ) ) return;
            if ( btn.classList.contains( 'disabled' ) || btn.hasAttribute( 'disabled' ) || btn.classList.contains( 'loading' ) ) return;

            e.preventDefault();
            btn.classList.add( 'loading' );
            clearFormError( form );

            // WooCommerce's convention: announce the add first. The block
            // Mini-Cart loads its code on this, so it can refresh afterwards.
            ownTrigger = true;
            if ( window.jQuery ) {
                window.jQuery( document.body ).trigger( 'adding_to_cart', [ window.jQuery( btn ), {} ] );
            } else {
                document.body.dispatchEvent( new CustomEvent( 'wc-blocks_adding_to_cart', { bubbles: true, cancelable: true } ) );
            }
            ownTrigger = false;

            var fd = new FormData( form );
            if ( ! fd.has( 'add-to-cart' ) && btn.name === 'add-to-cart' && btn.value ) {
                fd.append( 'add-to-cart', btn.value );
            }

            fetch( config.endpoint, { method: 'POST', body: fd, credentials: 'same-origin' } )
                .then( function ( r ) {
                    if ( ! r.ok ) throw new Error( 'http' );
                    return r.json();
                } )
                .then( function ( res ) {
                    btn.classList.remove( 'loading' );
                    if ( ! res || ! res.success ) {
                        // WooCommerce refused it (stock, options…): its message, in place.
                        showFormError( form, ( res && res.messages ) || [] );
                        return;
                    }

                    btn.classList.add( 'added' );
                    setTimeout( function () { btn.classList.remove( 'added' ); }, 2000 );

                    // Same event WooCommerce fires, with fresh fragments, so
                    // mini-carts (classic and block) update without a reload.
                    ownTrigger = true;
                    // Classic mini-carts update from the fragments; WooCommerce
                    // relays the jQuery event to the block Mini-Cart as
                    // `wc-blocks_added_to_cart`. Without jQuery, send that directly.
                    if ( window.jQuery ) {
                        window.jQuery( document.body ).trigger( 'added_to_cart', [ res.fragments || {}, res.cart_hash || '', window.jQuery( btn ) ] );
                    } else {
                        document.body.dispatchEvent( new CustomEvent( 'wc-blocks_added_to_cart', { bubbles: true, cancelable: true, detail: { preserveCartData: false } } ) );
                    }
                    document.dispatchEvent( new CustomEvent( 'wsb:cart-updated' ) );
                    ownTrigger = false;

                    showAdded( res.items || [], res );
                } )
                .catch( function () {
                    // Endpoint unreachable: a normal submit still adds the product.
                    btn.classList.remove( 'loading' );
                    nativeSubmit( btn );
                } );
        } );
    }

    /* FLOW 1b: added by another button (related products, shop loop, plugins). */

    // Product of the last add-to-cart button clicked — block buttons fire
    // `wc-blocks_added_to_cart` without saying which product it was.
    var lastClicked = { pid: 0, qty: 1 };
    var lastShown   = 0;

    function productFromButton( btn ) {
        if ( ! btn ) return { pid: 0, qty: 1 };
        var pid = parseInt( btn.getAttribute( 'data-product_id' ) || '', 10 );
        if ( ! pid ) {
            var m = ( btn.getAttribute( 'href' ) || '' ).match( /[?&]add-to-cart=(\d+)/ );
            if ( m ) pid = parseInt( m[1], 10 );
        }
        if ( ! pid ) {
            try { pid = parseInt( JSON.parse( btn.getAttribute( 'data-wc-context' ) || '{}' ).productId, 10 ) || 0; } catch ( e ) { pid = 0; }
        }
        return { pid: pid || 0, qty: parseInt( btn.getAttribute( 'data-quantity' ) || '1', 10 ) || 1 };
    }

    function onNativeAdded( e, fragments, hash, $button ) {
        if ( ownTrigger ) return;
        // jQuery and block events can both fire for one add.
        if ( Date.now() - lastShown < 1000 ) return;
        lastShown = Date.now();

        var info = $button && $button[0] ? productFromButton( $button[0] ) : lastClicked;
        var pid  = info.pid;
        var qty  = info.qty;

        fetchCart().then( function ( data ) {
            var match = ( data.items || [] ).filter( function ( it ) {
                return pid && ( it.product_id === pid || it.variation_id === pid );
            } );
            if ( match.length ) {
                var item = Object.assign( {}, match[ match.length - 1 ] );
                // Show the quantity just added, priced per unit × that quantity.
                if ( item.qty > 0 && qty > 0 && qty !== item.qty ) {
                    if ( window.WSB && WSB.formatPrice && typeof item.unit === 'number' ) item.price = WSB.formatPrice( item.unit * qty );
                }
                item.qty = qty;
                showAdded( [ item ], data );
            } else {
                showCart( data );
            }
        } ).catch( function () {} );
    }

    /* ═══════════════════════════════════════════════════
       FLOW 2: floating cart button → whole cart
       ═══════════════════════════════════════════════════ */

    function openCartPopup() {
        if ( ! popup ) return;
        fetchCart().then( showCart ).catch( function () {
            var floatEl = document.querySelector( '[data-wsb-atc-float]' );
            if ( floatEl && floatEl.dataset.wsbCartUrl ) window.location.href = floatEl.dataset.wsbCartUrl;
        } );
    }

    /* ── Floating cart button ── */

    function updateFloatingCount( count ) {
        var floatEl = document.querySelector( '[data-wsb-atc-float]' );
        if ( ! floatEl || count === undefined ) return;
        var countEl = floatEl.querySelector( '[data-wsb-atc-float-count]' );
        if ( countEl ) countEl.textContent = count;
        var hidden = count <= 0;
        var wasHidden = floatEl.classList.contains( 'wsb-atc-float--hidden' );
        floatEl.classList.toggle( 'wsb-atc-float--hidden', hidden );
        if ( ! hidden && ! wasHidden ) {
            floatEl.classList.remove( 'wsb-atc-float--bounce' );
            void floatEl.offsetWidth;
            floatEl.classList.add( 'wsb-atc-float--bounce' );
            setTimeout( function () { floatEl.classList.remove( 'wsb-atc-float--bounce' ); }, 500 );
        }
    }

    // Cart changed elsewhere (mini-cart removal, bundles…): keep the badge right.
    function refreshFloatingCount() {
        if ( ! document.querySelector( '[data-wsb-atc-float]' ) ) return;
        fetchCart().then( function ( data ) { updateFloatingCount( data.count ); } ).catch( function () {} );
    }

    /* ── Bind all events ── */

    function bindEvents() {
        if ( ! popup ) return;

        // Close buttons.
        var closeBtn = popup.querySelector( '[data-wsb-atc-close]' );
        if ( closeBtn ) closeBtn.addEventListener( 'click', hidePopup );
        var overlay = popup.querySelector( '[data-wsb-atc-overlay]' );
        // Close on overlay click — but NOT on touch-move (prevents closing on mobile scroll).
        if ( overlay ) {
            var touchMoved = false;
            overlay.addEventListener( 'touchstart', function () { touchMoved = false; }, { passive: true } );
            overlay.addEventListener( 'touchmove', function () { touchMoved = true; }, { passive: true } );
            overlay.addEventListener( 'click', function () { if ( ! touchMoved ) hidePopup(); } );
        }
        var contBtn = popup.querySelector( '[data-wsb-atc-continue]' );
        if ( contBtn ) contBtn.addEventListener( 'click', hidePopup );

        // "+" of a suggested product without variations.
        popup.addEventListener( 'click', function ( e ) {
            if ( e.target.closest( '[data-wsb-quick]' ) ) { stopAutoClose(); return; }
            var more = e.target.closest( '[data-wsb-atc-more]' );
            if ( ! more || more.getAttribute( 'aria-busy' ) === 'true' ) return;
            var pid = parseInt( more.getAttribute( 'data-wsb-atc-more' ), 10 );
            stopAutoClose();
            more.setAttribute( 'aria-busy', 'true' );
            WSB.addToCart( pid, 1, 'added_to_cart_popup' ).then( function ( ok ) {
                more.removeAttribute( 'aria-busy' );
                if ( ! ok ) { window.location.href = more.parentNode.querySelector( 'a' ).href; return; }
                lastClicked = { pid: pid, qty: 1 };
                lastShown = 0;
                onNativeAdded( null, null, null, null );
            } );
        } );
        document.addEventListener( 'keydown', function ( e ) {
            // The quick-choice window opens over this one and closes first.
            if ( document.querySelector( 'dialog[open]' ) ) return;
            if ( e.key === 'Escape' && popup.classList.contains( 'wsb-atc-popup--active' ) ) hidePopup();
        } );
        document.addEventListener( 'keydown', trapFocus );

        // Pause auto-close on hover.
        var content = popup.querySelector( '.wsb-atc-popup__content' );
        if ( content ) {
            content.addEventListener( 'mouseenter', stopAutoClose );
            content.addEventListener( 'mouseleave', function () {
                if ( popup.classList.contains( 'wsb-atc-popup--active' ) ) startAutoClose();
            } );
        }

        // FLOW 1: Intercept form.cart for AJAX add-to-cart + popup.
        interceptFormSubmit();

        // FLOW 1b: WooCommerce's own AJAX buttons (related products, shop loop).
        document.addEventListener( 'click', function ( e ) {
            var t = e.target && e.target.nodeType === 1 ? e.target : null;
            var btn = t && t.closest( '.add_to_cart_button, .ajax_add_to_cart, [data-product_id]' );
            if ( btn ) lastClicked = productFromButton( btn );
        }, true );
        // Several products at once (Bought Together bundle): show them all.
        document.addEventListener( 'wsb:items-added', function ( e ) {
            var d = e.detail || {};
            if ( ! d.items || ! d.items.length ) return;
            lastShown = Date.now(); // the added_to_cart that follows is the same add
            showAdded( d.items, d.summary || {} );
        } );
        document.body.addEventListener( 'wc-blocks_added_to_cart', function () {
            if ( ! ownTrigger ) onNativeAdded( null, null, null, null );
        } );
        if ( window.jQuery ) {
            window.jQuery( document.body ).on( 'added_to_cart', onNativeAdded );
            window.jQuery( document.body ).on( 'removed_from_cart', refreshFloatingCount );
        }
        document.addEventListener( 'wsb:cart-updated', function () {
            if ( ! ownTrigger ) refreshFloatingCount();
        } );

        // A page from a full-page cache carries another visitor's cart count.
        var floatCount = document.querySelector( '[data-wsb-atc-float-count]' );
        if ( floatCount ) {
            var filled = /(^|; )woocommerce_items_in_cart=[1-9]/.test( document.cookie );
            if ( ! filled ) updateFloatingCount( 0 );
            else refreshFloatingCount();
        }

        // FLOW 2: Floating cart button.
        var floatBtn = document.querySelector( '[data-wsb-atc-float-btn]' );
        if ( floatBtn ) {
            floatBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                var floatEl = floatBtn.closest( '[data-wsb-atc-float]' );
                var action  = floatEl ? floatEl.dataset.wsbFloatAction : 'open_popup';
                var cartUrl = floatEl ? floatEl.dataset.wsbCartUrl : '';
                if ( action === 'open_popup' ) openCartPopup();
                else if ( action === 'cart_page' && cartUrl ) window.location.href = cartUrl;
            } );
        }
    }

    /* ── Init ── */

    function init() {
        if ( ! parseConfig() ) return;
        bindEvents();
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else { init(); }
} )();
