<?php
/**
 * AIClvrColabs Markdown for Agents.
 * Must-use plugin — loads automatically, can't be deactivated from wp-admin.
 *
 * Requests sending Accept: text/markdown get a Markdown rendering of the
 * page's content instead of HTML. Browsers never send that Accept value,
 * so normal traffic is unaffected.
 */

function aiclvr_markdown_render_node( $node ) {
	if ( $node->nodeType === XML_TEXT_NODE ) {
		return preg_replace( '/\s+/', ' ', $node->textContent );
	}
	if ( $node->nodeType !== XML_ELEMENT_NODE ) {
		return '';
	}

	$tag   = strtolower( $node->tagName );
	$inner = aiclvr_markdown_render_children( $node );

	switch ( $tag ) {
		case 'h1': return "\n# " . trim( $inner ) . "\n\n";
		case 'h2': return "\n## " . trim( $inner ) . "\n\n";
		case 'h3': return "\n### " . trim( $inner ) . "\n\n";
		case 'h4': return "\n#### " . trim( $inner ) . "\n\n";
		case 'h5': return "\n##### " . trim( $inner ) . "\n\n";
		case 'h6': return "\n###### " . trim( $inner ) . "\n\n";
		case 'p': return "\n" . trim( $inner ) . "\n\n";
		case 'br': return "  \n";
		case 'hr': return "\n---\n\n";
		case 'strong':
		case 'b': return '**' . trim( $inner ) . '**';
		case 'em':
		case 'i': return '_' . trim( $inner ) . '_';
		case 'a':
			$href = $node->getAttribute( 'href' );
			return $href ? '[' . trim( $inner ) . '](' . $href . ')' : trim( $inner );
		case 'img':
			$alt = $node->getAttribute( 'alt' );
			$src = $node->getAttribute( 'src' );
			return $src ? '![' . $alt . '](' . $src . ')' : '';
		case 'blockquote':
			$lines = explode( "\n", trim( $inner ) );
			return "\n" . implode( "\n", array_map( fn( $l ) => '> ' . $l, $lines ) ) . "\n\n";
		case 'code': return '`' . trim( $inner ) . '`';
		case 'pre': return "\n```\n" . trim( $node->textContent ) . "\n```\n\n";
		case 'ul': return "\n" . aiclvr_markdown_render_list( $node, false ) . "\n";
		case 'ol': return "\n" . aiclvr_markdown_render_list( $node, true ) . "\n";
		default: return $inner;
	}
}

function aiclvr_markdown_render_children( $node ) {
	$out = '';
	foreach ( $node->childNodes as $child ) {
		$out .= aiclvr_markdown_render_node( $child );
	}
	return $out;
}

function aiclvr_markdown_render_list( $node, $ordered, $depth = 0 ) {
	$out = '';
	$i   = 1;
	foreach ( $node->childNodes as $child ) {
		if ( $child->nodeType !== XML_ELEMENT_NODE || strtolower( $child->tagName ) !== 'li' ) {
			continue;
		}
		$prefix = str_repeat( '  ', $depth ) . ( $ordered ? "{$i}. " : '- ' );
		$text   = '';
		$nested = '';
		foreach ( $child->childNodes as $sub ) {
			if ( $sub->nodeType === XML_ELEMENT_NODE && in_array( strtolower( $sub->tagName ), [ 'ul', 'ol' ], true ) ) {
				$nested .= aiclvr_markdown_render_list( $sub, strtolower( $sub->tagName ) === 'ol', $depth + 1 );
			} else {
				$text .= aiclvr_markdown_render_node( $sub );
			}
		}
		$out .= $prefix . trim( $text ) . "\n" . $nested;
		$i++;
	}
	return $out;
}

function aiclvr_html_to_markdown( $html ) {
	if ( trim( $html ) === '' ) {
		return '';
	}

	$doc = new DOMDocument();
	libxml_use_internal_errors( true );
	$doc->loadHTML( '<?xml encoding="utf-8" ?><div>' . $html . '</div>' );
	libxml_clear_errors();

	$wrapper = $doc->getElementsByTagName( 'div' )->item( 0 );
	$markdown = aiclvr_markdown_render_children( $wrapper );

	return trim( preg_replace( "/\n{3,}/", "\n\n", $markdown ) );
}

add_action( 'template_redirect', function () {
	$accept = $_SERVER['HTTP_ACCEPT'] ?? '';
	if ( strpos( $accept, 'text/markdown' ) === false || ! is_singular() ) {
		return;
	}

	$body     = aiclvr_html_to_markdown( apply_filters( 'the_content', get_the_content() ) );
	$markdown = '# ' . get_the_title() . "\n\n" . $body . "\n";
	$tokens   = (int) ceil( strlen( $markdown ) / 4 );

	header( 'Content-Type: text/markdown; charset=utf-8' );
	header( 'X-Markdown-Tokens: ' . $tokens );
	header( 'Vary: Accept' );

	echo $markdown;
	exit;
} );
