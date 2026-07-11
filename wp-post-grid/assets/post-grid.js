/**
 * WP Post Grid  v2.0.0
 * Progressive enhancement only. The grid is fully functional without JS.
 *
 * - Fades images in once they finish loading (adds .is-loaded).
 * - Marks images that were already cached as loaded immediately.
 * - Replaces broken images with the styled gradient placeholder.
 */
( function () {
	'use strict';

	// Signal to CSS that JS is available (opacity handled by .is-loaded).
	document.documentElement.classList.remove( 'no-js' );

	var PLACEHOLDER_SVG =
		'<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true" focusable="false">' +
		'<rect x="3" y="4" width="18" height="16" rx="2"/>' +
		'<circle cx="8.5" cy="9.5" r="1.6"/>' +
		'<path d="M21 16l-4.5-4.5L7 21"/>' +
		'</svg>';

	function markLoaded( img ) {
		img.classList.add( 'is-loaded' );
	}

	function replaceWithPlaceholder( img ) {
		var span = document.createElement( 'span' );
		span.className = 'wpg-thumb wpg-thumb--placeholder';
		span.setAttribute( 'aria-hidden', 'true' );
		span.innerHTML = PLACEHOLDER_SVG;
		if ( img.parentNode ) {
			img.parentNode.replaceChild( span, img );
		}
	}

	function enhance( img ) {
		// Already finished (e.g. served from cache before JS ran).
		if ( img.complete ) {
			if ( img.naturalWidth === 0 ) {
				replaceWithPlaceholder( img );
			} else {
				markLoaded( img );
			}
			return;
		}

		img.addEventListener( 'load', function () {
			markLoaded( img );
		} );

		img.addEventListener( 'error', function () {
			replaceWithPlaceholder( img );
		} );
	}

	function run() {
		var images = document.querySelectorAll( '.wpg .wpg-thumb' );
		for ( var i = 0; i < images.length; i++ ) {
			if ( images[ i ].tagName === 'IMG' ) {
				enhance( images[ i ] );
			}
		}
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', run );
	} else {
		run();
	}
} )();
