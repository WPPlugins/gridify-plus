<?php
/**
 * Runs when the plugin is deleted from the Plugins screen.
 *
 * Galleries, gallery tags and the per-image link fields are the site owner's
 * content, so they are kept unless "Delete all data" was switched on in the
 * Gridify Plus screen.
 *
 * @package GridifyPlus
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

if ( ! get_option( 'gridifyplus_delete_data' ) ) {
	return;
}

$gridifyplus_galleries = get_posts(
	array(
		'post_type'      => array( 'gridifyplus_gallery', 'gridifyplus_album' ),
		'post_status'    => 'any',
		'posts_per_page' => -1,
		'fields'         => 'ids',
	)
);
foreach ( $gridifyplus_galleries as $gridifyplus_gallery_id ) {
	wp_delete_post( $gridifyplus_gallery_id, true );
}

delete_post_meta_by_key( '_gridifyplus_link' );
delete_post_meta_by_key( '_gridifyplus_video' );
delete_post_meta_by_key( '_gridifyplus_password' );

// The taxonomy is not registered during uninstall, so register it to reach its terms.
register_taxonomy( 'gridifyplus_tag', 'attachment' );
$gridifyplus_terms = get_terms(
	array(
		'taxonomy'   => 'gridifyplus_tag',
		'hide_empty' => false,
		'fields'     => 'ids',
	)
);
if ( ! is_wp_error( $gridifyplus_terms ) ) {
	foreach ( $gridifyplus_terms as $gridifyplus_term_id ) {
		wp_delete_term( $gridifyplus_term_id, 'gridifyplus_tag' );
	}
}

// Watermarked copies.
$gridifyplus_uploads = wp_upload_dir();
$gridifyplus_wm_dir  = trailingslashit( $gridifyplus_uploads['basedir'] ) . 'gridify-plus/watermarked/';
$gridifyplus_files   = glob( $gridifyplus_wm_dir . '*' );
foreach ( is_array( $gridifyplus_files ) ? $gridifyplus_files : array() as $gridifyplus_file ) {
	wp_delete_file( $gridifyplus_file );
}
// Only removed when empty, so nothing else kept there is lost.
@rmdir( $gridifyplus_wm_dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir
@rmdir( dirname( $gridifyplus_wm_dir ) ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir

delete_option( 'gridifyplus_delete_data' );
