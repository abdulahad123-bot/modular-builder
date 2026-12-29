<?php
/**
 * Authoritative PHP renderer for Modular Builder.
 *
 * @package ModularBuilder\Rendering
 */

declare( strict_types=1 );

namespace ModularBuilder\Rendering;

use ModularBuilder\Document\Document;
use ModularBuilder\Document\Node;
use ModularBuilder\Widgets\WidgetRegistry;

/**
 * Class Renderer.
 */
class Renderer {

	/**
	 * Widget registry.
	 *
	 * @var WidgetRegistry
	 */
	private WidgetRegistry $widget_registry;

	/**
	 * Whether rendering in editor preview mode.
	 *
	 * @var bool
	 */
	private bool $is_preview;

	/**
	 * Renderer constructor.
	 *
	 * @param WidgetRegistry|null $widget_registry Widget registry.
	 * @param bool                $is_preview      Whether preview mode is active.
	 */
	public function __construct( ?WidgetRegistry $widget_registry = null, bool $is_preview = false ) {
		if ( null === $widget_registry ) {
			$widget_registry = new WidgetRegistry();
			$widget_registry->init();
		}
		$this->widget_registry = $widget_registry;
		$this->is_preview      = $is_preview;
	}

	/**
	 * Render a complete Document to HTML.
	 *
	 * @param Document $document Validated document.
	 * @return string
	 */
	public function render( Document $document ): string {
		$root_node = $document->get_root_node();
		if ( null === $root_node ) {
			return '';
		}

		return $this->render_node( $root_node, $document );
	}

	/**
	 * Recursively render a node and its children.
	 *
	 * @param Node     $node     Node to render.
	 * @param Document $document Full document.
	 * @return string
	 */
	public function render_node( Node $node, Document $document ): string {
		$children_html = '';

		if ( ! empty( $node->get_children() ) ) {
			$children_parts = array();
			foreach ( $node->get_children() as $child_id ) {
				$child_node = $document->get_node( $child_id );
				if ( null !== $child_node ) {
					$children_parts[] = $this->render_node( $child_node, $document );
				}
			}
			$children_html = implode( '', $children_parts );
		}

		$widget = $this->widget_registry->get_widget( $node->get_type() );
		if ( null === $widget ) {
			return $children_html;
		}

		$output = $widget->render( $node, $children_html, $this, $this->is_preview );

		if ( function_exists( 'apply_filters' ) ) {
			/**
			 * Filter rendered node HTML.
			 *
			 * @param string $output     Rendered markup.
			 * @param Node   $node       Node instance.
			 * @param bool   $is_preview Whether preview mode is active.
			 */
			$output = (string) apply_filters( 'modular_builder/render/node', $output, $node, $this->is_preview );
		}

		return $output;
	}

	/**
	 * Check if rendering in preview mode.
	 *
	 * @return bool
	 */
	public function is_preview(): bool {
		return $this->is_preview;
	}
}
