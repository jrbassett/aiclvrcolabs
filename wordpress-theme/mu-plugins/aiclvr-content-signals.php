<?php
/**
 * AIClvrColabs Content Signals declaration.
 * Must-use plugin — loads automatically, can't be deactivated from wp-admin.
 *
 * Declares AI content-usage preferences per https://contentsignals.org/ —
 * search indexing and real-time AI citation are welcome, training on this
 * content is not authorized.
 */

add_filter( 'robots_txt', function ( $output ) {
	$signal = "Content-Signal: ai-train=no, search=yes, ai-input=yes\n";

	$with_signal = preg_replace( '/^(User-agent:\s*\*\s*\n)/m', '$1' . $signal, $output, 1, $count );

	return $count ? $with_signal : $signal . $output;
}, 20 );
