<?php
/**
 * Container widget template.
 *
 * @package ModularBuilder\Widgets
 *
 * @var array<string, mixed> $node
 * @var string               $children_html
 * @var bool                 $is_preview
 */

declare( strict_types=1 );

// Validate tag against allowed container tags.
$allowed_tags = array( 'div', 'section', 'article', 'main', 'aside', 'header', 'footer' );
$props        = isset( $node['props'] ) && is_array( $node['props'] ) ? $node['props'] : array();
$tag          = isset( $props['tag'] ) && is_string( $props['tag'] ) && in_array( strtolower( $props['tag'] ), $allowed_tags, true )
	? strtolower( $props['tag'] )
	: 'div';

$node_id = isset( $node['id'] ) && is_string( $node['id'] ) ? $node['id'] : '';

// Build class list.
$classes   = array( 'mdb-widget', 'mdb-widget-container', 'mdb-n-' . $node_id );
$user_cl   = isset( $node['classes'] ) && is_array( $node['classes'] ) ? $node['classes'] : array();
foreach ( $user_cl as $c ) {
	if ( is_string( $c ) && '' !== $c ) {
		$classes[] = sanitize_html_class( $c );
	}
}

$class_attr = esc_attr( implode( ' ', array_unique( $classes ) ) );
$id_attr    = $is_preview ? ' data-mdb-id="' . esc_attr( $node_id ) . '"' : '';

// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Tag is whitelisted; $children_html is escaped by child widgets.
printf( '<%1$s class="%2$s"%3$s>%4$s</%1$s>', $tag, $class_attr, $id_attr, $children_html );

