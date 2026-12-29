<?php
/**
 * Admin integration for Modular Builder.
 *
 * @package ModularBuilder\Admin
 */

declare( strict_types=1 );

namespace ModularBuilder\Admin;

use ModularBuilder\Core\Capabilities;
use WP_Admin_Bar;
use WP_Post;

/**
 * Class AdminManager.
 */
class AdminManager {

	/**
	 * Register admin hooks.
	 */
	public function register(): void {
		add_filter( 'page_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_filter( 'post_row_actions', array( $this, 'add_row_action' ), 10, 2 );
		add_action( 'edit_form_after_title', array( $this, 'render_edit_screen_button' ) );
		add_action( 'admin_bar_menu', array( $this, 'add_admin_bar_node' ), 100 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_block_editor_assets' ) );
	}

	/**
	 * Add "Edit with Modular Builder" row action to enabled post types.
	 *
	 * @param array<string, string> $actions Row actions map.
	 * @param WP_Post               $post    Current post object.
	 * @return array<string, string>
	 */
	public function add_row_action( array $actions, WP_Post $post ): array {
		if ( ! $this->is_post_type_enabled( $post->post_type ) ) {
			return $actions;
		}

		if ( ! Capabilities::can_edit( $post->ID ) ) {
			return $actions;
		}

		$url = $this->get_editor_url( $post->ID );

		$actions['modular_builder'] = sprintf(
			'<a href="%s" aria-label="%s" style="color:#2D6CDF;font-weight:600;">%s</a>',
			esc_url( $url ),
			esc_attr__( 'Edit with Modular Builder', 'modular-builder' ),
			esc_html__( 'Edit with Modular Builder', 'modular-builder' )
		);

		return $actions;
	}

	/**
	 * Render button on post edit screen (Classic Editor).
	 *
	 * @param WP_Post $post Current post.
	 */
	public function render_edit_screen_button( WP_Post $post ): void {
		if ( ! $this->is_post_type_enabled( $post->post_type ) ) {
			return;
		}

		if ( ! Capabilities::can_edit( $post->ID ) ) {
			return;
		}

		$url        = $this->get_editor_url( $post->ID );
		$plugin_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
			? MODULAR_BUILDER_PLUGIN_URL
			: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( '/', MODULAR_BUILDER_PLUGIN_FILE ) : '' );

		printf(
			'<div class="modular-builder-edit-button-wrap" style="margin: 15px 0 12px 0;">
				<a href="%s" class="button button-primary button-hero" style="background-color: #2D6CDF; border-color: #2460C8; display: inline-flex; align-items: center; gap: 8px;">
					<img src="%s" alt="" style="width: 18px; height: 18px; object-fit: contain;" />
					%s
				</a>
			</div>',
			esc_url( $url ),
			esc_url( $plugin_url . 'branding/icon-admin-20x20.png' ),
			esc_html__( 'Edit with Modular Builder', 'modular-builder' )
		);
	}

	/**
	 * Enqueue Gutenberg block editor integration assets.
	 */
	public function enqueue_block_editor_assets(): void {
		$post_id = 0;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( isset( $_GET['post'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$post_id = (int) $_GET['post'];
		} elseif ( function_exists( 'get_the_ID' ) && get_the_ID() ) {
			$post_id = (int) get_the_ID();
		}

		if ( ! $post_id ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		if ( ! $this->is_post_type_enabled( $post->post_type ) || ! Capabilities::can_edit( $post->ID ) ) {
			return;
		}

		$plugin_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
			? MODULAR_BUILDER_PLUGIN_URL
			: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( '/', MODULAR_BUILDER_PLUGIN_FILE ) : '' );

		$js_path = defined( 'MODULAR_BUILDER_PLUGIN_DIR' )
			? MODULAR_BUILDER_PLUGIN_DIR . 'build/gutenberg.js'
			: dirname( __DIR__, 2 ) . '/build/gutenberg.js';

		$js_ver = file_exists( $js_path ) ? (string) filemtime( $js_path ) : '1.0.0';

		wp_enqueue_script(
			'modular-builder-gutenberg',
			$plugin_url . 'build/gutenberg.js',
			array( 'wp-plugins', 'wp-edit-post', 'wp-element', 'wp-components', 'wp-i18n' ),
			$js_ver,
			true
		);

		$has_doc = (bool) get_post_meta( $post->ID, '_modular_builder_document', true );

		$config = array(
			'editorUrl'   => $this->get_editor_url( $post->ID ),
			'hasDocument' => $has_doc,
			'logoUrl'     => $plugin_url . 'branding/logo-brand.png',
			'iconUrl'     => $plugin_url . 'branding/icon-32x32.png',
			'postTitle'   => ! empty( $post->post_title ) ? $post->post_title : '',
		);

		wp_localize_script( 'modular-builder-gutenberg', 'modularBuilderGutenberg', $config );
	}

	/**
	 * Add "Edit with Modular Builder" node to the WordPress admin bar.
	 *
	 * @param WP_Admin_Bar $wp_admin_bar WP Admin Bar instance.
	 */
	public function add_admin_bar_node( WP_Admin_Bar $wp_admin_bar ): void {
		$post_id = 0;

		if ( function_exists( 'is_singular' ) && is_singular() ) {
			$post_id = function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0;
		} elseif ( function_exists( 'is_admin' ) && is_admin() ) {
			$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
			if ( $screen && 'post' === $screen->base && isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
				$post_id = (int) $_GET['post']; // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			}
		}

		if ( ! $post_id ) {
			return;
		}

		$post = get_post( $post_id );
		if ( ! $post instanceof WP_Post ) {
			return;
		}

		if ( ! $this->is_post_type_enabled( $post->post_type ) || ! Capabilities::can_edit( $post_id ) ) {
			return;
		}

		$plugin_url = defined( 'MODULAR_BUILDER_PLUGIN_URL' )
			? MODULAR_BUILDER_PLUGIN_URL
			: ( defined( 'MODULAR_BUILDER_PLUGIN_FILE' ) ? plugins_url( '/', MODULAR_BUILDER_PLUGIN_FILE ) : '' );

		$icon_url = $plugin_url . 'branding/icon-admin-20x20.png';

		$wp_admin_bar->add_node(
			array(
				'id'    => 'modular_builder_edit',
				'title' => sprintf(
					'<span class="ab-icon" style="display:inline-flex;align-items:center;margin-top:2px;"><img src="%s" alt="" style="width:16px;height:16px;object-fit:contain;vertical-align:middle;filter:brightness(0) invert(1);" /></span><span class="ab-label" style="margin-left:4px;">%s</span>',
					esc_url( $icon_url ),
					esc_html__( 'Edit with Modular Builder', 'modular-builder' )
				),
				'href'  => $this->get_editor_url( $post_id ),
				'meta'  => array(
					'class' => 'modular-builder-admin-bar-link',
				),
			)
		);
	}

	/**
	 * Check if a post type is enabled for Modular Builder.
	 *
	 * @param string $post_type Post type slug.
	 * @return bool
	 */
	public function is_post_type_enabled( string $post_type ): bool {
		$enabled_types = get_option( 'modular_builder_enabled_post_types', array( 'page' ) );
		if ( ! is_array( $enabled_types ) ) {
			$enabled_types = array( 'page' );
		}

		return in_array( $post_type, $enabled_types, true );
	}

	/**
	 * Get the editor URL for a post.
	 *
	 * @param int $post_id Post ID.
	 * @return string
	 */
	public function get_editor_url( int $post_id ): string {
		return add_query_arg(
			array(
				'page' => 'modular-builder',
				'post' => $post_id,
			),
			admin_url( 'admin.php' )
		);
	}
}
