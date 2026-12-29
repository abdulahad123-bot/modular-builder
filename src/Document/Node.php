<?php
/**
 * Node value object.
 *
 * @package ModularBuilder\Document
 */

declare( strict_types=1 );

namespace ModularBuilder\Document;

/**
 * Class Node.
 */
class Node {

	/**
	 * Unique node ID.
	 *
	 * @var string
	 */
	private string $id;

	/**
	 * Widget type slug.
	 *
	 * @var string
	 */
	private string $type;

	/**
	 * Parent node ID, or null if root.
	 *
	 * @var string|null
	 */
	private ?string $parent;
	/**
	 * Child node IDs.
	 *
	 * @var array<int, string>
	 */
	private array $children;
	/**
	 * Node properties.
	 *
	 * @var array<string, mixed>
	 */
	private array $props;
	/**
	 * Responsive style map.
	 *
	 * @var array<string, array<string, mixed>>
	 */
	private array $style;
	/**
	 * CSS classes.
	 *
	 * @var array<int, string>
	 */
	private array $classes;

	/**
	 * Node constructor.
	 *
	 * @param string                              $id       Node unique ID.
	 * @param string                              $type     Widget type.
	 * @param string|null                         $parent_id Parent node ID or null for root.
	 * @param array<int, string>                  $children  Child node IDs.
	 * @param array<string, mixed>                $props     Widget props.
	 * @param array<string, array<string, mixed>> $style     Responsive styles.
	 * @param array<int, string>                  $classes   User class list.
	 */
	public function __construct(
		string $id,
		string $type,
		?string $parent_id = null,
		array $children = array(),
		array $props = array(),
		array $style = array(),
		array $classes = array()
	) {
		$this->id       = $id;
		$this->type     = $type;
		$this->parent   = $parent_id;
		$this->children = $children;
		$this->props    = $props;
		$this->style    = $style;
		$this->classes  = $classes;
	}

	/**
	 * Get ID.
	 *
	 * @return string
	 */
	public function get_id(): string {
		return $this->id;
	}

	/**
	 * Get widget type.
	 *
	 * @return string
	 */
	public function get_type(): string {
		return $this->type;
	}

	/**
	 * Get parent ID.
	 *
	 * @return string|null
	 */
	public function get_parent(): ?string {
		return $this->parent;
	}

	/**
	 * Get children IDs.
	 *
	 * @return array<int, string>
	 */
	public function get_children(): array {
		return $this->children;
	}

	/**
	 * Get props.
	 *
	 * @return array<string, mixed>
	 */
	public function get_props(): array {
		return $this->props;
	}

	/**
	 * Get styles.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function get_style(): array {
		return $this->style;
	}

	/**
	 * Get classes.
	 *
	 * @return array<int, string>
	 */
	public function get_classes(): array {
		return $this->classes;
	}

	/**
	 * Convert to array.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		return array(
			'id'       => $this->id,
			'type'     => $this->type,
			'parent'   => $this->parent,
			'children' => $this->children,
			'props'    => $this->props,
			'style'    => $this->style,
			'classes'  => $this->classes,
		);
	}
}
