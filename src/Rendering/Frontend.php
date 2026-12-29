<?php
/**
 * Frontend content renderer for Modular Builder.
 *
 * @package ModularBuilder\Rendering
 */

declare( strict_types=1 );

namespace ModularBuilder\Rendering;

use Exception;
use ModularBuilder\Document\Validator;
use ModularBuilder\Security\PreviewToken;
use ModularBuilder\Styles\CssFileManager;
use ModularBuilder\Styles\StyleCompiler;
use ModularBuilder\Widgets\WidgetRegistry;

/**
 * Class Frontend.
 */
class Frontend {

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
	 * CSS file manager.
	 *
	 * @var CssFileManager
	 */
	private CssFileManager $css_file_manager;

	/**
	 * Standard frontend renderer instance.
	 *
	 * @var Renderer
	 */
	private Renderer $renderer;

	/**
	 * Editor preview renderer instance.
	 *
	 * @var Renderer
	 */
	private Renderer $preview_renderer;

	/**
	 * Frontend constructor.
	 *
	 * @param Validator           $validator          Document validator.
	 * @param StyleCompiler       $style_compiler      Style compiler.
	 * @param WidgetRegistry      $widget_registry    Widget registry.
	 * @param CssFileManager|null $css_file_manager   CSS file manager.
	 */
	public function __construct(
		Validator $validator,
		StyleCompiler $style_compiler,
		WidgetRegistry $widget_registry,
		?CssFileManager $css_file_manager = null
	) {
		$this->validator        = $validator;
		$this->style_compiler   = $style_compiler;
		$this->css_file_manager = $css_file_manager ?? new CssFileManager();
		$this->renderer         = new Renderer( $widget_registry, false );
		$this->preview_renderer = new Renderer( $widget_registry, true );
	}

	/**
	 * Register frontend hooks.
	 */
	public function register(): void {
		add_filter( 'the_content', array( $this, 'filter_content' ), 99 );
		add_filter( 'template_include', array( $this, 'filter_template' ), 99 );
		add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_post_styles' ) );
		add_action( 'template_redirect', array( $this, 'handle_preview_mode' ) );
		add_action( 'wp_head', array( $this, 'inject_preview_styles' ), 0 );
	}

	/**
	 * Suppress WordPress admin bar and handle headers in preview mode.
	 */
	public function handle_preview_mode(): void {
		$post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
		if ( ! $post_id ) {
			return;
		}

		if ( PreviewToken::is_valid_preview_request( $post_id ) ) {
			if ( function_exists( 'show_admin_bar' ) ) {
				show_admin_bar( false );
			}
			if ( function_exists( 'nocache_headers' ) ) {
				nocache_headers();
			}
		}
	}

	/**
	 * Inject defensive CSS in preview mode to hide admin bar completely.
	 */
	public function inject_preview_styles(): void {
		$post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
		if ( ! $post_id ) {
			return;
		}

		if ( PreviewToken::is_valid_preview_request( $post_id ) ) {
			echo '<style id="mdb-preview-adminbar-override">html { margin-top: 0 !important; } #wpadminbar { display: none !important; }</style>';
		}
	}

	/**
	 * Enqueue compiled post stylesheet if it exists on disk.
	 */
	public function enqueue_post_styles(): void {
		$post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
		if ( ! $post_id ) {
			return;
		}

		$is_enabled = get_post_meta( $post_id, '_modular_builder_enabled', true );
		if ( ! $is_enabled ) {
			return;
		}

		$is_preview = PreviewToken::is_valid_preview_request( $post_id );
		if ( $is_preview ) {
			$runtime_path = defined( 'MODULAR_BUILDER_PLUGIN_DIR' )
				? MODULAR_BUILDER_PLUGIN_DIR . 'build/runtime.js'
				: dirname( __DIR__, 2 ) . '/build/runtime.js';
			if ( file_exists( $runtime_path ) && function_exists( 'wp_enqueue_script' ) ) {
				$runtime_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
					? MODULAR_BUILDER_PLUGIN_URL . 'build/runtime.js'
					: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( 'build/runtime.js', MODULAR_BUILDER_PLUGIN_FILE ) : '' );
				if ( '' !== $runtime_url ) {
					wp_enqueue_script(
						'modular-builder-runtime',
						$runtime_url,
						array(),
						(string) filemtime( $runtime_path ),
						true
					);
				}
			}
			return;
		}

		$css_url = $this->css_file_manager->get_post_css_url( $post_id );
		$version = (string) get_post_meta( $post_id, '_modular_builder_css_hash', true );
		if ( null !== $css_url && function_exists( 'wp_enqueue_style' ) ) {
			wp_enqueue_style(
				'mdb-post-' . $post_id,
				$css_url,
				array(),
				'' !== $version ? $version : '1.0.0'
			);
		}
	}

	/**
	 * Filter post template to serve Canvas template when requested.
	 *
	 * @param string $template Path to current template file.
	 * @return string
	 */
	public function filter_template( string $template ): string {
		$post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
		if ( ! $post_id ) {
			return $template;
		}

		$is_enabled = get_post_meta( $post_id, '_modular_builder_enabled', true );
		$is_preview = PreviewToken::is_valid_preview_request( $post_id );

		if ( ! $is_enabled && ! $is_preview ) {
			return $template;
		}

		$keep_theme = (bool) get_post_meta( $post_id, '_modular_builder_keep_theme_chrome', true );
		if ( $keep_theme ) {
			return $template;
		}

		$canvas_path = defined( 'MODULAR_BUILDER_PLUGIN_DIR' )
			? MODULAR_BUILDER_PLUGIN_DIR . 'src/Templates/canvas.php'
			: dirname( __DIR__, 2 ) . '/src/Templates/canvas.php';

		if ( file_exists( $canvas_path ) ) {
			return $canvas_path;
		}

		return $template;
	}

	/**
	 * Filter post content and replace with Modular Builder rendered output if enabled.
	 *
	 * @param string $content Default post content.
	 * @return string
	 */
	public function filter_content( string $content ): string {
		$post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
		if ( ! $post_id ) {
			return $content;
		}

		$is_enabled = get_post_meta( $post_id, '_modular_builder_enabled', true );
		$is_preview = PreviewToken::is_valid_preview_request( $post_id );

		if ( ! $is_enabled && ! $is_preview ) {
			return $content;
		}

		$raw_doc = get_post_meta( $post_id, '_modular_builder_document', true );
		if ( empty( $raw_doc ) ) {
			if ( $is_preview ) {
				return $this->render_empty_canvas( $post_id );
			}
			return $content;
		}

		try {
			if ( $is_preview && function_exists( 'nocache_headers' ) ) {
				nocache_headers();
			}

			$active_renderer = $is_preview ? $this->preview_renderer : $this->renderer;
			$document        = $this->validator->validate( $raw_doc );
			$root_node       = $document->get_root_node();

			if ( $is_preview && ( null === $root_node || empty( $root_node->get_children() ) ) ) {
				return $this->render_empty_canvas( $post_id );
			}

			$html         = $active_renderer->render( $document );
			$compiled_css = $this->style_compiler->compile_document( $document );

			$output = '';
			if ( '' !== trim( $compiled_css ) ) {
				$css_url = $this->css_file_manager->get_post_css_url( $post_id );
				// If CSS file is missing on disk or in editor preview mode, inject inline stylesheet fallback.
				if ( null === $css_url || $is_preview ) {
					$output .= sprintf(
						'<style id="mdb-styles-%d">%s</style>',
						(int) $post_id,
						$compiled_css
					);
				}
			}

			$output .= sprintf(
				'<div class="mdb-canvas mdb-canvas-%d">%s</div>',
				(int) $post_id,
				$html
			);

			return $output;
		} catch ( Exception $e ) {
			if ( $is_preview ) {
				return $this->render_empty_canvas( $post_id );
			}
			// On corrupted document, fallback safely to default content.
			return $content;
		}
	}

	/**
	 * Render empty canvas drop zone state for preview mode.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	private function render_empty_canvas( int $post_id ): string {
		return sprintf(
			'<div class="mdb-canvas mdb-canvas-%d" data-mdb-empty="true">' .
			'<div class="mdb-empty-state" style="display:flex;flex-direction:column;align-items:center;justify-content:center;min-height:360px;margin:40px auto;max-width:600px;padding:48px 24px;border:2px dashed rgba(45,108,223,0.35);border-radius:16px;text-align:center;background:rgba(45,108,223,0.02);">' .
			'<div style="width:54px;height:54px;border-radius:14px;background:rgba(45,108,223,0.12);display:flex;align-items:center;justify-content:center;margin-bottom:16px;color:#2D6CDF;">' .
			'<svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"></path><polyline points="3.27 6.96 12 12.01 20.73 6.96"></polyline><line x1="12" y1="22.08" x2="12" y2="12"></line></svg>' .
			'</div>' .
			'<h3 style="margin:0 0 8px;font-size:18px;font-weight:600;color:#1d1d1f;font-family:-apple-system,BlinkMacSystemFont,sans-serif;">Add your first element</h3>' .
			'<p style="margin:0 0 20px;font-size:13px;color:#6e6e73;max-width:380px;line-height:1.5;font-family:-apple-system,BlinkMacSystemFont,sans-serif;">Click a quick element below or drag widgets from the Elements panel to begin crafting your layout.</p>' .
			'<div style="display:flex;gap:10px;">' .
			'<button type="button" class="mdb-quick-add" data-add="container" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;font-size:13px;font-weight:500;border-radius:8px;border:1px solid #2D6CDF;background:#2D6CDF;color:#ffffff;cursor:pointer;">+ Container</button>' .
			'<button type="button" class="mdb-quick-add" data-add="heading" style="display:inline-flex;align-items:center;gap:6px;padding:8px 16px;font-size:13px;font-weight:500;border-radius:8px;border:1px solid rgba(0,0,0,0.15);background:#ffffff;color:#1d1d1f;cursor:pointer;">+ Heading</button>' .
			'</div>' .
			'</div>' .
			'</div>',
			(int) $post_id
		);
	}
}
