/* global jQuery */
/**
 * Remembers when the Contributor Photo Gallery setup notice is dismissed on
 * admin screens other than the plugin's own settings page.
 *
 * @param {Object} $ jQuery.
 */
( function ( $ ) {
	$( document ).on( 'click', '.cpg-setup-core .notice-dismiss', function () {
		const $notice = $( this ).closest( '.cpg-setup-core' );
		$.post( window.cpglryNotice.ajaxurl, {
			action: 'cpglry_dismiss_setup_notice',
			nonce: $notice.data( 'cpg-nonce' ),
		} );
	} );
} )( jQuery );
