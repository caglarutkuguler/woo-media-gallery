/* MEG Product Video & Media Gallery: places the media buttons with the gallery and plays the media over it. */
( function () {
	'use strict';

	var settings = window.megvMg || { i18n: {} };
	var text = settings.i18n;

	function make( tag, className, label ) {
		var element = document.createElement( tag );

		if ( className ) {
			element.className = className;
		}
		if ( label ) {
			element.textContent = label;
		}
		if ( tag === 'button' ) {
			element.type = 'button';
		}

		return element;
	}

	function init( root ) {
		// The product, or the quick view, or the page when a theme uses neither.
		var scope = root.closest( '.product, .megv-qv-content, main' ) || document.body;
		var items = Array.prototype.slice.call( root.querySelectorAll( '.megv-mg__item' ) );
		var variation = 0;
		var stage = null;
		var opener = null;
		var timer = 0;

		// Only a gallery of this product; related product cards have none of these classes.
		function gallery() {
			return scope.querySelector( '.woocommerce-product-gallery' ) || scope.querySelector( '.wp-block-woocommerce-product-gallery' );
		}

		// Whether the buttons are not yet at the end of the gallery, below whatever the theme added.
		function misplaced( target ) {
			if ( target.classList.contains( 'woocommerce-product-gallery' ) ) {
				return root.parentNode !== target || ( !! root.nextElementSibling && root.nextElementSibling !== stage );
			}

			return target.nextElementSibling !== root;
		}

		function place() {
			var target = gallery();

			if ( ! target || ! misplaced( target ) ) {
				return;
			}

			if ( target.classList.contains( 'woocommerce-product-gallery' ) ) {
				target.appendChild( root );
			} else {
				target.parentNode.insertBefore( root, target.nextSibling );
			}
		}

		function close( restoreFocus ) {
			if ( ! stage ) {
				return;
			}

			var video = stage.querySelector( 'video' );

			if ( video ) {
				video.pause();
			}

			stage.remove();
			stage = null;

			if ( opener ) {
				opener.setAttribute( 'aria-pressed', 'false' );
				if ( restoreFocus ) {
					opener.focus();
				}
			}

			opener = null;
		}

		// Lay the player exactly over the big picture, whatever the gallery is made of.
		function fit() {
			if ( ! stage || stage.classList.contains( 'megv-mg-stage--static' ) ) {
				return;
			}

			var target = gallery();
			var picture = target && ( target.querySelector( '.flex-viewport' ) || target.querySelector( '.wc-block-product-gallery-large-image' ) || target.querySelector( '.woocommerce-product-gallery__wrapper' ) );

			if ( ! picture ) {
				return;
			}

			var box = picture.getBoundingClientRect();
			var base = stage.offsetParent ? stage.offsetParent.getBoundingClientRect() : { top: 0, left: 0 };

			// A very low picture would leave no room for the controls of the player.
			stage.style.top = ( box.top - base.top ) + 'px';
			stage.style.left = ( box.left - base.left ) + 'px';
			stage.style.width = box.width + 'px';
			stage.style.height = Math.max( box.height, 220 ) + 'px';
		}

		function playVideo( body, media ) {
			var video = make( 'video' );

			video.controls = true;
			video.playsInline = true;
			video.preload = 'none';
			video.poster = media.poster;
			video.setAttribute( 'aria-label', media.title || text.video );

			if ( media.captions ) {
				var track = make( 'track' );

				track.kind = 'captions';
				track.label = text.captions;
				track.srclang = media.lang;
				track.src = media.captions;
				video.appendChild( track );
			}

			var source = make( 'source' );

			source.src = media.src;
			source.type = media.mime;
			source.addEventListener( 'error', function () {
				var note = make( 'p', 'megv-mg-note', text.error + ' ' );
				var link = make( 'a', '', text.download );

				note.setAttribute( 'role', 'alert' );
				link.href = media.src;
				note.appendChild( link );
				video.remove();
				body.appendChild( note );
			} );
			video.appendChild( source );
			body.appendChild( video );

			var promise = video.play();

			if ( promise && promise.catch ) {
				promise.catch( function () {} );
			}

			video.focus();
		}

		// The frame of a video site is created only here, after a click.
		function loadFrame( body, media ) {
			var frame = make( 'iframe' );

			frame.title = media.title || media.provider;
			frame.allow = 'autoplay; fullscreen; picture-in-picture; encrypted-media';
			frame.allowFullscreen = true;
			frame.referrerPolicy = 'strict-origin-when-cross-origin';
			frame.src = media.src + '&autoplay=1';
			body.textContent = '';
			body.appendChild( frame );
			frame.focus();
		}

		function playExternal( body, media ) {
			if ( ! settings.ask ) {
				loadFrame( body, media );
				return;
			}

			var note = make( 'p', 'megv-mg-note', text.ask.replace( '%s', media.provider ) );
			var go = make( 'button', 'megv-mg-go', text.play );

			go.addEventListener( 'click', function () {
				loadFrame( body, media );
			} );
			body.appendChild( note );
			body.appendChild( go );
			go.focus();
		}

		function spin( body, media ) {
			var total = media.frames.length;
			var current = 0;
			var startX = null;
			var startFrame = 0;
			var view = make( 'div', 'megv-mg-spin' );
			var image = make( 'img' );
			var range = make( 'input', 'megv-mg-angle' );
			var status = make( 'p', 'megv-mg-note', text.loading );
			var loaded = 0;
			var failed = false;

			view.tabIndex = 0;
			view.setAttribute( 'role', 'img' );
			view.setAttribute( 'aria-label', ( media.title ? media.title + '. ' : '' ) + text.rotate );
			image.alt = '';
			image.draggable = false;
			image.src = media.frames[ 0 ];
			range.type = 'range';
			range.min = 1;
			range.max = total;
			range.value = 1;
			range.setAttribute( 'aria-label', text.angle );
			status.setAttribute( 'role', 'status' );

			function show( index ) {
				current = ( ( index % total ) + total ) % total;
				image.src = media.frames[ current ];
				range.value = current + 1;
			}

			media.frames.forEach( function ( url ) {
				var preload = new Image();

				preload.onload = function () {
					loaded++;
					if ( loaded === total ) {
						status.remove();
					}
				};
				preload.onerror = function () {
					if ( ! failed ) {
						failed = true;
						status.textContent = text.spinfail;
					}
				};
				preload.src = url;
			} );

			view.addEventListener( 'pointerdown', function ( event ) {
				startX = event.clientX;
				startFrame = current;
				view.setPointerCapture( event.pointerId );
			} );
			view.addEventListener( 'pointermove', function ( event ) {
				if ( startX === null ) {
					return;
				}
				// One full turn over the width of the picture.
				show( startFrame + Math.round( ( event.clientX - startX ) / Math.max( 4, view.clientWidth / total ) ) );
			} );
			[ 'pointerup', 'pointercancel' ].forEach( function ( name ) {
				view.addEventListener( name, function () {
					startX = null;
				} );
			} );
			view.addEventListener( 'keydown', function ( event ) {
				if ( event.key === 'ArrowLeft' || event.key === 'ArrowRight' ) {
					event.preventDefault();
					show( current + ( event.key === 'ArrowRight' ? 1 : -1 ) );
				}
			} );
			range.addEventListener( 'input', function () {
				show( parseInt( range.value, 10 ) - 1 );
			} );

			view.appendChild( image );
			body.appendChild( view );
			body.appendChild( range );
			body.appendChild( status );
			view.focus( { preventScroll: true } );
		}

		function open( button ) {
			var media;

			try {
				media = JSON.parse( button.getAttribute( 'data-media' ) );
			} catch ( error ) {
				return;
			}

			close( false );
			opener = button;
			button.setAttribute( 'aria-pressed', 'true' );

			stage = make( 'div', 'megv-mg-stage' );
			stage.setAttribute( 'role', 'group' );
			stage.setAttribute( 'aria-label', button.getAttribute( 'aria-label' ) );

			var bar = make( 'div', 'megv-mg-stage__bar' );
			var closer = make( 'button', 'megv-mg-close', text.close );
			var body = make( 'div', 'megv-mg-stage__body' );
			var target = gallery();

			closer.addEventListener( 'click', function () {
				close( true );
			} );
			bar.appendChild( closer );
			stage.appendChild( bar );
			stage.appendChild( body );

			// Arrow keys must not also move the gallery slider behind the player.
			[ 'keydown', 'keyup' ].forEach( function ( name ) {
				stage.addEventListener( name, function ( event ) {
					event.stopPropagation();
				} );
			} );
			stage.addEventListener( 'click', function ( event ) {
				event.stopPropagation();
			} );

			if ( target ) {
				target.appendChild( stage );
				if ( window.getComputedStyle( target ).position === 'static' ) {
					target.style.position = 'relative';
				}
				fit();
			} else {
				stage.classList.add( 'megv-mg-stage--static' );
				root.insertBefore( stage, root.firstChild );
			}

			if ( media.type === 'video' ) {
				playVideo( body, media );
			} else if ( media.type === 'external' ) {
				playExternal( body, media );
			} else {
				spin( body, media );
			}

			var view = stage.getBoundingClientRect();

			if ( view.top < 0 || view.bottom > window.innerHeight ) {
				stage.scrollIntoView( { block: 'nearest' } );
			}
		}

		// The chosen variation shows its own entries; without any, the product entries stay.
		function filter( id ) {
			var own = items.some( function ( item ) {
				return id && parseInt( item.getAttribute( 'data-variation' ), 10 ) === id;
			} );
			var visible = 0;

			items.forEach( function ( item ) {
				var show = parseInt( item.getAttribute( 'data-variation' ), 10 ) === ( own ? id : 0 );

				item.hidden = ! show;
				visible += show ? 1 : 0;
			} );

			root.hidden = visible === 0;
		}

		// Both the classic form and the add to cart blocks keep the chosen variation in this field.
		function readVariation() {
			var field = scope.querySelector( 'form input[name="variation_id"]' );
			var id = field ? parseInt( field.value, 10 ) || 0 : 0;

			if ( id !== variation ) {
				variation = id;
				close( false );
				filter( id );
			}

			place();
			fit();
		}

		function later() {
			window.clearTimeout( timer );
			timer = window.setTimeout( readVariation, 80 );
			window.setTimeout( readVariation, 450 );
		}

		root.addEventListener( 'click', function ( event ) {
			var button = event.target.closest( '.megv-mg__tile' );

			event.stopPropagation();

			if ( ! button ) {
				return;
			}

			if ( button === opener ) {
				close( true );
			} else {
				open( button );
			}
		} );

		// Choosing a picture of the gallery closes the player.
		document.addEventListener( 'click', function ( event ) {
			var target = gallery();

			if ( stage && target && target.contains( event.target ) && ! root.contains( event.target ) && ! stage.contains( event.target ) ) {
				close( false );
			}
		}, true );

		// Escape closes the player first. Heard on the window, before popups that hold the product page.
		window.addEventListener( 'keydown', function ( event ) {
			if ( stage && event.key === 'Escape' && stage.contains( event.target ) ) {
				event.preventDefault();
				close( true );
			}
		}, true );

		[ 'change', 'click', 'keyup' ].forEach( function ( name ) {
			document.addEventListener( name, later, true );
		} );
		window.addEventListener( 'resize', fit );
		window.addEventListener( 'load', later );

		if ( window.jQuery ) {
			window.jQuery( scope ).on( 'found_variation reset_data show_variation hide_variation', later );
		}

		// WooCommerce replaces the whole gallery when a variation has its own pictures.
		new MutationObserver( function () {
			var target = gallery();

			if ( stage && ! stage.isConnected ) {
				stage = null;
				opener = null;
			}

			if ( target && ( ! root.isConnected || misplaced( target ) ) ) {
				place();
				fit();
			}
		} ).observe( scope, { childList: true, subtree: true } );

		items.forEach( function ( item ) {
			item.querySelector( 'button' ).setAttribute( 'aria-pressed', 'false' );
		} );
		place();
		filter( 0 );
		later();
	}

	function start() {
		Array.prototype.forEach.call( document.querySelectorAll( '.megv-mg' ), init );
	}

	if ( document.readyState === 'loading' ) {
		document.addEventListener( 'DOMContentLoaded', start );
	} else {
		start();
	}
}() );
