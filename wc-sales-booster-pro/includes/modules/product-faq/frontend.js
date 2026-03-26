/**
 * Product FAQ — Frontend Script
 *
 * Accordion toggle (single or multi-open), smooth height transition
 * using max-height, and show more/less functionality.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */
( function () {
    'use strict';

    const CONTAINER_SELECTOR = '[data-wsb-product-faq]';
    const TOGGLE_SELECTOR    = '[data-wsb-faq-toggle]';
    const ANSWER_SELECTOR    = '[data-wsb-faq-answer]';
    const ITEM_SELECTOR      = '[data-wsb-faq-item]';
    const SHOW_MORE_SELECTOR = '[data-wsb-faq-show-more]';
    const OPEN_CLASS         = 'wsb-product-faq__answer--open';
    const HIDDEN_CLASS       = 'wsb-product-faq__item--hidden';
    const REVEALED_CLASS     = 'wsb-product-faq__item--revealed';

    /**
     * Initialise all FAQ containers on the page.
     */
    function init() {
        const containers = document.querySelectorAll( CONTAINER_SELECTOR );
        containers.forEach( setupContainer );
    }

    /**
     * Set up a single FAQ container.
     *
     * @param {HTMLElement} container The FAQ wrapper element.
     */
    function setupContainer( container ) {
        const multiOpen = container.getAttribute( 'data-wsb-faq-multi' ) === '1';

        // Accordion toggles.
        container.addEventListener( 'click', function ( e ) {
            const toggle = e.target.closest( TOGGLE_SELECTOR );
            if ( ! toggle ) {
                return;
            }

            const item   = toggle.closest( ITEM_SELECTOR );
            const answer = item ? item.querySelector( ANSWER_SELECTOR ) : null;
            if ( ! answer ) {
                return;
            }

            const isOpen = toggle.getAttribute( 'aria-expanded' ) === 'true';

            // If single-open mode, close all others first.
            if ( ! multiOpen && ! isOpen ) {
                closeAll( container );
            }

            if ( isOpen ) {
                closeItem( toggle, answer );
            } else {
                openItem( toggle, answer );
            }
        } );

        // Show more / show less button.
        const showMoreBtn = container.querySelector( SHOW_MORE_SELECTOR );
        if ( showMoreBtn ) {
            setupShowMore( container, showMoreBtn );
        }
    }

    /**
     * Open a single FAQ item.
     *
     * @param {HTMLElement} toggle The question button.
     * @param {HTMLElement} answer The answer panel.
     */
    function openItem( toggle, answer ) {
        toggle.setAttribute( 'aria-expanded', 'true' );
        answer.setAttribute( 'aria-hidden', 'false' );
        answer.classList.add( OPEN_CLASS );
    }

    /**
     * Close a single FAQ item.
     *
     * @param {HTMLElement} toggle The question button.
     * @param {HTMLElement} answer The answer panel.
     */
    function closeItem( toggle, answer ) {
        toggle.setAttribute( 'aria-expanded', 'false' );
        answer.setAttribute( 'aria-hidden', 'true' );
        answer.classList.remove( OPEN_CLASS );
    }

    /**
     * Close all open FAQ items within a container.
     *
     * @param {HTMLElement} container The FAQ wrapper.
     */
    function closeAll( container ) {
        const openToggles = container.querySelectorAll(
            TOGGLE_SELECTOR + '[aria-expanded="true"]'
        );

        openToggles.forEach( function ( toggle ) {
            const item   = toggle.closest( ITEM_SELECTOR );
            const answer = item ? item.querySelector( ANSWER_SELECTOR ) : null;
            if ( answer ) {
                closeItem( toggle, answer );
            }
        } );
    }

    /**
     * Set up the show more / show less toggle.
     *
     * @param {HTMLElement} container    The FAQ wrapper.
     * @param {HTMLElement} showMoreBtn  The show more button.
     */
    function setupShowMore( container, showMoreBtn ) {
        var expanded = false;
        var showText = showMoreBtn.getAttribute( 'data-show-text' ) || 'View all questions';
        var hideText = showMoreBtn.getAttribute( 'data-hide-text' ) || 'Show fewer questions';
        var countSpan = showMoreBtn.querySelector( '.wsb-product-faq__show-more-count' );

        showMoreBtn.addEventListener( 'click', function () {
            expanded = ! expanded;

            var hiddenItems = container.querySelectorAll( '.' + HIDDEN_CLASS );
            hiddenItems.forEach( function ( item ) {
                if ( expanded ) {
                    item.classList.add( REVEALED_CLASS );
                } else {
                    item.classList.remove( REVEALED_CLASS );
                }
            } );

            // Update button text.
            var textNodes = showMoreBtn.childNodes;
            for ( var i = 0; i < textNodes.length; i++ ) {
                if ( textNodes[ i ].nodeType === Node.TEXT_NODE ) {
                    textNodes[ i ].textContent = expanded ? hideText + ' ' : showText + ' ';
                    break;
                }
            }

            if ( countSpan ) {
                countSpan.style.display = expanded ? 'none' : '';
            }
        } );
    }

    /* -----------------------------------------------------------
       Boot
       ----------------------------------------------------------- */
    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
