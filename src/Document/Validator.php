<?php
/**
 * Document validator.
 *
 * @package ModularBuilder\Document
 */

declare( strict_types=1 );

namespace ModularBuilder\Document;

use InvalidArgumentException;
use ModularBuilder\Widgets\WidgetRegistry;

/**
 * Class Validator.
 */
class Validator {

	/**
	 * Widget registry.
	 *
	 * @var WidgetRegistry
	 */
	private WidgetRegistry $widget_registry;

	/**
	 * Validator constructor.
	 *
	 * @param WidgetRegistry|null $widget_registry Widget registry instance.
	 */
	public function __construct( ?WidgetRegistry $widget_registry = null ) {
		if ( null === $widget_registry ) {
			$widget_registry = new WidgetRegistry();
			$widget_registry->init();
		}
		$this->widget_registry = $widget_registry;
	}

	/**
	 * Validate raw input (JSON string or associative array) into a valid Document.
	 *
	 * @param string|array<string, mixed> $input Raw JSON string or document array.
	 * @return Document
	 * @throws InvalidArgumentException When validation fails.
	 */
	public function validate( $input ): Document {
		if ( is_string( $input ) ) {
			$decoded = json_decode( $input, true );
			if ( ! is_array( $decoded ) ) {
				throw new InvalidArgumentException( 'Document must be valid JSON object.' );
			}
			$data = $decoded;
		} elseif ( is_array( $input ) ) {
			$data = $input;
		} else {
			throw new InvalidArgumentException( 'Document input must be JSON string or array.' );
		}

		// 1. Schema version check.
		if ( ! isset( $data['schemaVersion'] ) || Document::CURRENT_SCHEMA_VERSION !== (int) $data['schemaVersion'] ) {
			throw new InvalidArgumentException(
				sprintf(
					'Unsupported schemaVersion: %s. Expected: %d.',
					isset( $data['schemaVersion'] ) ? (string) $data['schemaVersion'] : 'missing',
					Document::CURRENT_SCHEMA_VERSION
				)
			);
		}

		// 2. Root check.
		$root_id = $data['root'] ?? $data['rootId'] ?? null;
		if ( empty( $root_id ) || ! is_string( $root_id ) ) {
			throw new InvalidArgumentException( 'Document missing valid root node ID.' );
		}

		// 3. Nodes array check.
		if ( empty( $data['nodes'] ) || ! is_array( $data['nodes'] ) ) {
			throw new InvalidArgumentException( 'Document nodes must be a non-empty map.' );
		}

		$root_id   = (string) $data['root'];
		$raw_nodes = $data['nodes'];

		if ( ! isset( $raw_nodes[ $root_id ] ) || ! is_array( $raw_nodes[ $root_id ] ) ) {
			throw new InvalidArgumentException( sprintf( 'Root node "%s" not found in nodes map.', $root_id ) );
		}

		// 4. Validate each node structure.
		$validated_nodes = array();
		foreach ( $raw_nodes as $node_id => $raw_node ) {
			if ( ! is_string( $node_id ) || '' === $node_id ) {
				throw new InvalidArgumentException( 'Node keys must be non-empty strings.' );
			}
			if ( ! is_array( $raw_node ) ) {
				throw new InvalidArgumentException( sprintf( 'Node "%s" must be an object.', $node_id ) );
			}

			$validated_nodes[ $node_id ] = $this->validate_and_sanitize_node( (string) $node_id, $raw_node, $root_id );
		}

		// 5. Verify parent-child links and cycle detection starting at root.
		$this->assert_tree_integrity( $root_id, $validated_nodes );

		return new Document( (int) $data['schemaVersion'], $root_id, $validated_nodes );
	}

	/**
	 * Validate and sanitize individual node.
	 *
	 * @param string               $node_id  Node ID.
	 * @param array<string, mixed> $raw_node Raw node data.
	 * @param string               $root_id  Root node ID.
	 * @return Node
	 * @throws InvalidArgumentException When node structure is invalid.
	 */
	private function validate_and_sanitize_node( string $node_id, array $raw_node, string $root_id ): Node {
		$type = isset( $raw_node['type'] ) && is_string( $raw_node['type'] ) ? trim( $raw_node['type'] ) : '';
		if ( '' === $type ) {
			throw new InvalidArgumentException( sprintf( 'Node "%s" is missing widget type.', $node_id ) );
		}

		// Verify widget exists.
		$widget = $this->widget_registry->get_widget( $type );
		if ( null === $widget ) {
			throw new InvalidArgumentException( sprintf( 'Unknown widget type "%s" in node "%s".', $type, $node_id ) );
		}

		// Parent validation.
		$parent = null;
		if ( isset( $raw_node['parent'] ) && is_string( $raw_node['parent'] ) ) {
			$parent = $raw_node['parent'];
		} elseif ( isset( $raw_node['parentId'] ) && is_string( $raw_node['parentId'] ) ) {
			$parent = $raw_node['parentId'];
		}
		if ( $node_id === $root_id && null !== $parent ) {
			throw new InvalidArgumentException( sprintf( 'Root node "%s" must have parent set to null.', $node_id ) );
		}
		if ( $node_id !== $root_id && ( null === $parent || '' === $parent ) ) {
			throw new InvalidArgumentException( sprintf( 'Non-root node "%s" must have a parent ID.', $node_id ) );
		}

		// Children validation.
		$children     = array();
		$raw_children = isset( $raw_node['children'] ) && is_array( $raw_node['children'] ) ? $raw_node['children'] : array();
		foreach ( $raw_children as $child_id ) {
			if ( is_string( $child_id ) && '' !== $child_id ) {
				$children[] = $child_id;
			}
		}

		if ( ! $widget->supports_children() && ! empty( $children ) ) {
			throw new InvalidArgumentException( sprintf( 'Widget type "%s" in node "%s" does not support children.', $type, $node_id ) );
		}

		// Props sanitization based on widget.
		$raw_props = isset( $raw_node['props'] ) && is_array( $raw_node['props'] ) ? $raw_node['props'] : array();
		$props     = $this->sanitize_props( $type, $raw_props );

		// Styles array.
		$raw_style = isset( $raw_node['style'] ) && is_array( $raw_node['style'] ) ? $raw_node['style'] : array();
		$style     = array();
		foreach ( $raw_style as $breakpoint => $declarations ) {
			if ( is_string( $breakpoint ) && is_array( $declarations ) ) {
				$style[ $breakpoint ] = $declarations;
			}
		}

		// Classes.
		$classes     = array();
		$raw_classes = isset( $raw_node['classes'] ) && is_array( $raw_node['classes'] ) ? $raw_node['classes'] : array();
		foreach ( $raw_classes as $class_name ) {
			if ( is_string( $class_name ) && '' !== $class_name ) {
				$sanitized = sanitize_html_class( $class_name );
				if ( '' !== $sanitized ) {
					$classes[] = $sanitized;
				}
			}
		}

		return new Node( $node_id, $type, $parent, $children, $props, $style, $classes );
	}

	/**
	 * Sanitize widget props according to widget type.
	 *
	 * @param string               $type  Widget type slug.
	 * @param array<string, mixed> $props Raw props.
	 * @return array<string, mixed>
	 */
	private function sanitize_props( string $type, array $props ): array {
		$sanitized = array();

		if ( 'heading' === $type ) {
			// Heading tag whitelisting.
			$allowed_tags      = array( 'h1', 'h2', 'h3', 'h4', 'h5', 'h6', 'div', 'span', 'p' );
			$tag               = isset( $props['tag'] ) && is_string( $props['tag'] ) ? strtolower( trim( $props['tag'] ) ) : 'h2';
			$sanitized['tag']  = in_array( $tag, $allowed_tags, true ) ? $tag : 'h2';
			$sanitized['text'] = isset( $props['text'] ) && is_string( $props['text'] ) ? $props['text'] : '';
			if ( isset( $props['link'] ) && is_string( $props['link'] ) ) {
				$sanitized['link'] = esc_url_raw( trim( $props['link'] ) );
			}
			return $sanitized;
		}

		if ( 'container' === $type ) {
			$allowed_tags     = array( 'div', 'section', 'article', 'main', 'aside', 'header', 'footer' );
			$tag              = isset( $props['tag'] ) && is_string( $props['tag'] ) ? strtolower( trim( $props['tag'] ) ) : 'div';
			$sanitized['tag'] = in_array( $tag, $allowed_tags, true ) ? $tag : 'div';
			return $sanitized;
		}

		return $props;
	}

	/**
	 * Verify parent-child bidirectional consistency and cycle detection.
	 *
	 * @param string              $root_id Root node ID.
	 * @param array<string, Node> $nodes   Map of Node instances.
	 * @throws InvalidArgumentException On cycle or inconsistent hierarchy.
	 */
	private function assert_tree_integrity( string $root_id, array $nodes ): void {
		$visited    = array();
		$path_stack = array();

		$this->walk_and_detect_cycles( $root_id, $nodes, $visited, $path_stack );
	}

	/**
	 * Recursive DFS cycle detection.
	 *
	 * @param string              $current_id Node being visited.
	 * @param array<string, Node> $nodes      All nodes.
	 * @param array<string, bool> $visited    All visited node IDs.
	 * @param array<string, bool> $path_stack Current path on DFS call stack.
	 * @throws InvalidArgumentException On missing child or cycle.
	 */
	private function walk_and_detect_cycles(
		string $current_id,
		array $nodes,
		array &$visited,
		array &$path_stack
	): void {
		if ( isset( $path_stack[ $current_id ] ) ) {
			throw new InvalidArgumentException( sprintf( 'Cycle detected in document tree at node "%s".', $current_id ) );
		}

		$node = $nodes[ $current_id ] ?? null;
		if ( null === $node ) {
			throw new InvalidArgumentException( sprintf( 'Referenced child node "%s" does not exist.', $current_id ) );
		}

		$visited[ $current_id ]    = true;
		$path_stack[ $current_id ] = true;

		foreach ( $node->get_children() as $child_id ) {
			if ( isset( $path_stack[ $child_id ] ) ) {
				throw new InvalidArgumentException( sprintf( 'Cycle detected in document tree at node "%s".', $child_id ) );
			}

			$child_node = $nodes[ $child_id ] ?? null;
			if ( null === $child_node ) {
				throw new InvalidArgumentException(
					sprintf( 'Child node "%s" referenced by "%s" does not exist.', $child_id, $current_id )
				);
			}

			if ( $child_node->get_parent() !== $current_id ) {
				throw new InvalidArgumentException(
					sprintf(
						'Hierarchy mismatch: node "%s" lists child "%s", but child\'s parent is "%s".',
						$current_id,
						$child_id,
						(string) $child_node->get_parent()
					)
				);
			}

			$this->walk_and_detect_cycles( $child_id, $nodes, $visited, $path_stack );
		}

		unset( $path_stack[ $current_id ] );
	}
}
