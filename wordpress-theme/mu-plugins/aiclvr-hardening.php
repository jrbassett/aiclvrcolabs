<?php
/**
 * AIClvrColabs baseline hardening.
 * Must-use plugin — loads automatically, can't be deactivated from wp-admin.
 */

// Stop leaking the exact WP version in <head>, feeds, and asset query strings.
remove_action( 'wp_head', 'wp_generator' );
add_filter( 'the_generator', '__return_empty_string' );
add_filter( 'style_loader_src', 'aiclvr_remove_version_query', 9999 );
add_filter( 'script_loader_src', 'aiclvr_remove_version_query', 9999 );
function aiclvr_remove_version_query( $src ) {
	if ( strpos( $src, 'ver=' ) ) {
		$src = remove_query_arg( 'ver', $src );
	}
	return $src;
}

// Disable XML-RPC — not used by this site, and it's a standard brute-force/pingback vector.
// xmlrpc_enabled only gates authenticated calls (login, publishing, etc.) — system.listMethods
// and pingback.ping bypass it entirely, so hard-block the endpoint outright too.
add_filter( 'xmlrpc_enabled', '__return_false' );
add_action( 'init', function () {
	if ( false !== stripos( $_SERVER['REQUEST_URI'] ?? '', 'xmlrpc.php' ) ) {
		status_header( 403 );
		exit( 'XML-RPC is disabled on this site.' );
	}
} );

// Block username disclosure via ?author=N (redirects to home instead of the author archive).
add_action( 'template_redirect', function () {
	if ( is_author() && ! is_user_logged_in() ) {
		wp_safe_redirect( home_url( '/' ), 301 );
		exit;
	}
} );

// Remove the REST API user-listing endpoint for unauthenticated requests.
add_filter( 'rest_endpoints', function ( $endpoints ) {
	if ( ! is_user_logged_in() ) {
		unset( $endpoints['/wp/v2/users'] );
		unset( $endpoints['/wp/v2/users/(?P<id>[\d]+)'] );
	}
	return $endpoints;
} );
