<?php
/**
 * Editor mount page registration.
 *
 * @package ModularBuilder\Admin
 */

declare( strict_types=1 );

namespace ModularBuilder\Admin;

use ModularBuilder\Core\Capabilities;
use ModularBuilder\Document\Validator;
use ModularBuilder\Security\PreviewToken;

/**
 * Class EditorMount.
 */
class EditorMount {

	/**
	 * Register admin menu hook.
	 */
	public function register(): void {
		add_action( 'admin_init', array( $this, 'maybe_render_standalone_editor' ) );
		add_action( 'admin_menu', array( $this, 'register_editor_page' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_editor_assets' ) );
	}

	/**
	 * Render isolated standalone editor HTML document on admin_init.
	 *
	 * Completely isolates the editor from WordPress core admin styles (forms.css, etc.)
	 * and third-party plugin stylesheets.
	 */
	public function maybe_render_standalone_editor(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( (string) $_GET['page'] ) ) : '';
		if ( 'modular-builder' !== $page ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		if ( ! $post_id ) {
			return;
		}

		if ( ! Capabilities::can_edit( $post_id ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to edit this post with Modular Builder.', 'modular-builder' ),
				403
			);
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			wp_die(
				esc_html__( 'The requested post could not be found.', 'modular-builder' ),
				404
			);
		}

		$js_path = defined( 'MODULAR_BUILDER_PLUGIN_DIR' )
			? MODULAR_BUILDER_PLUGIN_DIR . 'build/editor.js'
			: dirname( __DIR__, 2 ) . '/build/editor.js';

		// If editor.js is not compiled yet, allow standard admin.php to render construction screen.
		if ( ! file_exists( $js_path ) ) {
			return;
		}

		$this->render_standalone_document( $post_id, $post, true );
	}

	/**
	 * Output standalone isolated HTML document.
	 *
	 * @param int      $post_id     Post ID.
	 * @param \WP_Post $post        Post object.
	 * @param bool     $should_exit Whether to terminate request with exit.
	 */
	public function render_standalone_document( int $post_id, \WP_Post $post, bool $should_exit = false ): void {
		$plugin_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
			? MODULAR_BUILDER_PLUGIN_URL
			: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( '/', MODULAR_BUILDER_PLUGIN_FILE ) : '' );

		$css_path = defined( 'MODULAR_BUILDER_PLUGIN_DIR' )
			? MODULAR_BUILDER_PLUGIN_DIR . 'build/editor.css'
			: dirname( __DIR__, 2 ) . '/build/editor.css';
		$js_path  = defined( 'MODULAR_BUILDER_PLUGIN_DIR' )
			? MODULAR_BUILDER_PLUGIN_DIR . 'build/editor.js'
			: dirname( __DIR__, 2 ) . '/build/editor.js';

		$css_version = file_exists( $css_path ) ? (string) filemtime( $css_path ) : '1.0.0';
		$js_version  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.0';

		$user_id       = function_exists( 'get_current_user_id' ) ? (int) get_current_user_id() : 0;
		$preview_token = PreviewToken::generate( $post_id, $user_id );

		$preview_url = add_query_arg(
			array(
				'modular_builder_preview' => '1',
				'token'                   => $preview_token,
			),
			get_permalink( $post_id )
		);

		$post_title = ! empty( $post->post_title ) ? $post->post_title : __( '(No title)', 'modular-builder' );

		$config = array(
			'postId'     => $post_id,
			'postTitle'  => $post_title,
			'postType'   => $post->post_type,
			'restUrl'    => esc_url_raw( rest_url( 'modular-builder/v1' ) ),
			'restNonce'  => wp_create_nonce( 'wp_rest' ),
			'previewUrl' => esc_url_raw( $preview_url ),
			'editUrl'    => esc_url_raw( (string) get_edit_post_link( $post_id, 'raw' ) ),
			'adminUrl'   => esc_url_raw( admin_url() ),
			'homeUrl'    => esc_url_raw( home_url() ),
			'branding'   => array(
				'logoDark'    => $plugin_url . 'branding/logo-dark.png',
				'logoLight'   => $plugin_url . 'branding/logo-light.png',
				'icon'        => $plugin_url . 'branding/icon-32x32.png',
				'accentColor' => '#2D6CDF',
			),
		);

		// Clean output buffer before standalone HTML if we are about to exit.
		if ( $should_exit ) {
			while ( ob_get_level() > 0 ) {
				ob_end_clean();
			}
		}

		if ( function_exists( 'nocache_headers' ) ) {
			nocache_headers();
		}
		if ( ! headers_sent() ) {
			header( 'Content-Type: text/html; charset=utf-8' );
		}
		?>
<!DOCTYPE html>
<html <?php echo function_exists( 'get_language_attributes' ) ? get_language_attributes() : 'lang="en-US"'; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
<head>
	<meta charset="utf-8">
	<meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
	<title><?php echo esc_html( sprintf( /* translators: %s: Post title */ __( 'Modular Builder – %s', 'modular-builder' ), $post_title ) ); ?></title>
	<link rel="icon" type="image/png" href="<?php echo esc_url( $plugin_url . 'branding/icon-32x32.png' ); ?>">
		<?php if ( file_exists( $css_path ) ) : ?>
		<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet ?>
		<link rel="stylesheet" href="<?php echo esc_url( $plugin_url . 'build/editor.css?ver=' . $css_version ); ?>">
	<?php endif; ?>
</head>
<body class="modular-builder-standalone" style="margin: 0; padding: 0; overflow: hidden; background: #09090b; -webkit-font-smoothing: antialiased;">
	<div id="modular-builder-root" data-post-id="<?php echo (int) $post_id; ?>">
		<div class="mdb-loading-screen" style="position: fixed; inset: 0; background: #09090b; display: flex; flex-direction: column; align-items: center; justify-content: center; z-index: 999999; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
			<img src="<?php echo esc_url( $plugin_url . 'branding/logo-dark.png' ); ?>" alt="Modular Builder" style="width: 80px; height: auto; margin-bottom: 24px; animation: mdb-pulse 1.8s ease-in-out infinite;" />
			<h2 style="color: #f4f4f5; font-size: 18px; font-weight: 600; margin: 0 0 8px; letter-spacing: -0.01em;"><?php esc_html_e( 'Loading Modular Builder...', 'modular-builder' ); ?></h2>
			<p style="color: #a1a1aa; font-size: 13px; margin: 0;"><?php echo esc_html( $post_title ); ?></p>
			<style>
				@keyframes mdb-pulse {
					0%, 100% { opacity: 1; transform: scale(1); }
					50% { opacity: 0.65; transform: scale(0.95); }
				}
			</style>
		</div>
	</div>
	<script>
		window.ModularBuilderConfig = <?php echo (string) wp_json_encode( $config, JSON_UNESCAPED_SLASHES ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>;
	</script>
		<?php if ( file_exists( $js_path ) ) : ?>
		<?php // phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedScript ?>
		<script src="<?php echo esc_url( $plugin_url . 'build/editor.js?ver=' . $js_version ); ?>"></script>
	<?php endif; ?>
</body>
</html>
		<?php
		if ( $should_exit ) {
			exit;
		}
	}

	/**
	 * Register invisible admin page for editor mount.
	 */
	public function register_editor_page(): void {
		add_submenu_page(
			'', // Hidden from admin menu.
			__( 'Modular Builder Editor', 'modular-builder' ),
			__( 'Modular Builder', 'modular-builder' ),
			'read',
			'modular-builder',
			array( $this, 'render_mount_page' )
		);
	}

	/**
	 * Enqueue editor assets when on editor page.
	 *
	 * @param string $hook_suffix Current admin page.
	 */
	public function enqueue_editor_assets( string $hook_suffix = '' ): void { // phpcs:ignore Generic.CodeAnalysis.UnusedFunctionParameter.Found
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$page = isset( $_GET['page'] ) ? sanitize_text_field( wp_unslash( $_GET['page'] ) ) : '';
		if ( 'modular-builder' !== $page ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		if ( ! $post_id || ! Capabilities::can_edit( $post_id ) ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			return;
		}

		$plugin_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
			? MODULAR_BUILDER_PLUGIN_URL
			: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( '/', MODULAR_BUILDER_PLUGIN_FILE ) : '' );

		$css_path = defined( 'MODULAR_BUILDER_PLUGIN_DIR' )
			? MODULAR_BUILDER_PLUGIN_DIR . 'build/editor.css'
			: dirname( __DIR__, 2 ) . '/build/editor.css';
		$js_path  = defined( 'MODULAR_BUILDER_PLUGIN_DIR' )
			? MODULAR_BUILDER_PLUGIN_DIR . 'build/editor.js'
			: dirname( __DIR__, 2 ) . '/build/editor.js';

		$css_version = file_exists( $css_path ) ? (string) filemtime( $css_path ) : '1.0.0';
		$js_version  = file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.0';

		if ( function_exists( 'wp_enqueue_style' ) && file_exists( $css_path ) ) {
			wp_enqueue_style(
				'modular-builder-editor',
				$plugin_url . 'build/editor.css',
				array(),
				$css_version
			);
		}

		if ( function_exists( 'wp_enqueue_script' ) && file_exists( $js_path ) ) {
			wp_enqueue_script(
				'modular-builder-editor',
				$plugin_url . 'build/editor.js',
				array(),
				$js_version,
				true
			);

			$preview_token = PreviewToken::generate( $post_id, (int) get_current_user_id() );

			$preview_url = add_query_arg(
				array(
					'modular_builder_preview' => '1',
					'token'                   => $preview_token,
				),
				get_permalink( $post_id )
			);

			$config = array(
				'postId'     => $post_id,
				'postTitle'  => ! empty( $post->post_title ) ? $post->post_title : __( '(No title)', 'modular-builder' ),
				'postType'   => $post->post_type,
				'restUrl'    => esc_url_raw( rest_url( 'modular-builder/v1' ) ),
				'restNonce'  => wp_create_nonce( 'wp_rest' ),
				'previewUrl' => esc_url_raw( $preview_url ),
				'editUrl'    => esc_url_raw( (string) get_edit_post_link( $post_id, 'raw' ) ),
				'adminUrl'   => esc_url_raw( admin_url() ),
				'homeUrl'    => esc_url_raw( home_url() ),
				'branding'   => array(
					'logoDark'    => $plugin_url . 'branding/logo-dark.png',
					'logoLight'   => $plugin_url . 'branding/logo-light.png',
					'icon'        => $plugin_url . 'branding/icon-32x32.png',
					'accentColor' => '#2D6CDF',
				),
			);

			wp_localize_script( 'modular-builder-editor', 'ModularBuilderConfig', $config );
		}
	}

	/**
	 * Render mount page.
	 */
	public function render_mount_page(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = isset( $_GET['post'] ) ? (int) $_GET['post'] : 0;
		if ( ! $post_id || ! Capabilities::can_edit( $post_id ) ) {
			wp_die(
				esc_html__( 'Sorry, you are not allowed to edit this post with Modular Builder.', 'modular-builder' ),
				403
			);
		}

		$post = get_post( $post_id );
		if ( ! $post ) {
			wp_die(
				esc_html__( 'The requested post could not be found.', 'modular-builder' ),
				404
			);
		}

		$enabled   = (bool) get_post_meta( $post_id, '_modular_builder_enabled', true );
		$raw_doc   = get_post_meta( $post_id, '_modular_builder_document', true );
		$doc_array = null;

		$validation_status = __( 'No document saved yet', 'modular-builder' );
		$validation_passed = false;
		$validation_error  = '';
		$pretty_json       = '';

		if ( is_string( $raw_doc ) && '' !== trim( $raw_doc ) ) {
			$decoded = json_decode( $raw_doc, true );
			if ( is_array( $decoded ) ) {
				$doc_array = $decoded;
			} else {
				$validation_status = __( 'Corrupted JSON stored in post meta', 'modular-builder' );
				$validation_error  = json_last_error_msg();
			}
		} elseif ( is_array( $raw_doc ) && ! empty( $raw_doc ) ) {
			$doc_array = $raw_doc;
		}

		if ( null !== $doc_array ) {
			$encoded_json = wp_json_encode( $doc_array, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES );
			$pretty_json  = false !== $encoded_json ? $encoded_json : '';
			try {
				$validator         = new Validator();
				$document          = $validator->validate( $doc_array );
				$validation_passed = true;
				$node_count        = count( $document->get_nodes() );
				$validation_status = sprintf(
					/* translators: 1: Schema version number, 2: Number of nodes */
					__( 'Valid Schema v%1$d (%2$d nodes)', 'modular-builder' ),
					$document->get_schema_version(),
					$node_count
				);
			} catch ( \Throwable $e ) {
				$validation_passed = false;
				$validation_status = __( 'Schema validation failed', 'modular-builder' );
				$validation_error  = $e->getMessage();
			}
		}

		$frontend_url = get_permalink( $post_id );
		$edit_url     = get_edit_post_link( $post_id );
		$settings_url = admin_url( 'admin.php?page=modular-builder-settings' );
		$post_title   = ! empty( $post->post_title ) ? $post->post_title : __( '(No title)', 'modular-builder' );

		$plugin_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
			? MODULAR_BUILDER_PLUGIN_URL
			: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( '/', MODULAR_BUILDER_PLUGIN_FILE ) : '' );
		$js_path    = defined( 'MODULAR_BUILDER_PLUGIN_DIR' )
			? MODULAR_BUILDER_PLUGIN_DIR . 'build/editor.js'
			: dirname( __DIR__, 2 ) . '/build/editor.js';

		if ( file_exists( $js_path ) ) {
			?>
			<link rel="icon" type="image/png" href="<?php echo esc_url( $plugin_url . 'branding/icon-32x32.png' ); ?>" />
			<div id="modular-builder-root" data-post-id="<?php echo (int) $post_id; ?>">
				<div class="mdb-loading-screen" style="position: fixed; inset: 0; background: #09090b; display: flex; flex-direction: column; align-items: center; justify-content: center; z-index: 999999; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
					<img src="<?php echo esc_url( $plugin_url . 'branding/logo-dark.png' ); ?>" alt="Modular Builder" style="width: 80px; height: auto; margin-bottom: 24px; animation: mdb-pulse 1.8s ease-in-out infinite;" />
					<h2 style="color: #f4f4f5; font-size: 18px; font-weight: 600; margin: 0 0 8px; letter-spacing: -0.01em;"><?php esc_html_e( 'Loading Modular Builder...', 'modular-builder' ); ?></h2>
					<p style="color: #a1a1aa; font-size: 13px; margin: 0;"><?php echo esc_html( $post_title ); ?></p>
					<style>
						@keyframes mdb-pulse {
							0%, 100% { opacity: 1; transform: scale(1); }
							50% { opacity: 0.65; transform: scale(0.95); }
						}
					</style>
				</div>
			</div>
			<?php
			return;
		}

		?>
		<div class="wrap" style="max-width: 960px; margin: 30px auto; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, sans-serif;">
			<div style="background: #ffffff; border: 1px solid #d2d2d7; border-radius: 12px; padding: 28px 32px; box-shadow: 0 4px 14px rgba(0,0,0,0.06);">
				
				<!-- Header -->
				<div style="display: flex; align-items: center; justify-content: space-between; border-bottom: 1px solid #e5e5ea; padding-bottom: 18px; margin-bottom: 22px;">
					<div style="display: flex; align-items: center; gap: 12px;">
						<div style="background: #2D6CDF; color: #ffffff; width: 40px; height: 40px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-weight: 700; font-size: 20px;">
							M
						</div>
						<div>
							<h1 style="margin: 0; font-size: 20px; font-weight: 700; color: #1d1d1f; line-height: 1.2;">Modular Builder</h1>
							<p style="margin: 3px 0 0; color: #86868b; font-size: 13px;"><?php esc_html_e( 'Visual Editor Shell', 'modular-builder' ); ?></p>
						</div>
					</div>
					<span style="background: #eef2ff; color: #2D6CDF; border: 1px solid #c7d2fe; font-size: 12px; font-weight: 600; padding: 5px 12px; border-radius: 20px;">
						<?php esc_html_e( 'Editor under construction (arrives in Step 4)', 'modular-builder' ); ?>
					</span>
				</div>

				<!-- Construction Banner -->
				<div style="background: #fffbeb; border-left: 4px solid #f59e0b; padding: 14px 18px; border-radius: 6px; margin-bottom: 24px;">
					<h3 style="margin: 0 0 4px; color: #92400e; font-size: 14px; font-weight: 600;">
						<?php esc_html_e( 'Interactive Editor Shell Arrives in Step 4', 'modular-builder' ); ?>
					</h3>
					<p style="margin: 0; color: #78350f; font-size: 13px; line-height: 1.5;">
						<?php esc_html_e( 'The full-screen React editor (canvas iframe, left rail, inspector, device switch, and Liquid Glass UI) is built in Step 4. Currently, the backend storage engine, style compilers, schema validator, and frontend renderer are fully functional.', 'modular-builder' ); ?>
					</p>
				</div>

				<!-- Post Information Card -->
				<div style="background: #fbfbfd; border: 1px solid #e5e5ea; border-radius: 8px; padding: 18px 20px; margin-bottom: 24px;">
					<h3 style="margin: 0 0 14px; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #86868b; font-weight: 600;">
						<?php esc_html_e( 'Post Information', 'modular-builder' ); ?>
					</h3>
					<div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 14px; font-size: 13px;">
						<div>
							<span style="color: #6e6e73; display: block; font-size: 12px;"><?php esc_html_e( 'Title', 'modular-builder' ); ?></span>
							<strong style="color: #1d1d1f; font-size: 14px;"><?php echo esc_html( $post_title ); ?></strong>
						</div>
						<div>
							<span style="color: #6e6e73; display: block; font-size: 12px;"><?php esc_html_e( 'Post ID', 'modular-builder' ); ?></span>
							<strong style="color: #1d1d1f; font-size: 14px;">#<?php echo (int) $post_id; ?></strong>
						</div>
						<div>
							<span style="color: #6e6e73; display: block; font-size: 12px;"><?php esc_html_e( 'Post Type', 'modular-builder' ); ?></span>
							<strong style="color: #1d1d1f; font-size: 14px;"><?php echo esc_html( (string) $post->post_type ); ?></strong>
						</div>
						<div>
							<span style="color: #6e6e73; display: block; font-size: 12px;"><?php esc_html_e( 'Builder Enabled', 'modular-builder' ); ?></span>
							<?php if ( $enabled ) : ?>
								<span style="display: inline-block; background: #e6f7ed; color: #15803d; font-weight: 600; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-top: 2px;">
									<?php esc_html_e( 'Yes (Active)', 'modular-builder' ); ?>
								</span>
							<?php else : ?>
								<span style="display: inline-block; background: #f4f4f5; color: #71717a; font-weight: 600; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-top: 2px;">
									<?php esc_html_e( 'No (Disabled)', 'modular-builder' ); ?>
								</span>
							<?php endif; ?>
						</div>
						<div>
							<span style="color: #6e6e73; display: block; font-size: 12px;"><?php esc_html_e( 'Document Status', 'modular-builder' ); ?></span>
							<?php if ( $validation_passed ) : ?>
								<span style="display: inline-block; background: #e6f7ed; color: #15803d; font-weight: 600; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-top: 2px;">
									<?php echo esc_html( $validation_status ); ?>
								</span>
							<?php elseif ( null !== $doc_array ) : ?>
								<span style="display: inline-block; background: #fee2e2; color: #b91c1c; font-weight: 600; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-top: 2px;">
									<?php echo esc_html( $validation_status ); ?>
								</span>
							<?php else : ?>
								<span style="display: inline-block; background: #f4f4f5; color: #71717a; font-weight: 600; padding: 2px 8px; border-radius: 4px; font-size: 12px; margin-top: 2px;">
									<?php esc_html_e( 'No document', 'modular-builder' ); ?>
								</span>
							<?php endif; ?>
						</div>
					</div>
				</div>

				<!-- Document JSON Viewer -->
				<div style="margin-bottom: 24px;">
					<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 8px;">
						<h3 style="margin: 0; font-size: 12px; text-transform: uppercase; letter-spacing: 0.5px; color: #86868b; font-weight: 600;">
							<?php esc_html_e( 'Document JSON (_modular_builder_document)', 'modular-builder' ); ?>
						</h3>
						<?php if ( '' !== $validation_error ) : ?>
							<span style="color: #b91c1c; font-size: 12px; font-weight: 500;">
								<?php echo esc_html( $validation_error ); ?>
							</span>
						<?php endif; ?>
					</div>

					<?php if ( '' !== $pretty_json ) : ?>
						<pre style="background: #18181b; color: #f4f4f5; padding: 18px 20px; border-radius: 8px; font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace; font-size: 12px; line-height: 1.5; max-height: 380px; overflow: auto; border: 1px solid #27272a; margin: 0;"><code><?php echo esc_html( $pretty_json ); ?></code></pre>
					<?php else : ?>
						<div style="background: #fbfbfd; border: 1px dashed #d2d2d7; border-radius: 8px; padding: 24px; text-align: center; color: #86868b; font-size: 13px;">
							<p style="margin: 0 0 8px;"><?php esc_html_e( 'No Modular Builder document JSON exists for this post yet.', 'modular-builder' ); ?></p>
							<p style="margin: 0;">
								<?php esc_html_e( 'You can generate a test page using the "Create demo page" tool on the', 'modular-builder' ); ?>
								<a href="<?php echo esc_url( $settings_url ); ?>" style="color: #2D6CDF; font-weight: 500; text-decoration: none;">
									<?php esc_html_e( 'Settings page', 'modular-builder' ); ?> &rarr;
								</a>
							</p>
						</div>
					<?php endif; ?>
				</div>

				<!-- Navigation Actions -->
				<div style="display: flex; gap: 12px; border-top: 1px solid #e5e5ea; padding-top: 18px; align-items: center; flex-wrap: wrap;">
					<?php if ( $frontend_url ) : ?>
						<a href="<?php echo esc_url( $frontend_url ); ?>" class="button button-primary" target="_blank" rel="noopener noreferrer" style="background: #2D6CDF; border-color: #2D6CDF;">
							<?php esc_html_e( 'View on Frontend', 'modular-builder' ); ?> &#8599;
						</a>
					<?php endif; ?>
					<?php if ( $edit_url ) : ?>
						<a href="<?php echo esc_url( $edit_url ); ?>" class="button">
							<?php esc_html_e( 'Edit in WordPress Editor', 'modular-builder' ); ?>
						</a>
					<?php endif; ?>
					<a href="<?php echo esc_url( $settings_url ); ?>" class="button">
						<?php esc_html_e( 'Modular Builder Settings', 'modular-builder' ); ?>
					</a>
				</div>

			</div>
		</div>
		<?php
	}
}
