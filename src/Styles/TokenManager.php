<?php
/**
 * Design tokens manager for Modular Builder.
 *
 * @package ModularBuilder\Styles
 */

declare( strict_types=1 );

namespace ModularBuilder\Styles;

/**
 * Class TokenManager.
 *
 * Generates CSS custom properties for global design tokens (--mdb-*).
 */
class TokenManager {

	public const OPTION_KEY = '_modular_builder_tokens';

	/**
	 * Default system tokens.
	 *
	 * @var array<string, array<array-key, string>>
	 */
	public const DEFAULT_TOKENS = array(
		'color'      => array(
			'primary'        => '#2D6CDF',
			'primary-hover'  => '#2460C8',
			'surface'        => '#ffffff',
			'surface-subtle' => '#f5f5f7',
			'text'           => '#1d1d1f',
			'text-subtle'    => '#86868b',
			'border'         => '#d2d2d7',
			'accent'         => '#2D6CDF',
		),
		'space'      => array(
			'1'  => '4px',
			'2'  => '8px',
			'3'  => '12px',
			'4'  => '16px',
			'5'  => '20px',
			'6'  => '24px',
			'8'  => '32px',
			'10' => '40px',
			'12' => '48px',
			'16' => '64px',
		),
		'radius'     => array(
			'xs'   => '4px',
			'sm'   => '6px',
			'md'   => '8px',
			'lg'   => '12px',
			'xl'   => '16px',
			'full' => '9999px',
		),
		'shadow'     => array(
			'sm' => '0 1px 2px rgba(0, 0, 0, 0.05)',
			'md' => '0 4px 6px -1px rgba(0, 0, 0, 0.1)',
			'lg' => '0 10px 15px -3px rgba(0, 0, 0, 0.1)',
		),
		'font'       => array(
			'sans' => '-apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif',
			'mono' => 'ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace',
		),
		'breakpoint' => array(
			'tablet' => '1024px',
			'mobile' => '767px',
		),
	);

	/**
	 * Compile tokens into a CSS :root block.
	 *
	 * @param array<string, array<array-key, string>> $custom_tokens Optional token overrides.
	 * @return string
	 */
	public function compile_tokens( array $custom_tokens = array() ): string {
		$merged = self::DEFAULT_TOKENS;

		foreach ( $custom_tokens as $group => $tokens ) {
			if ( isset( $merged[ $group ] ) && is_array( $tokens ) ) {
				$merged[ $group ] = array_merge( $merged[ $group ], $tokens );
			} elseif ( is_array( $tokens ) ) {
				$merged[ $group ] = $tokens;
			}
		}

		$declarations = array();
		foreach ( $merged as $group => $tokens ) {
			foreach ( $tokens as $key => $value ) {
				$sanitized = PropertyWhitelist::sanitize_value( 'token', $value );
				if ( null !== $sanitized ) {
					$var_name       = sprintf( '--mdb-%s-%s', sanitize_html_class( $group ), sanitize_html_class( (string) $key ) );
					$declarations[] = sprintf( '  %s: %s;', $var_name, $sanitized );
				}
			}
		}

		if ( empty( $declarations ) ) {
			return '';
		}

		return ":root {\n" . implode( "\n", $declarations ) . "\n}";
	}
}
