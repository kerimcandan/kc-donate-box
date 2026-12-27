<?php
defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

function kcdobo_uninstall_site() {
	foreach ( array( 'kcdobo_options', 'kc_donate_box_opts', 'kc_support_box_opts' ) as $kcdobo_key ) {
		delete_option( $kcdobo_key );
	}
	delete_post_meta_by_key( '_kcdobo_visibility' );
}

if ( ! is_multisite() ) {
	kcdobo_uninstall_site();
	return;
}

$kcdobo_offset = 0;
do {
	$kcdobo_sites = get_sites( array( 'fields' => 'ids', 'number' => 100, 'offset' => $kcdobo_offset ) );
	foreach ( $kcdobo_sites as $kcdobo_site ) {
		switch_to_blog( $kcdobo_site );
		kcdobo_uninstall_site();
		restore_current_blog();
	}
	$kcdobo_offset += 100;
} while ( count( $kcdobo_sites ) === 100 );
