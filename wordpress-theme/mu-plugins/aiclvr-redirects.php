<?php
/**
 * AIClvrColabs URL redirects for renamed/removed pages.
 * Must-use plugin — loads automatically, can't be deactivated from wp-admin.
 */

add_action( 'template_redirect', function () {
	$redirects = [
		'/projects/' => '/thingsivebuilt/',
	];

	$path = untrailingslashit( parse_url( $_SERVER['REQUEST_URI'], PHP_URL_PATH ) ) . '/';

	if ( isset( $redirects[ $path ] ) ) {
		wp_safe_redirect( home_url( $redirects[ $path ] ), 301 );
		exit;
	}
} );
