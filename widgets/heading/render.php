<?php
/**
 * Heading widget template.
 *
 * @package ModularBuilder\Widgets
 *
 * @var array<string, mixed> $node
 * @var string               $children_html
 * @var bool                 $is_preview
 */

declare( strict_types=1 );

$allowed_tags = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' );
$props        = isset( $node['props'] ) && is_array( $node['props'] ) ? $node['props'] : array();

$tag = isset( $props['tag'] ) && is_string( $props['tag'] ) && in_array( strtolower( $props['tag'] ), $allowed_tags, true )
	? strtolower( $props['tag'] )
	: 'h2';

$text = isset( $props['text'] ) && is_string( $props['text'] ) ? $props['text'] : '';
$link = isset( $props['link'] ) && is_string( $props['link'] ) ? trim( $props['link'] ) : '';

$node_id = isset( $node['id'] ) && is_string( $node['id'] ) ? $node['id'] : '';

// Build class list.
$classes   = array( 'mdb-widget', 'mdb-widget-heading', 'mdb-n-' . $node_id );
$user_cl   = isset( $node['classes'] ) && is_array( $node['classes'] ) ? $node['classes'] : array();
foreach ( $user_cl as $c ) {
	if ( is_string( $c ) && '' !== $c ) {
		$classes[] = sanitize_html_class( $c );
	}
}

$class_attr = esc_attr( implode( ' ', array_unique( $classes ) ) );
$id_attr    = $is_preview ? ' data-mdb-id="' . esc_attr( $node_id ) . '"' : '';

// Content escaping: sanitize and escape text.
$content_html = esc_html( $text );
if ( '' !== $link ) {
	$content_html = sprintf(
		'<a href="%s" class="mdb-heading-link">%s</a>',
		esc_url( $link ),
		$content_html
	);
}

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag is whitelisted; content is safely escaped above.
printf( '<%1$s class="%2$s"%3$s>%4$s</%1$s>', $tag, $class_attr, $id_attr, $content_html );

