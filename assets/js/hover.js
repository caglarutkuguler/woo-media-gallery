/* MEG Product Video & Media Gallery: second picture or video while the mouse is over a product in a list. */
( function () {
	'use strict';

	if ( ! window.matchMedia || ! window.matchMedia( '(hover: hover)' ).matches ) {
		return;
	}

	var still = window.matchMedia( '(prefers-reduced-motion: reduce)' );

	function cardOf( element ) {
		var card = element.closest ? element.closest( 'li.product, li.wc-block-product, .wc-block-grid__product, .wp-block-post' ) : null;

		return card && card.querySelector( '.megv-mg-hover' ) ? card : null;
	}

	function show( card ) {
		var marker = card.querySelector( '.megv-mg-hover' );
		var picture = card.querySelector( 'img:not(.megv-mg-hover-layer)' );
		var video = marker.getAttribute( 'data-video' );
		var image = marker.getAttribute( 'data-image' );
		var layer = card.megvLayer;

		if ( ! picture || ( video && still.matches ) ) {
			return;
		}

		if ( ! layer ) {
			layer = document.createElement( video ? 'video' : 'img' );
			layer.className = 'megv-mg-hover-layer';
			layer.setAttribute( 'aria-hidden', 'true' );

			if ( video ) {
				layer.muted = true;
				layer.loop = true;
				layer.playsInline = true;
				layer.preload = 'none';
				layer.src = video;
			} else {
				layer.alt = '';
				layer.src = image;
			}

			card.megvLayer = layer;
		}

		if ( window.getComputedStyle( picture.parentNode ).position === 'static' ) {
			picture.parentNode.style.position = 'relative';
		}

		picture.parentNode.insertBefore( layer, picture.nextSibling );
		layer.style.top = picture.offsetTop + 'px';
		layer.style.left = picture.offsetLeft + 'px';
		layer.style.width = picture.offsetWidth + 'px';
		layer.style.height = picture.offsetHeight + 'px';
		// Letterboxed rather than cut when the video has another shape than the product pictures.
		if ( video ) {
			layer.style.background = '#000';
			layer.style.objectFit = 'contain';
			var promise = layer.play();

			if ( promise && promise.catch ) {
				promise.catch( function () {} );
			}
		}
	}

	function hide( card ) {
		var layer = card.megvLayer;

		if ( layer ) {
			if ( layer.pause ) {
				layer.pause();
			}
			layer.remove();
		}
	}

	document.addEventListener( 'pointerover', function ( event ) {
		var card = event.pointerType === 'mouse' ? cardOf( event.target ) : null;

		if ( card && ! card.contains( event.relatedTarget ) ) {
			show( card );
		}
	} );
	document.addEventListener( 'pointerout', function ( event ) {
		var card = cardOf( event.target );

		if ( card && ! card.contains( event.relatedTarget ) ) {
			hide( card );
		}
	} );
}() );
