<?php
/**
 * Widget registry for Modular Builder.
 *
 * @package ModularBuilder\Widgets
 */

declare( strict_types=1 );

namespace ModularBuilder\Widgets;

/**
 * Class WidgetRegistry.
 */
class WidgetRegistry {

	/**
	 * Registered widgets map.
	 *
	 * @var array<string, WidgetInterface>
	 */
	private array $widgets = array();

	/**
	 * Whether defaults have been registered.
	 *
	 * @var bool
	 */
	private bool $initialized = false;

	/**
	 * Initialize registry and register built-in widgets.
	 */
	public function init(): void {
		if ( $this->initialized ) {
			return;
		}

		$this->register( new ContainerWidget() );
		$this->register( new HeadingWidget() );

		$this->initialized = true;

		if ( function_exists( 'do_action' ) ) {
			/**
			 * Hook for third-party widget registration.
			 *
			 * @param WidgetRegistry $this Registry instance.
			 */
			do_action( 'modular_builder/widgets/register', $this );
		}
	}

	/**
	 * Register a widget.
	 *
	 * @param WidgetInterface $widget Widget instance.
	 */
	public function register( WidgetInterface $widget ): void {
		$this->widgets[ $widget->get_name() ] = $widget;
	}

	/**
	 * Get widget by name.
	 *
	 * @param string $name Widget slug.
	 * @return WidgetInterface|null
	 */
	public function get_widget( string $name ): ?WidgetInterface {
		return $this->widgets[ $name ] ?? null;
	}

	/**
	 * Check if a widget is registered.
	 *
	 * @param string $name Widget slug.
	 * @return bool
	 */
	public function has_widget( string $name ): bool {
		return isset( $this->widgets[ $name ] );
	}

	/**
	 * Get all registered widgets.
	 *
	 * @return array<string, WidgetInterface>
	 */
	public function get_all(): array {
		return $this->widgets;
	}
}
