<?php
/**
 * Widget interface for Modular Builder.
 *
 * @package ModularBuilder\Widgets
 */

declare( strict_types=1 );

namespace ModularBuilder\Widgets;

use ModularBuilder\Document\Node;
use ModularBuilder\Rendering\Renderer;

/**
 * Interface WidgetInterface.
 */
interface WidgetInterface {

	/**
	 * Get widget unique slug.
	 *
	 * @return string
	 */
	public function get_name(): string;

	/**
	 * Get widget display title.
	 *
	 * @return string
	 */
	public function get_title(): string;

	/**
	 * Get widget category.
	 *
	 * @return string
	 */
	public function get_category(): string;

	/**
	 * Get widget manifest array.
	 *
	 * @return array<string, mixed>
	 */
	public function get_manifest(): array;

	/**
	 * Check if widget supports children nodes.
	 *
	 * @return bool
	 */
	public function supports_children(): bool;

	/**
	 * Render widget HTML output.
	 *
	 * @param Node     $node          Node data.
	 * @param string   $children_html Rendered HTML of children nodes.
	 * @param Renderer $renderer      Renderer instance.
	 * @param bool     $is_preview    Whether rendering in editor preview mode.
	 * @return string
	 */
	public function render( Node $node, string $children_html, Renderer $renderer, bool $is_preview ): string;
}
