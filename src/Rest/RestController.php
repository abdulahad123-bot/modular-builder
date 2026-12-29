<?php
/**
 * REST API controller for Modular Builder.
 *
 * @package ModularBuilder\Rest
 */

declare( strict_types=1 );

namespace ModularBuilder\Rest;

use ModularBuilder\Core\Capabilities;
use ModularBuilder\Document\DocumentPublisher;
use ModularBuilder\Document\Validator;
use ModularBuilder\Rendering\Renderer;
use ModularBuilder\Revisions\RevisionManager;
use ModularBuilder\Security\LockManager;
use ModularBuilder\Styles\FontManager;
use ModularBuilder\Styles\GlobalClassesManager;
use ModularBuilder\Styles\StyleCompiler;
use ModularBuilder\Styles\TokenManager;
use ModularBuilder\Widgets\WidgetRegistry;
use WP_Error;
use WP_REST_Request;
use WP_REST_Response;
use WP_REST_Server;

/**
 * Class RestController.
 */
class RestController {

	public const REST_NAMESPACE = 'modular-builder/v1';

	/**
	 * Document validator.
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
	 * Document publisher.
	 *
	 * @var DocumentPublisher
	 */
	private DocumentPublisher $publisher;

	/**
	 * Lock manager.
	 *
	 * @var LockManager
	 */
	private LockManager $lock_manager;

	/**
	 * Revision manager.
	 *
	 * @var RevisionManager
	 */
	private RevisionManager $revision_manager;

	/**
	 * Token manager.
	 *
	 * @var TokenManager
	 */
	private TokenManager $token_manager;

	/**
	 * Global classes manager.
	 *
	 * @var GlobalClassesManager
	 */
	private GlobalClassesManager $classes_manager;

	/**
	 * Font manager.
	 *
	 * @var FontManager
	 */
	private FontManager $font_manager;

	/**
	 * Renderer.
	 *
	 * @var Renderer
	 */
	private Renderer $renderer;

	/**
	 * Widget registry.
	 *
	 * @var WidgetRegistry
	 */
	private WidgetRegistry $widget_registry;

	/**
	 * Constructor.
	 *
	 * @param Validator|null            $validator        Validator.
	 * @param StyleCompiler|null        $style_compiler   Style compiler.
	 * @param DocumentPublisher|null    $publisher        Publisher.
	 * @param LockManager|null          $lock_manager     Lock manager.
	 * @param RevisionManager|null      $revision_manager Revision manager.
	 * @param TokenManager|null         $token_manager    Token manager.
	 * @param GlobalClassesManager|null $classes_manager  Classes manager.
	 * @param FontManager|null          $font_manager     Font manager.
	 * @param Renderer|null             $renderer         Renderer.
	 * @param WidgetRegistry|null       $widget_registry  Widget registry.
	 */
	public function __construct(
		?Validator $validator = null,
		?StyleCompiler $style_compiler = null,
		?DocumentPublisher $publisher = null,
		?LockManager $lock_manager = null,
		?RevisionManager $revision_manager = null,
		?TokenManager $token_manager = null,
		?GlobalClassesManager $classes_manager = null,
		?FontManager $font_manager = null,
		?Renderer $renderer = null,
		?WidgetRegistry $widget_registry = null
	) {
		$this->widget_registry = $widget_registry ?? new WidgetRegistry();
		$this->widget_registry->init();
		$this->validator        = $validator ?? new Validator( $this->widget_registry );
		$this->style_compiler   = $style_compiler ?? new StyleCompiler();
		$this->renderer         = $renderer ?? new Renderer( $this->widget_registry, true );
		$this->publisher        = $publisher ?? new DocumentPublisher( $this->validator, $this->style_compiler, null, $this->renderer );
		$this->lock_manager     = $lock_manager ?? new LockManager();
		$this->revision_manager = $revision_manager ?? new RevisionManager();
		$this->token_manager    = $token_manager ?? new TokenManager();
		$this->classes_manager  = $classes_manager ?? new GlobalClassesManager();
		$this->font_manager     = $font_manager ?? new FontManager();
	}

	/**
	 * Register REST API routes.
	 */
	public function register(): void {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
	}

	/**
	 * Register all routes on rest_api_init.
	 */
	public function register_routes(): void {
		// 1. Get document.
		register_rest_route(
			self::REST_NAMESPACE,
			'/documents/(?P<id>[\d]+)',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_document' ),
				'permission_callback' => array( $this, 'check_document_permission' ),
				'args'                => array(
					'id' => array(
						'validate_callback' => array( $this, 'validate_numeric_id' ),
						'required'          => true,
					),
				),
			)
		);

		// 2. Save draft.
		register_rest_route(
			self::REST_NAMESPACE,
			'/documents/(?P<id>[\d]+)/draft',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'save_draft' ),
				'permission_callback' => array( $this, 'check_document_permission' ),
				'args'                => array(
					'id' => array(
						'validate_callback' => array( $this, 'validate_numeric_id' ),
						'required'          => true,
					),
				),
			)
		);

		// 3. Publish document.
		register_rest_route(
			self::REST_NAMESPACE,
			'/documents/(?P<id>[\d]+)/publish',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'publish_document' ),
				'permission_callback' => array( $this, 'check_document_permission' ),
				'args'                => array(
					'id' => array(
						'validate_callback' => array( $this, 'validate_numeric_id' ),
						'required'          => true,
					),
				),
			)
		);

		// 4. Concurrency lock management.
		register_rest_route(
			self::REST_NAMESPACE,
			'/documents/(?P<id>[\d]+)/lock',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'manage_lock' ),
				'permission_callback' => array( $this, 'check_document_permission' ),
				'args'                => array(
					'id' => array(
						'validate_callback' => array( $this, 'validate_numeric_id' ),
						'required'          => true,
					),
				),
			)
		);

		// 5. Revisions list.
		register_rest_route(
			self::REST_NAMESPACE,
			'/documents/(?P<id>[\d]+)/revisions',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'list_revisions' ),
				'permission_callback' => array( $this, 'check_document_permission' ),
				'args'                => array(
					'id' => array(
						'validate_callback' => array( $this, 'validate_numeric_id' ),
						'required'          => true,
					),
				),
			)
		);

		// 6. Restore revision.
		register_rest_route(
			self::REST_NAMESPACE,
			'/documents/(?P<id>[\d]+)/revisions/(?P<rev_id>[\d]+)/restore',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'restore_revision' ),
				'permission_callback' => array( $this, 'check_document_permission' ),
				'args'                => array(
					'id'     => array(
						'validate_callback' => array( $this, 'validate_numeric_id' ),
						'required'          => true,
					),
					'rev_id' => array(
						'validate_callback' => array( $this, 'validate_numeric_id' ),
						'required'          => true,
					),
				),
			)
		);

		// 7. Subtree preview render.
		register_rest_route(
			self::REST_NAMESPACE,
			'/render',
			array(
				'methods'             => WP_REST_Server::CREATABLE,
				'callback'            => array( $this, 'render_subtree' ),
				'permission_callback' => array( $this, 'check_render_permission' ),
			)
		);

		// 8. Global settings.
		register_rest_route(
			self::REST_NAMESPACE,
			'/settings',
			array(
				array(
					'methods'             => WP_REST_Server::READABLE,
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'check_render_permission' ),
				),
				array(
					'methods'             => WP_REST_Server::CREATABLE,
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => array( $this, 'check_global_permission' ),
				),
			)
		);

		// 9. Fonts catalog.
		register_rest_route(
			self::REST_NAMESPACE,
			'/fonts',
			array(
				'methods'             => WP_REST_Server::READABLE,
				'callback'            => array( $this, 'get_fonts' ),
				'permission_callback' => array( $this, 'check_render_permission' ),
			)
		);
	}

	/**
	 * Validate numeric ID argument.
	 *
	 * @param mixed $param Parameter value.
	 * @return bool
	 */
	public function validate_numeric_id( $param ): bool {
		return is_numeric( $param ) && (int) $param > 0;
	}

	/**
	 * Document permission callback.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return bool|WP_Error
	 */
	public function check_document_permission( WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		if ( ! $post_id ) {
			return new WP_Error( 'rest_invalid_id', __( 'Invalid post ID.', 'modular-builder' ), array( 'status' => 400 ) );
		}

		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'rest_not_logged_in', __( 'Authentication required.', 'modular-builder' ), array( 'status' => 401 ) );
		}

		if ( ! Capabilities::can_edit( $post_id ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You do not have permission to edit this post.', 'modular-builder' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * Render permission callback.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return bool|WP_Error
	 */
	public function check_render_permission( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'rest_not_logged_in', __( 'Authentication required.', 'modular-builder' ), array( 'status' => 401 ) );
		}
		if ( ! current_user_can( 'edit_posts' ) && ! current_user_can( 'edit_pages' ) ) {
			return new WP_Error( 'rest_forbidden', __( 'Permission denied.', 'modular-builder' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * Global settings permission callback.
	 *
	 * @param WP_REST_Request $request REST request.
	 * @return bool|WP_Error
	 */
	public function check_global_permission( WP_REST_Request $request ) { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		if ( ! is_user_logged_in() ) {
			return new WP_Error( 'rest_not_logged_in', __( 'Authentication required.', 'modular-builder' ), array( 'status' => 401 ) );
		}
		if ( ! Capabilities::can_manage_global() ) {
			return new WP_Error( 'rest_forbidden', __( 'Permission denied.', 'modular-builder' ), array( 'status' => 403 ) );
		}
		return true;
	}

	/**
	 * GET /documents/{id}
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function get_document( WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$post    = get_post( $post_id );

		if ( ! $post ) {
			return new WP_Error( 'rest_post_not_found', __( 'Post not found.', 'modular-builder' ), array( 'status' => 404 ) );
		}

		$user_id = (int) get_current_user_id();

		// Check concurrency lock.
		$active_lock = $this->lock_manager->check_lock( $post_id, $user_id );
		if ( null === $active_lock ) {
			// Acquire or refresh lock for current user.
			$this->lock_manager->set_lock( $post_id, $user_id );
		}

		$raw_doc  = get_post_meta( $post_id, '_modular_builder_document', true );
		$doc_data = null;
		if ( is_string( $raw_doc ) && '' !== trim( $raw_doc ) ) {
			$decoded = json_decode( $raw_doc, true );
			if ( is_array( $decoded ) ) {
				$doc_data = $decoded;
			}
		} elseif ( is_array( $raw_doc ) ) {
			$doc_data = $raw_doc;
		}

		$enabled = (bool) get_post_meta( $post_id, '_modular_builder_enabled', true );

		return new WP_REST_Response(
			array(
				'id'           => $post_id,
				'title'        => $post->post_title,
				'status'       => $post->post_status,
				'enabled'      => $enabled,
				'document'     => $doc_data,
				'lock'         => $active_lock,
				'capabilities' => array(
					'edit'          => Capabilities::can_edit( $post_id ),
					'publish'       => current_user_can( 'publish_posts' ) || current_user_can( 'publish_pages' ),
					'manage_global' => Capabilities::can_manage_global(),
				),
			),
			200
		);
	}

	/**
	 * POST /documents/{id}/draft
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function save_draft( WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$user_id = (int) get_current_user_id();

		// Check concurrency lock.
		$active_lock = $this->lock_manager->check_lock( $post_id, $user_id );
		if ( null !== $active_lock ) {
			return new WP_Error(
				'rest_document_locked',
				sprintf(
					/* translators: %s: Name of user holding lock */
					__( 'Document is locked by %s.', 'modular-builder' ),
					$active_lock['user_name']
				),
				array(
					'status' => 409,
					'lock'   => $active_lock,
				)
			);
		}

		$body = $request->get_json_params();
		if ( ! is_array( $body ) || empty( $body['document'] ) || ! is_array( $body['document'] ) ) {
			return new WP_Error( 'rest_invalid_document', __( 'Invalid or missing document body.', 'modular-builder' ), array( 'status' => 400 ) );
		}

		try {
			$validated = $this->validator->validate( $body['document'] );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'rest_validation_failed', $e->getMessage(), array( 'status' => 400 ) );
		}

		$doc_array   = $validated->to_array();
		$json_string = (string) wp_json_encode( $doc_array );

		update_post_meta( $post_id, '_modular_builder_document', wp_slash( $json_string ) );
		update_post_meta( $post_id, '_modular_builder_enabled', 1 );
		$this->lock_manager->set_lock( $post_id, $user_id );

		// Compile preview CSS.
		$css = $this->style_compiler->compile_document( $validated );

		// Save draft revision.
		$rev_id = $this->revision_manager->save_revision(
			$post_id,
			$json_string,
			$user_id,
			$css,
			$body['note'] ?? __( 'Autosave draft', 'modular-builder' ),
			true
		);

		return new WP_REST_Response(
			array(
				'success'    => true,
				'savedAt'    => current_time( 'mysql' ),
				'revisionId' => $rev_id,
			),
			200
		);
	}

	/**
	 * POST /documents/{id}/publish
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function publish_document( WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$user_id = (int) get_current_user_id();

		$active_lock = $this->lock_manager->check_lock( $post_id, $user_id );
		if ( null !== $active_lock ) {
			return new WP_Error(
				'rest_document_locked',
				sprintf(
					/* translators: %s: Name of user holding lock */
					__( 'Document is locked by %s.', 'modular-builder' ),
					$active_lock['user_name']
				),
				array(
					'status' => 409,
					'lock'   => $active_lock,
				)
			);
		}

		$body = $request->get_json_params();
		if ( ! is_array( $body ) || empty( $body['document'] ) || ! is_array( $body['document'] ) ) {
			return new WP_Error( 'rest_invalid_document', __( 'Invalid or missing document body.', 'modular-builder' ), array( 'status' => 400 ) );
		}

		try {
			$this->validator->validate( $body['document'] );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'rest_validation_failed', $e->getMessage(), array( 'status' => 400 ) );
		}

		$success = $this->publisher->publish( $post_id, $body['document'], $user_id );
		if ( ! $success ) {
			return new WP_Error( 'rest_publish_failed', __( 'Failed to publish document.', 'modular-builder' ), array( 'status' => 500 ) );
		}

		$this->lock_manager->set_lock( $post_id, $user_id );

		return new WP_REST_Response(
			array(
				'success'     => true,
				'publishedAt' => current_time( 'mysql' ),
			),
			200
		);
	}

	/**
	 * POST /documents/{id}/lock
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function manage_lock( WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$user_id = (int) get_current_user_id();
		$body    = $request->get_json_params();
		$action  = isset( $body['action'] ) ? (string) $body['action'] : 'heartbeat';

		switch ( $action ) {
			case 'takeover':
				$this->lock_manager->takeover_lock( $post_id, $user_id );
				return new WP_REST_Response(
					array(
						'success' => true,
						'locked'  => true,
					),
					200
				);

			case 'release':
				$this->lock_manager->release_lock( $post_id, $user_id );
				return new WP_REST_Response(
					array(
						'success' => true,
						'locked'  => false,
					),
					200
				);

			case 'heartbeat':
			default:
				$conflict = $this->lock_manager->check_lock( $post_id, $user_id );
				if ( null !== $conflict ) {
					return new WP_Error(
						'rest_lock_conflict',
						__( 'Document is locked by another user.', 'modular-builder' ),
						array(
							'status' => 409,
							'lock'   => $conflict,
						)
					);
				}
				$this->lock_manager->set_lock( $post_id, $user_id );
				return new WP_REST_Response(
					array(
						'success' => true,
						'locked'  => true,
					),
					200
				);
		}
	}

	/**
	 * GET /documents/{id}/revisions
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response
	 */
	public function list_revisions( WP_REST_Request $request ): WP_REST_Response {
		$post_id   = (int) $request->get_param( 'id' );
		$revisions = $this->revision_manager->list_revisions( $post_id );
		return new WP_REST_Response( $revisions, 200 );
	}

	/**
	 * POST /documents/{id}/revisions/{rev_id}/restore
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function restore_revision( WP_REST_Request $request ) {
		$post_id = (int) $request->get_param( 'id' );
		$rev_id  = (int) $request->get_param( 'rev_id' );
		$user_id = (int) get_current_user_id();

		$revision = $this->revision_manager->get_revision( $rev_id );
		if ( ! $revision || (int) $revision['post_id'] !== $post_id ) {
			return new WP_Error( 'rest_revision_not_found', __( 'Revision not found.', 'modular-builder' ), array( 'status' => 404 ) );
		}

		$doc_data = json_decode( (string) $revision['document_json'], true );
		if ( ! is_array( $doc_data ) ) {
			return new WP_Error( 'rest_corrupt_revision', __( 'Revision contains invalid JSON.', 'modular-builder' ), array( 'status' => 500 ) );
		}

		$success = $this->publisher->publish( $post_id, $doc_data, $user_id );
		if ( ! $success ) {
			return new WP_Error( 'rest_restore_failed', __( 'Failed to restore revision.', 'modular-builder' ), array( 'status' => 500 ) );
		}

		return new WP_REST_Response(
			array(
				'success'  => true,
				'document' => $doc_data,
			),
			200
		);
	}

	/**
	 * POST /render (Subtree preview render).
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function render_subtree( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			return new WP_Error( 'rest_invalid_params', __( 'Invalid parameters.', 'modular-builder' ), array( 'status' => 400 ) );
		}

		// Support rendering a single node or a document subtree.
		if ( isset( $params['node'] ) && is_array( $params['node'] ) ) {
			$node_data = $params['node'];
			$node_id   = $node_data['id'] ?? 'preview_node';

			$virtual_doc = array(
				'schemaVersion' => 1,
				'root'          => $node_id,
				'rootId'        => $node_id,
				'nodes'         => array(
					$node_id => $node_data,
				),
			);
		} elseif ( isset( $params['nodes'] ) && is_array( $params['nodes'] ) ) {
			$virtual_doc = $params;
		} else {
			return new WP_Error( 'rest_invalid_node', __( 'Missing node or nodes.', 'modular-builder' ), array( 'status' => 400 ) );
		}

		try {
			$document = $this->validator->validate( $virtual_doc );
		} catch ( \Throwable $e ) {
			return new WP_Error( 'rest_validation_failed', $e->getMessage(), array( 'status' => 400 ) );
		}

		$html = $this->renderer->render( $document );
		$css  = $this->style_compiler->compile_document( $document );

		return new WP_REST_Response(
			array(
				'html' => $html,
				'css'  => $css,
			),
			200
		);
	}

	/**
	 * GET /settings
	 *
	 * @return WP_REST_Response
	 */
	public function get_settings(): WP_REST_Response {
		$custom_tokens  = get_option( TokenManager::OPTION_KEY, array() );
		$custom_classes = get_option( GlobalClassesManager::OPTION_KEY, array() );
		$tokens_array   = is_array( $custom_tokens ) ? $custom_tokens : array();
		$classes_array  = is_array( $custom_classes ) ? $custom_classes : array();

		return new WP_REST_Response(
			array(
				'tokens'      => $tokens_array,
				'classes'     => $classes_array,
				'breakpoints' => StyleCompiler::BREAKPOINTS,
				'tokensCss'   => $this->token_manager->compile_tokens( $tokens_array ),
				'classesCss'  => $this->classes_manager->compile_classes( $classes_array, $this->style_compiler ),
			),
			200
		);
	}

	/**
	 * POST /settings
	 *
	 * @param WP_REST_Request $request Request.
	 * @return WP_REST_Response|WP_Error
	 */
	public function save_settings( WP_REST_Request $request ) {
		$params = $request->get_json_params();
		if ( ! is_array( $params ) ) {
			return new WP_Error( 'rest_invalid_params', __( 'Invalid parameters.', 'modular-builder' ), array( 'status' => 400 ) );
		}

		if ( isset( $params['tokens'] ) && is_array( $params['tokens'] ) ) {
			update_option( TokenManager::OPTION_KEY, $params['tokens'] );
		}

		if ( isset( $params['classes'] ) && is_array( $params['classes'] ) ) {
			update_option( GlobalClassesManager::OPTION_KEY, $params['classes'] );
		}

		return new WP_REST_Response( array( 'success' => true ), 200 );
	}

	/**
	 * GET /fonts
	 *
	 * @return WP_REST_Response
	 */
	public function get_fonts(): WP_REST_Response {
		$custom_fonts = get_option( FontManager::OPTION_KEY, array() );
		$fonts_array  = is_array( $custom_fonts ) ? $custom_fonts : array();

		return new WP_REST_Response(
			array(
				'popularGoogleFonts' => array(
					'Inter',
					'Roboto',
					'Open Sans',
					'Lato',
					'Montserrat',
					'Poppins',
					'Playfair Display',
					'Source Sans 3',
				),
				'customFonts'        => $fonts_array,
				'customFontsCss'     => $this->font_manager->build_custom_fonts_css( $fonts_array ),
			),
			200
		);
	}
}
