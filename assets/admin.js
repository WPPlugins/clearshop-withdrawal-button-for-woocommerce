jQuery( function ( $ ) {
	$( document ).on( 'click', '.cseuc-choose', function () {
		var box = $( this ).closest( '.cseuc-pick' );
		var frame = wp.media( { title: window.cseucAdmin.title, library: { type: 'image' }, multiple: false } );
		frame.on( 'select', function () {
			var file = frame.state().get( 'selection' ).first().toJSON();
			var small = file.sizes && file.sizes.thumbnail ? file.sizes.thumbnail.url : file.url;
			box.find( 'input' ).val( file.id );
			box.find( '.cseuc-preview' ).empty().append( $( '<img>', { src: small, alt: '', width: 150 } ) );
		} );
		frame.open();
	} );
	$( document ).on( 'click', '.cseuc-clear', function () {
		var box = $( this ).closest( '.cseuc-pick' );
		box.find( 'input' ).val( 0 );
		box.find( '.cseuc-preview' ).empty();
	} );
} );
