<?php
/**
 * Document publisher for Modular Builder.
 *
 * Saves a validated Document, writes per-post CSS, saves JSON string in post meta,
 * and generates a static fallback in post_content for SEO/feed/no-plugin resilience.
 *
 * @package ModularBuilder\Document
 */

declare( strict_types=1 );

namespace ModularBuilder\Document;

use ModularBuilder\Rendering\Renderer;
use ModularBuilder\Styles\CssFileManager;
use ModularBuilder\Styles\StyleCompiler;

/**
 * Class DocumentPublisher.
 */
class DocumentPublisher {

	/**
	 * Validator instance.
	 *
	 * @var Validator
	 */
	private Validator $validator;

	/**
	 * Style compiler.
	 *
	 * @var StyleCompiler
	 */
	private StyleCompiler $style_compiler;

	/**
	 * CSS file manager.
	 *
	 * @var CssFileManager
	 */
	private CssFileManager $css_file_manager;

	/**
	 * Authoritative renderer.
	 *
	 * @var Renderer
	 */
	private Renderer $renderer;

	/**
	 * DocumentPublisher constructor.
	 *
	 * @param Validator|null      $validator        Validator.
	 * @param StyleCompiler|null  $style_compiler   Style compiler.
	 * @param CssFileManager|null $css_file_manager CSS file manager.
	 * @param Renderer|null       $renderer         Renderer.
	 */
	public function __construct(
		?Validator $validator = null,
		?StyleCompiler $style_compiler = null,
		?CssFileManager $css_file_manager = null,
		?Renderer $renderer = null
	) {
		$this->validator        = $validator ?? new Validator();
		$this->style_compiler   = $style_compiler ?? new StyleCompiler();
		$this->css_file_manager = $css_file_manager ?? new CssFileManager();
		$this->renderer         = $renderer ?? new Renderer();
	}

	/**
	 * Publish a document to a WordPress post.
	 *
	 * @param int                                  $post_id  Post ID.
	 * @param Document|array<string, mixed>|string $document Validated Document, array, or JSON string.
	 * @param int                                  $user_id  Authoring user ID.
	 * @return bool
	 */
	public function publish( int $post_id, $document, int $user_id = 0 ): bool {
		$doc = $document instanceof Document ? $document : $this->validator->validate( $document );

		// 1. Compile CSS and write to uploads/modular-builder/css/post-{id}.css.
		$compiled_css = $this->style_compiler->compile_document( $doc );
		$this->css_file_manager->write_post_css( $post_id, $compiled_css );

		// 2. Persist document as a JSON string with wp_slash.
		$json_string = (string) wp_json_encode( $doc->to_array() );
		$slashed_doc = function_exists( 'wp_slash' ) ? wp_slash( $json_string ) : $json_string;

		if ( function_exists( 'update_post_meta' ) ) {
			update_post_meta( $post_id, '_modular_builder_document', $slashed_doc );
			update_post_meta( $post_id, '_modular_builder_enabled', 1 );
		}

		// 3. Render authoritative HTML for post_content fallback.
		$rendered_html    = $this->renderer->render( $doc );
		$fallback_content = "<!-- modular-builder-content -->\n" . $rendered_html . "\n<!-- /modular-builder-content -->";

		if ( function_exists( 'wp_update_post' ) ) {
			wp_update_post(
				array(
					'ID'           => $post_id,
					'post_content' => $fallback_content,
				)
			);
		}

		// 4. Save revision record.
		$this->save_revision( $post_id, $user_id, $doc, $json_string );

		if ( function_exists( 'do_action' ) ) {
			do_action( 'modular_builder/post/published', $post_id, $doc );
		}

		return true;
	}

	/**
	 * Record a revision in the custom revisions table.
	 *
	 * @param int      $post_id     Post ID.
	 * @param int      $user_id     User ID.
	 * @param Document $document    Document.
	 * @param string   $json_string Serialized JSON.
	 */
	private function save_revision( int $post_id, int $user_id, Document $document, string $json_string ): void {
		global $wpdb;
		if ( ! isset( $wpdb ) || ! is_object( $wpdb ) ) {
			return;
		}

		$table_name = $wpdb->prefix . 'modular_builder_revisions';
		$doc_hash   = md5( $json_string );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery
		$wpdb->insert(
			$table_name,
			array(
				'post_id'        => $post_id,
				'user_id'        => $user_id,
				'created_at'     => gmdate( 'Y-m-d H:i:s' ),
				'schema_version' => $document->get_schema_version(),
				'doc_hash'       => $doc_hash,
				'document'       => $json_string,
			),
			array( '%d', '%d', '%s', '%d', '%s', '%s' )
		);
	}
}
