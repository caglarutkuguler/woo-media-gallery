<?php
/**
 * Removes stored data, only when the shop asked for it. Files in the media library are never removed.
 *
 * @package Megventure\Woo\MediaGallery
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( 'yes' !== get_option( 'megv_mg_delete_data' ) ) {
	return;
}

delete_post_meta_by_key( '_megv_mg_media' );

foreach ( array( 'hover', 'ask_external', 'delete_data' ) as $megv_mg_key ) {
	delete_option( 'megv_mg_' . $megv_mg_key );
}
