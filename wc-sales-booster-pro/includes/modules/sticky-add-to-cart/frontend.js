/**
 * Sticky Add to Cart — Frontend Script
 *
 * Shows the bar once the original add-to-cart button has scrolled out of view,
 * and keeps it in step with the real product form: quantity, variation
 * choices, the chosen variation's price/image/availability. Adding always goes
 * through the real form, so WooCommerce's validation (and the Added-to-Cart
 * popup, when active) apply exactly as for the page button.
 */
( function () {
    'use strict';

    var VIS_CLS  = 'wsb-satc--visible';
    var BTN_SEL  = '.single_add_to_cart_button';
    var FORM_SEL = 'form.cart';

    function init() {
        var bar = document.querySelector( '[data-wsb-sticky-atc]' );
        if ( ! bar ) return;

        var form        = document.querySelector( FORM_SEL );
        var originalBtn = document.querySelector( BTN_SEL ) || ( form && form.querySelector( 'button[type="submit"]' ) );
        if ( ! form || ! originalBtn ) return;

        var ctx = {
            bar: bar,
            form: form,
            isVariable: bar.getAttribute( 'data-product-type' ) === 'variable',
            isGrouped: bar.getAttribute( 'data-product-type' ) === 'grouped',
            priceEl: bar.querySelector( '[data-wsb-satc-price]' ),
            imgEl: bar.querySelector( '[data-wsb-satc-img]' ),
            addBtn: bar.querySelector( '[data-wsb-satc-add]' ),
            buyBtn: bar.querySelector( '[data-wsb-satc-buy]' ),
            notice: bar.querySelector( '[data-wsb-satc-notice]' ),
            qty: bar.querySelector( '[data-wsb-satc-qty]' ),
        };
        ctx.defaultPrice = ctx.priceEl ? ctx.priceEl.innerHTML : '';
        ctx.panel  = bar.querySelector( '[data-wsb-satc-panel]' );
        ctx.choice = bar.querySelector( '[data-wsb-satc-choice]' );
        ctx.pick   = bar.querySelector( '.wsb-pick' );
        ctx.defaultImg   = ctx.imgEl ? ctx.imgEl.getAttribute( 'src' ) : '';

        setupVisibility( bar, originalBtn );
        setupQuantity( ctx );
        if ( ctx.isVariable ) setupVariations( ctx );
        if ( ctx.panel ) setupPanel( ctx );
        setupButtons( ctx );
    }

    /* ── Show / Hide ── */
    function setupVisibility( bar, target ) {
        // A scroll check (rAF-throttled) rather than an IntersectionObserver:
        // a jump straight past the button — anchor links to reviews, restored
        // scroll position, "back to top" — never crosses the viewport, so an
        // observer would not fire and the bar would stay hidden.
        var ticking = false;
        function check() {
            ticking = false;
            toggleBar( bar, target.getBoundingClientRect().bottom < 0 );
        }
        function onScroll() {
            if ( ! ticking ) {
                ticking = true;
                window.requestAnimationFrame( check );
            }
        }
        window.addEventListener( 'scroll', onScroll, { passive: true } );
        window.addEventListener( 'resize', onScroll, { passive: true } );
        check();
    }

    function toggleBar( bar, show ) {
        if ( bar.classList.contains( VIS_CLS ) === show && bar.inert === ! show ) return;
        bar.classList.toggle( VIS_CLS, show );
        bar.setAttribute( 'aria-hidden', show ? 'false' : 'true' );
        if ( ! show && bar._wsbClose ) bar._wsbClose();
        // Hidden bar: its controls must not be reachable with the keyboard.
        bar.inert = ! show;

        // Publish the bar's height so other floating elements (purchase
        // notifications, chat, floating cart) sit above it instead of under it.
        var root = document.documentElement.style;
        if ( show && bar.classList.contains( 'wsb-satc--bottom' ) ) {
            root.setProperty( '--wsb-bottom-offset', bar.offsetHeight + 'px' );
        } else {
            root.removeProperty( '--wsb-bottom-offset' );
        }
    }

    /* ── Quantity ── */
    function setupQuantity( ctx ) {
        var input = ctx.qty;
        if ( ! input ) return;
        var minus = ctx.bar.querySelector( '[data-wsb-satc-qty-minus]' );
        var plus  = ctx.bar.querySelector( '[data-wsb-satc-qty-plus]' );

        function set( v ) {
            var min = parseInt( input.min, 10 ) || 1;
            var max = parseInt( input.max, 10 ) || Infinity;
            v = Math.max( min, Math.min( max, parseInt( v, 10 ) || min ) );
            input.value = v;
            var orig = ctx.form.querySelector( 'input.qty' );
            if ( orig && orig.value !== String( v ) ) {
                orig.value = v;
                orig.dispatchEvent( new Event( 'change', { bubbles: true } ) );
            }
        }

        if ( minus ) minus.addEventListener( 'click', function () { set( ( parseInt( input.value, 10 ) || 1 ) - 1 ); } );
        if ( plus ) plus.addEventListener( 'click', function () { set( ( parseInt( input.value, 10 ) || 1 ) + 1 ); } );
        input.addEventListener( 'change', function () { set( input.value ); } );

        // Original → sticky (typing, and theme +/- buttons that only fire
        // jQuery events).
        function fromOriginal() {
            var orig = ctx.form.querySelector( 'input.qty' );
            if ( orig && orig.value ) input.value = orig.value;
        }
        ctx.form.addEventListener( 'input', function ( e ) {
            if ( e.target && e.target.classList && e.target.classList.contains( 'qty' ) ) fromOriginal();
        } );
        ctx.form.addEventListener( 'change', function ( e ) {
            if ( e.target && e.target.classList && e.target.classList.contains( 'qty' ) ) fromOriginal();
        } );
        if ( window.jQuery ) window.jQuery( ctx.form ).on( 'change', 'input.qty', fromOriginal );
    }

    /* ── Variations: WooCommerce says which one is chosen ── */
    function setupVariations( ctx ) {
        if ( ! window.jQuery ) return;
        window.jQuery( ctx.form )
            .on( 'found_variation', function ( e, variation ) { applyVariation( ctx, variation ); } )
            .on( 'reset_data hide_variation', function () { resetVariation( ctx ); } );
    }

    /* ── Panel with the options as buttons (picker.js keeps it in step with
       the product form) ── */
    function setupPanel( ctx ) {
        var calm = window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;

        ctx.open = function ( focus ) {
            ctx.panel.hidden = false;
            if ( calm ) ctx.panel.classList.add( 'is-open' );
            else window.requestAnimationFrame( function () { ctx.panel.classList.add( 'is-open' ); } );
            if ( ctx.choice ) ctx.choice.setAttribute( 'aria-expanded', 'true' );
            if ( focus ) {
                var b = ctx.panel.querySelector( '.wsb-pick__opt.is-on, .wsb-pick__opt' );
                if ( b ) b.focus();
            }
        };
        ctx.close = ctx.bar._wsbClose = function () {
            if ( ctx.panel.hidden ) return;
            var inside = ctx.panel.contains( document.activeElement );
            ctx.panel.classList.remove( 'is-open' );
            ctx.panel.hidden = true;
            if ( ctx.choice ) {
                ctx.choice.setAttribute( 'aria-expanded', 'false' );
                if ( inside ) ctx.choice.focus();
            } else if ( inside && ctx.addBtn ) {
                ctx.addBtn.focus();
            }
        };

        if ( ctx.choice ) ctx.choice.addEventListener( 'click', function () { if ( ctx.panel.hidden ) ctx.open( true ); else ctx.close(); } );
        ctx.bar.querySelector( '[data-wsb-satc-close]' ).addEventListener( 'click', ctx.close );
        document.addEventListener( 'keydown', function ( e ) { if ( e.key === 'Escape' ) ctx.close(); } );
        document.addEventListener( 'click', function ( e ) { if ( ! ctx.bar.contains( e.target ) ) ctx.close(); } );

        // "Azul / M" on the button of the bar.
        var text = ctx.bar.querySelector( '[data-wsb-satc-chosen]' );
        var dot  = ctx.bar.querySelector( '[data-wsb-satc-dot]' );
        function label() {
            if ( ! text ) return;
            var names = [], color = '';
            ctx.pick.querySelectorAll( '.wsb-pick__opt.is-on' ).forEach( function ( b ) {
                names.push( b.getAttribute( 'data-n' ) );
                var d = b.querySelector( '.wsb-pick__dot' );
                if ( d ) color = d.style.background;
            } );
            text.textContent = names.join( ' / ' ) || text.getAttribute( 'data-empty' );
            dot.hidden = ! color;
            dot.style.background = color;
        }
        ctx.pick.addEventListener( 'click', function () { window.setTimeout( label, 0 ); } );
        ctx.pick.addEventListener( 'wsb:pick', function ( e ) {
            label();
            if ( e.detail.value ) hideNotice( ctx );
            // Everything chosen here: back to the bar, ready to add.
            if ( e.detail.value && ! e.detail.silent && ! ctx.panel.hidden ) window.setTimeout( ctx.close, 350 );
        } );
        ctx.form.addEventListener( 'change', function () { window.setTimeout( label, 0 ); } );
        if ( window.jQuery ) window.jQuery( ctx.form ).on( 'woocommerce_variation_has_changed reset_data found_variation', function () { window.setTimeout( label, 0 ); } );
        window.setTimeout( label, 0 );
    }

    function applyVariation( ctx, v ) {
        if ( ctx.priceEl && v.price_html ) ctx.priceEl.innerHTML = v.price_html;
        if ( ctx.imgEl && v.image && ( v.image.gallery_thumbnail_src || v.image.thumb_src ) ) {
            ctx.imgEl.src = v.image.gallery_thumbnail_src || v.image.thumb_src;
        }
        var buyable = v.is_purchasable && v.is_in_stock;
        ctx.bar.classList.toggle( 'wsb-satc--unavailable', ! buyable );
        if ( ctx.addBtn ) {
            ctx.addBtn.textContent = ctx.bar.getAttribute( 'data-text-add' ) || ctx.addBtn.textContent;
            ctx.addBtn.disabled = ! buyable;
        }
        if ( ctx.buyBtn ) ctx.buyBtn.disabled = ! buyable;
        if ( ctx.qty ) {
            ctx.qty.max = v.max_qty > 0 ? v.max_qty : '';
            ctx.qty.min = v.min_qty > 0 ? v.min_qty : 1;
            if ( v.max_qty > 0 && parseInt( ctx.qty.value, 10 ) > v.max_qty ) ctx.qty.value = v.max_qty;
        }
        hideNotice( ctx );
    }

    function resetVariation( ctx ) {
        if ( ctx.priceEl ) ctx.priceEl.innerHTML = ctx.defaultPrice;
        if ( ctx.imgEl && ctx.defaultImg ) ctx.imgEl.src = ctx.defaultImg;
        ctx.bar.classList.remove( 'wsb-satc--unavailable' );
        if ( ctx.addBtn ) {
            ctx.addBtn.textContent = ctx.bar.getAttribute( 'data-text-var' ) || ctx.addBtn.textContent;
            ctx.addBtn.disabled = false;
        }
        if ( ctx.buyBtn ) ctx.buyBtn.disabled = false;
    }

    /* ── Options still missing ── */
    function needsOptions( ctx ) {
        if ( ! ctx.isVariable ) return false;
        var vid = ctx.form.querySelector( 'input[name="variation_id"]' );
        return ! vid || ! parseInt( vid.value, 10 );
    }

    function showNotice( ctx ) {
        // Open the options here; without them, go to the product form.
        if ( ctx.panel ) {
            var closed = ctx.panel.hidden;
            ctx.open( false );
            // The first press just opens it; insisting points at what is missing.
            if ( ! closed && window.WSB && window.WSB.pickMissing ) window.WSB.pickMissing( ctx.pick );
            else { var b = ctx.panel.querySelector( '.wsb-pick__opt' ); if ( b ) b.focus(); }
            return;
        }
        if ( ctx.notice ) ctx.notice.hidden = false;
        ctx.form.scrollIntoView( { behavior: 'smooth', block: 'center' } );
        var firstSel = ctx.form.querySelector( '.variations select' );
        if ( firstSel ) setTimeout( function () { firstSel.focus( { preventScroll: true } ); }, 400 );
    }

    function hideNotice( ctx ) {
        if ( ctx.notice ) ctx.notice.hidden = true;
    }

    /* ── Buttons ── */
    function setupButtons( ctx ) {
        if ( ctx.addBtn ) {
            ctx.addBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                if ( ctx.isGrouped ) {
                    ctx.form.scrollIntoView( { behavior: 'smooth', block: 'center' } );
                    return;
                }
                // Instead of WooCommerce's alert() for a missing choice.
                if ( needsOptions( ctx ) ) {
                    showNotice( ctx );
                    return;
                }
                var btn = ctx.form.querySelector( BTN_SEL ) || ctx.form.querySelector( 'button[type="submit"]' );
                if ( btn ) btn.click();
            } );
        }

        if ( ctx.buyBtn ) {
            ctx.buyBtn.addEventListener( 'click', function ( e ) {
                e.preventDefault();
                if ( needsOptions( ctx ) ) {
                    showNotice( ctx );
                    return;
                }
                // Submit the real form natively (no AJAX popup): WooCommerce
                // adds the chosen variation and quantity and, told by the
                // wsb_buy_now flag, continues to checkout (or cart).
                var form = ctx.form;
                var flag = form.querySelector( 'input[name="wsb_buy_now"]' ) || document.createElement( 'input' );
                flag.type = 'hidden';
                flag.name = 'wsb_buy_now';
                flag.value = ctx.bar.getAttribute( 'data-buy-dest' ) || 'checkout';
                form.appendChild( flag );

                // Simple products carry their ID on the submit button only.
                if ( ! form.querySelector( '[name="add-to-cart"]:not(button)' ) ) {
                    var btn = form.querySelector( 'button[name="add-to-cart"]' );
                    if ( btn ) {
                        var id = document.createElement( 'input' );
                        id.type = 'hidden';
                        id.name = 'add-to-cart';
                        id.value = btn.value;
                        form.appendChild( id );
                    }
                }
                ctx.buyBtn.disabled = true;
                HTMLFormElement.prototype.submit.call( form );
            } );
        }
    }

    /* ── Boot ── */
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
