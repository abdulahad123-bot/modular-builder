<?php
/**
 * Main plugin class for Modular Builder.
 *
 * @package ModularBuilder\Core
 */

declare( strict_types=1 );

namespace ModularBuilder\Core;

use ModularBuilder\Admin\AdminManager;
use ModularBuilder\Admin\EditorMount;
use ModularBuilder\Admin\SettingsPage;
use ModularBuilder\Rest\RestController;
use ModularBuilder\Document\Validator;
use ModularBuilder\Rendering\Frontend;
use ModularBuilder\Rendering\Renderer;
use ModularBuilder\Styles\StyleCompiler;
use ModularBuilder\Widgets\WidgetRegistry;

/**
 * Class Plugin.
 *
 * Singleton coordinating all Modular Builder subsystems.
 */
class Plugin {

	/**
	 * Singleton instance.
	 *
	 * @var Plugin|null
	 */
	private static ?Plugin $instance = null;

	/**
	 * Capabilities instance.
	 *
	 * @var Capabilities
	 */
	private Capabilities $capabilities;

	/**
	 * Widget registry instance.
	 *
	 * @var WidgetRegistry
	 */
	private WidgetRegistry $widget_registry;

	/**
	 * Document validator instance.
	 *
	 * @var Validator
	 */
	private Validator $validator;

	/**
	 * Style compiler instance.
	 *
	 * @var StyleCompiler
	 */
	private StyleCompiler $style_compiler;

	/**
	 * Renderer instance.
	 *
	 * @var Renderer
	 */
	private Renderer $renderer;

	/**
	 * Frontend content filter instance.
	 *
	 * @var Frontend
	 */
	private Frontend $frontend;

	/**
	 * Admin manager instance.
	 *
	 * @var AdminManager
	 */
	private AdminManager $admin_manager;

	/**
	 * Editor mount instance.
	 *
	 * @var EditorMount
	 */
	private EditorMount $editor_mount;

	/**
	 * Settings page instance.
	 *
	 * @var SettingsPage
	 */
	private SettingsPage $settings_page;

	/**
	 * REST API controller instance.
	 *
	 * @var RestController
	 */
	private RestController $rest_controller;

	/**
	 * Private constructor.
	 */
	private function __construct() {
		$this->capabilities    = new Capabilities();
		$this->widget_registry = new WidgetRegistry();
		$this->validator       = new Validator( $this->widget_registry );
		$this->style_compiler  = new StyleCompiler();
		$this->renderer        = new Renderer( $this->widget_registry, false );
		$this->frontend        = new Frontend( $this->validator, $this->style_compiler, $this->widget_registry );
		$this->admin_manager   = new AdminManager();
		$this->editor_mount    = new EditorMount();
		$this->settings_page   = new SettingsPage();
		$this->rest_controller = new RestController( $this->validator, $this->style_compiler, null, null, null, null, null, null, null, $this->widget_registry );
	}

	/**
	 * Get singleton instance.
	 *
	 * @return Plugin
	 */
	public static function instance(): Plugin {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Boot all plugin subsystems.
	 */
	public function boot(): void {
		$this->widget_registry->init();
		$this->capabilities->register();
		$this->frontend->register();
		$this->admin_manager->register();
		$this->rest_controller->register();

		if ( is_admin() ) {
			$this->editor_mount->register();
			$this->settings_page->register();
			add_action( 'admin_init', array( $this, 'maybe_self_heal' ) );
		}
	}

	/**
	 * Run self-healing upgrade check on admin_init.
	 *
	 * Guarantees capabilities, options, and tables are initialized even if
	 * plugin files were copied or replaced without running an activation hook.
	 */
	public function maybe_self_heal(): void {
		$installed_ver = get_option( 'modular_builder_version', '' );
		$needs_upgrade = ( MODULAR_BUILDER_VERSION !== $installed_ver );

		$admin_role   = function_exists( 'get_role' ) ? get_role( 'administrator' ) : null;
		$missing_caps = ( $admin_role && ! $admin_role->has_cap( Capabilities::CAP_EDIT ) );

		if ( $needs_upgrade || $missing_caps ) {
			Activator::activate();
		}
	}

	/**
	 * Get capabilities manager.
	 *
	 * @return Capabilities
	 */
	public function get_capabilities(): Capabilities {
		return $this->capabilities;
	}

	/**
	 * Get widget registry.
	 *
	 * @return WidgetRegistry
	 */
	public function get_widget_registry(): WidgetRegistry {
		return $this->widget_registry;
	}

	/**
	 * Get document validator.
	 *
	 * @return Validator
	 */
	public function get_validator(): Validator {
		return $this->validator;
	}

	/**
	 * Get style compiler.
	 *
	 * @return StyleCompiler
	 */
	public function get_style_compiler(): StyleCompiler {
		return $this->style_compiler;
	}

	/**
	 * Get renderer.
	 *
	 * @return Renderer
	 */
	public function get_renderer(): Renderer {
		return $this->renderer;
	}
}
