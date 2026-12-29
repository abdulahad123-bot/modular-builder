<?php
/**
 * Abstract widget base class for Modular Builder.
 *
 * @package ModularBuilder\Widgets
 */

declare( strict_types=1 );

namespace ModularBuilder\Widgets;

use ModularBuilder\Document\Node;
use ModularBuilder\Rendering\Renderer;

/**
 * Class AbstractWidget.
 */
abstract class AbstractWidget implements WidgetInterface {

	/**
	 * Widget manifest cache.
	 *
	 * @var array<string, mixed>|null
	 */
	protected ?array $manifest = null;

	/**
	 * Get widget directory path.
	 *
	 * @return string
	 */
	abstract public function get_directory(): string;

	/**
	 * Get widget manifest.
	 *
	 * @return array<string, mixed>
	 */
	public function get_manifest(): array {
		if ( null !== $this->manifest ) {
			return $this->manifest;
		}

		$manifest_file = $this->get_directory() . '/widget.json';
		if ( file_exists( $manifest_file ) ) {
			// phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
			$contents = file_get_contents( $manifest_file );
			if ( false !== $contents ) {
				$data = json_decode( $contents, true );
				if ( is_array( $data ) ) {
					$this->manifest = $data;
					return $this->manifest;
				}
			}
		}

		$this->manifest = array(
			'name'     => $this->get_name(),
			'title'    => $this->get_title(),
			'category' => $this->get_category(),
			'supports' => array(
				'children' => $this->supports_children(),
			),
		);

		return $this->manifest;
	}

	/**
	 * Check if widget supports children.
	 *
	 * @return bool
	 */
	public function supports_children(): bool {
		$manifest = $this->get_manifest();
		return ! empty( $manifest['supports']['children'] );
	}

	/**
	 * Render widget output.
	 *
	 * @param Node     $node          Node data.
	 * @param string   $children_html Rendered HTML of child nodes.
	 * @param Renderer $renderer      Renderer instance.
	 * @param bool     $is_preview    Whether rendering in editor preview mode.
	 * @return string
	 */
	public function render( Node $node, string $children_html, Renderer $renderer, bool $is_preview ): string {
		$render_file = $this->get_directory() . '/render.php';
		if ( file_exists( $render_file ) ) {
			ob_start();
			$node_data = $node->to_array();
			// Variables extracted for the template: $node, $children_html, $renderer, $is_preview.
			$node = $node_data;
			include $render_file;
			return (string) ob_get_clean();
		}

		return $children_html;
	}
}
