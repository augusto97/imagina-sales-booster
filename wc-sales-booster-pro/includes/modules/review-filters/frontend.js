/**
 * Review Filters — Frontend JS
 *
 * Filters WooCommerce reviews in the DOM by star rating, verified status,
 * and text search. Vanilla ES6, no jQuery.
 *
 * @package WSB_Pro
 * @since   1.0.0
 */

( function () {
    'use strict';

    /**
     * Initialize a single review filters instance.
     *
     * @param {HTMLElement} container The filters container.
     */
    function initFilters( container ) {
        var state = {
            star: 0,
            verified: false,
            search: ''
        };

        var reviewList    = document.querySelector( '.comment-list' );
        var reviews       = reviewList ? reviewList.querySelectorAll( '.review' ) : [];
        var starButtons   = container.querySelectorAll( '[data-wsb-rf-star]' );
        var verifiedBtn   = container.querySelector( '[data-wsb-rf-verified]' );
        var clearBtn      = container.querySelector( '[data-wsb-rf-clear]' );
        var searchInput   = container.querySelector( '[data-wsb-rf-search]' );
        var statusEl      = container.querySelector( '[data-wsb-rf-status]' );

        if ( ! reviews.length ) {
            return;
        }

        // Star bar click handlers.
        starButtons.forEach( function ( btn ) {
            btn.addEventListener( 'click', function () {
                var rating = parseInt( btn.getAttribute( 'data-wsb-rf-star' ), 10 );

                if ( state.star === rating ) {
                    state.star = 0;
                    btn.classList.remove( 'wsb-review-filters__bar-row--active' );
                } else {
                    starButtons.forEach( function ( b ) {
                        b.classList.remove( 'wsb-review-filters__bar-row--active' );
                    } );
                    state.star = rating;
                    btn.classList.add( 'wsb-review-filters__bar-row--active' );
                }

                applyFilters();
            } );
        } );

        // Verified filter toggle.
        if ( verifiedBtn ) {
            verifiedBtn.addEventListener( 'click', function () {
                state.verified = ! state.verified;
                verifiedBtn.classList.toggle( 'wsb-review-filters__btn--active', state.verified );
                verifiedBtn.setAttribute( 'aria-pressed', state.verified ? 'true' : 'false' );
                applyFilters();
            } );
        }

        // Clear all filters.
        if ( clearBtn ) {
            clearBtn.addEventListener( 'click', function () {
                state.star     = 0;
                state.verified = false;
                state.search   = '';

                starButtons.forEach( function ( b ) {
                    b.classList.remove( 'wsb-review-filters__bar-row--active' );
                } );

                if ( verifiedBtn ) {
                    verifiedBtn.classList.remove( 'wsb-review-filters__btn--active' );
                    verifiedBtn.setAttribute( 'aria-pressed', 'false' );
                }

                if ( searchInput ) {
                    searchInput.value = '';
                }

                applyFilters();
            } );
        }

        // Search input with debounce.
        if ( searchInput ) {
            var searchTimer = null;
            searchInput.addEventListener( 'input', function () {
                clearTimeout( searchTimer );
                searchTimer = setTimeout( function () {
                    state.search = searchInput.value.trim().toLowerCase();
                    applyFilters();
                }, 300 );
            } );
        }

        /**
         * Apply all active filters to the review list.
         */
        function applyFilters() {
            var visible = 0;
            var hasFilters = state.star > 0 || state.verified || state.search.length > 0;

            reviews.forEach( function ( review ) {
                var show = true;

                // Star filter.
                if ( state.star > 0 ) {
                    var ratingEl = review.querySelector( '.rating, .star-rating, [class*="star-rating"]' );
                    var reviewRating = getRating( review, ratingEl );
                    if ( reviewRating !== state.star ) {
                        show = false;
                    }
                }

                // Verified filter.
                if ( show && state.verified ) {
                    var isVerified = review.querySelector( '.verified, .woocommerce-review__verified, [class*="verified"]' );
                    if ( ! isVerified ) {
                        show = false;
                    }
                }

                // Text search.
                if ( show && state.search.length > 0 ) {
                    var textContent = review.textContent.toLowerCase();
                    if ( textContent.indexOf( state.search ) === -1 ) {
                        show = false;
                    }
                }

                review.style.display = show ? '' : 'none';

                if ( show ) {
                    visible++;
                }
            } );

            // Show/hide clear button.
            if ( clearBtn ) {
                clearBtn.style.display = hasFilters ? '' : 'none';
            }

            // Update status message.
            if ( statusEl ) {
                if ( hasFilters ) {
                    statusEl.textContent = visible + ' of ' + reviews.length + ' reviews shown';
                    statusEl.style.display = '';
                } else {
                    statusEl.style.display = 'none';
                }
            }
        }

        /**
         * Extract star rating from a review element.
         *
         * @param {HTMLElement} review   The review container.
         * @param {HTMLElement} ratingEl The rating sub-element.
         * @return {number} Star rating (1-5) or 0 if not found.
         */
        function getRating( review, ratingEl ) {
            if ( ! ratingEl ) {
                return 0;
            }

            // Try WooCommerce star-rating width approach.
            var starSpan = ratingEl.querySelector( 'span' );
            if ( starSpan ) {
                var width = starSpan.style.width;
                if ( width ) {
                    var percent = parseFloat( width );
                    if ( ! isNaN( percent ) ) {
                        return Math.round( percent / 20 );
                    }
                }
            }

            // Try aria-label or title attribute.
            var label = ratingEl.getAttribute( 'aria-label' ) || ratingEl.getAttribute( 'title' ) || '';
            var match = label.match( /(\d)/ );
            if ( match ) {
                return parseInt( match[1], 10 );
            }

            // Try class-based rating (e.g., star-rating-5).
            var cls = ratingEl.className || '';
            var clsMatch = cls.match( /(\d)/ );
            if ( clsMatch ) {
                return parseInt( clsMatch[1], 10 );
            }

            return 0;
        }
    }

    /**
     * Initialize all review filter instances.
     */
    function init() {
        var containers = document.querySelectorAll( '[data-wsb-review-filters]' );

        if ( ! containers.length ) {
            return;
        }

        containers.forEach( function ( el ) {
            initFilters( el );
        } );
    }

    if ( document.readyState === 'loading' ) {
        document.addEventListener( 'DOMContentLoaded', init );
    } else {
        init();
    }
} )();
