<?php
/**
 * AIClvrColabs SEO/schema enhancements.
 * Must-use plugin — loads automatically, can't be deactivated from wp-admin.
 */

// Add LinkedIn as a sameAs reference on the site-wide Person/Organization
// schema node. Rank Math's free-tier Person schema template has no sameAs
// field in its UI, so this is added via filter instead.
add_filter( 'rank_math/json_ld', function ( $data ) {
	foreach ( $data as $key => $entity ) {
		$types = (array) ( $entity['@type'] ?? [] );
		if ( in_array( 'Person', $types, true ) ) {
			$data[ $key ]['sameAs'] = [
				'https://www.linkedin.com/in/jessellbassett-cto/',
			];
		}
	}
	return $data;
}, 99 );
