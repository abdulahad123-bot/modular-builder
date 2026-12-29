<?php
/**
 * Revision manager for Modular Builder documents.
 *
 * @package ModularBuilder\Revisions
 */

declare( strict_types=1 );

namespace ModularBuilder\Revisions;

/**
 * Class RevisionManager.
 *
 * Handles saving, listing, and restoring document revisions from the custom database table.
 */
class RevisionManager {

	public const TABLE_NAME = 'modular_builder_revisions';

	/**
	 * Get full table name with WordPress prefix.
	 *
	 * @return string
	 */
	public function get_table_name(): string {
		global $wpdb;
		return $wpdb->prefix . self::TABLE_NAME;
	}

	/**
	 * Create a new document revision record.
	 *
	 * @param int         $post_id       Post ID.
	 * @param string      $document_json Slashed or raw JSON string.
	 * @param int         $author_id     Author user ID.
	 * @param string      $css           Compiled CSS string.
	 * @param string|null $note          Optional revision note.
	 * @param bool        $is_autosave   Whether this is an autosave.
	 * @return int Inserted revision ID or 0 on failure.
	 */
	public function save_revision(
		int $post_id,
		string $document_json,
		int $author_id,
		string $css = '',
		?string $note = null,
		bool $is_autosave = false
	): int {
		global $wpdb;

		$table         = $this->get_table_name();
		$unslashed_doc = wp_unslash( $document_json );
		$data          = array(
			'post_id'        => $post_id,
			'user_id'        => $author_id,
			'author_id'      => $author_id,
			'created_at'     => current_time( 'mysql' ),
			'schema_version' => 1,
			'doc_hash'       => md5( $unslashed_doc ),
			'document'       => $unslashed_doc,
			'document_json'  => $unslashed_doc,
			'css'            => $css,
			'note'           => $note,
			'is_autosave'    => $is_autosave ? 1 : 0,
		);

		$formats = array( '%d', '%d', '%s', '%s', '%s', '%s', '%d' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$result = $wpdb->insert( $table, $data );

		if ( false === $result ) {
			return 0;
		}

		return (int) $wpdb->insert_id;
	}

	/**
	 * List revisions for a post.
	 *
	 * @param int $post_id Post ID.
	 * @param int $limit   Maximum number of revisions to fetch.
	 * @return array<int, array<string, mixed>>
	 */
	public function list_revisions( int $post_id, int $limit = 30 ): array {
		global $wpdb;

		$table = $this->get_table_name();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT id, post_id, author_id, created_at, note, is_autosave 
				FROM {$table} 
				WHERE post_id = %d 
				ORDER BY created_at DESC, id DESC 
				LIMIT %d",
				$post_id,
				$limit
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! is_array( $results ) ) {
			return array();
		}

		$formatted = array();
		foreach ( $results as $row ) {
			$author_id   = (int) $row['author_id'];
			$user        = get_userdata( $author_id );
			$formatted[] = array(
				'id'         => (int) $row['id'],
				'postId'     => (int) $row['post_id'],
				'authorId'   => $author_id,
				'authorName' => $user ? $user->display_name : sprintf( 'User #%d', $author_id ),
				'createdAt'  => $row['created_at'],
				'note'       => $row['note'] ?? '',
				'isAutosave' => 1 === (int) $row['is_autosave'],
			);
		}

		return $formatted;
	}

	/**
	 * Get a specific revision by ID.
	 *
	 * @param int $revision_id Revision ID.
	 * @return array<string, mixed>|null
	 */
	public function get_revision( int $revision_id ): ?array {
		global $wpdb;

		$table = $this->get_table_name();
		// phpcs:disable WordPress.DB.PreparedSQL.InterpolatedNotPrepared
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery
		$row = $wpdb->get_row(
			$wpdb->prepare(
				"SELECT * FROM {$table} WHERE id = %d LIMIT 1",
				$revision_id
			),
			ARRAY_A
		);
		// phpcs:enable WordPress.DB.PreparedSQL.InterpolatedNotPrepared

		if ( ! is_array( $row ) ) {
			return null;
		}

		return $row;
	}
}
