<?php
/**
 * Document representation.
 *
 * @package ModularBuilder\Document
 */

declare( strict_types=1 );

namespace ModularBuilder\Document;

/**
 * Class Document.
 */
class Document {

	public const CURRENT_SCHEMA_VERSION = 1;

	/**
	 * Schema version number.
	 *
	 * @var int
	 */
	private int $schema_version;

	/**
	 * Root node ID.
	 *
	 * @var string
	 */
	private string $root;
	/**
	 * Map of node ID to Node.
	 *
	 * @var array<string, Node>
	 */
	private array $nodes;

	/**
	 * Document constructor.
	 *
	 * @param int                 $schema_version Schema version number.
	 * @param string              $root           Root node ID.
	 * @param array<string, Node> $nodes          Map of node ID to Node instances.
	 */
	public function __construct( int $schema_version, string $root, array $nodes ) {
		$this->schema_version = $schema_version;
		$this->root           = $root;
		$this->nodes          = $nodes;
	}

	/**
	 * Get schema version.
	 *
	 * @return int
	 */
	public function get_schema_version(): int {
		return $this->schema_version;
	}

	/**
	 * Get root node ID.
	 *
	 * @return string
	 */
	public function get_root_id(): string {
		return $this->root;
	}

	/**
	 * Get root node.
	 *
	 * @return Node|null
	 */
	public function get_root_node(): ?Node {
		return $this->nodes[ $this->root ] ?? null;
	}

	/**
	 * Get node by ID.
	 *
	 * @param string $id Node ID.
	 * @return Node|null
	 */
	public function get_node( string $id ): ?Node {
		return $this->nodes[ $id ] ?? null;
	}

	/**
	 * Get all nodes.
	 *
	 * @return array<string, Node>
	 */
	public function get_nodes(): array {
		return $this->nodes;
	}

	/**
	 * Convert document to array representation.
	 *
	 * @return array<string, mixed>
	 */
	public function to_array(): array {
		$nodes_array = array();
		foreach ( $this->nodes as $id => $node ) {
			$nodes_array[ $id ] = $node->to_array();
		}

		return array(
			'schemaVersion' => $this->schema_version,
			'root'          => $this->root,
			'nodes'         => $nodes_array,
		);
	}

	/**
	 * Convert to JSON.
	 *
	 * @param int $flags Json encode flags.
	 * @return string|false
	 */
	public function to_json( int $flags = 0 ) {
		return wp_json_encode( $this->to_array(), $flags );
	}
}
