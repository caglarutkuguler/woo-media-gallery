/* global jQuery, wp, megvMgAdmin */
( function ( $ ) {
	'use strict';

	var box = $( '#megv-mg' );
	var rows = box.find( '.megv-mg-rows' );
	var next = rows.children().length;
	var youtube = /^https?:\/\/(www\.|m\.)?(youtube(-nocookie)?\.com\/(watch\?.*v=|embed\/|shorts\/|live\/|v\/)|youtu\.be\/)[A-Za-z0-9_-]{11}/i;
	var vimeo = /^https?:\/\/(www\.|player\.)?vimeo\.com\/([^?#]*\/)?\d{5,}/i;
	var collection = /vimeo\.com\/([^?#]*\/)?(showcase|album|event|channels|groups)\/\d+(\/[a-f0-9]+)?\/?([?#]|$)/i;

	box.on( 'click', '.megv-mg-add', function () {
		if ( rows.children().length >= megvMgAdmin.max ) {
			return;
		}

		var html = box.find( '.megv-mg-template[data-type="' + $( this ).data( 'type' ) + '"]' ).html();
		var row = $( $.trim( html.replace( /__i__/g, next++ ) ) );

		rows.append( row );
		row.find( 'input:visible, button' ).first().trigger( 'focus' );
	} );

	box.on( 'click', '.megv-mg-remove', function () {
		$( this ).closest( '.megv-mg-row' ).remove();
		box.find( '.megv-mg-add' ).first().trigger( 'focus' );
	} );

	// The order of the rows is the order of the buttons in the shop.
	box.on( 'click', '.megv-mg-up, .megv-mg-down', function () {
		var row = $( this ).closest( '.megv-mg-row' );

		if ( $( this ).hasClass( 'megv-mg-up' ) ) {
			row.prev().before( row );
		} else {
			row.next().after( row );
		}

		$( this ).trigger( 'focus' );
	} );

	box.on( 'input change', '.megv-mg-url', function () {
		var value = $.trim( this.value );
		var bad = value !== '' && ! youtube.test( value ) && ( ! vimeo.test( value ) || collection.test( value ) );

		$( this ).closest( 'p' ).find( '.megv-mg-error' ).text( bad ? megvMgAdmin.badUrl : '' );
		this.setAttribute( 'aria-invalid', bad ? 'true' : 'false' );
	} );

	box.on( 'click', '.megv-mg-clear', function () {
		var line = $( this ).closest( 'p' );

		line.find( 'input[type="hidden"]' ).val( '' );
		line.find( '.megv-mg-name' ).text( megvMgAdmin.none );
		this.hidden = true;
		line.find( '.megv-mg-pick' ).trigger( 'focus' );
	} );

	box.on( 'click', '.megv-mg-pick', function () {
		var kind = $( this ).data( 'kind' );
		var line = $( this ).closest( 'p' );
		var input = line.find( 'input[type="hidden"]' );
		var types = { video: 'video', poster: 'image', frames: 'image', captions: 'text/vtt' };
		var frame = wp.media( {
			title: megvMgAdmin[ kind ],
			button: { text: megvMgAdmin.use },
			library: { type: types[ kind ] },
			multiple: kind === 'frames' ? 'add' : false
		} );

		frame.on( 'open', function () {
			String( input.val() || '' ).split( ',' ).forEach( function ( id ) {
				if ( id ) {
					var attachment = wp.media.attachment( id );
					attachment.fetch();
					frame.state().get( 'selection' ).add( attachment );
				}
			} );
		} );

		frame.on( 'select', function () {
			var chosen = frame.state().get( 'selection' ).toJSON();

			if ( kind === 'frames' ) {
				input.val( chosen.map( function ( file ) {
					return file.id;
				} ).join( ',' ) );
				line.find( '.megv-mg-name' ).text( wp.i18n.sprintf(
					/* translators: %d: number of chosen images. */
					wp.i18n._n( '%d image chosen', '%d images chosen', chosen.length, 'meg-media-gallery' ),
					chosen.length
				) );
				return;
			}

			var file = chosen[ 0 ];

			if ( kind === 'video' && [ 'video/mp4', 'video/webm' ].indexOf( file.mime ) === -1 ) {
				line.find( '.megv-mg-name' ).text( megvMgAdmin.badVideo );
				input.val( '' );
				return;
			}

			if ( kind === 'captions' && file.mime !== 'text/vtt' ) {
				line.find( '.megv-mg-name' ).text( megvMgAdmin.badVtt );
				input.val( '' );
				return;
			}

			input.val( file.id );
			line.find( '.megv-mg-name' ).text( file.filename );
			line.find( '.megv-mg-clear' ).prop( 'hidden', false );
		} );

		frame.open();
	} );
}( jQuery ) );
