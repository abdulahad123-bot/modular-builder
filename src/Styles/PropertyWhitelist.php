<?php
/**
 * CSS property whitelist and sanitization.
 *
 * @package ModularBuilder\Styles
 */

declare( strict_types=1 );

namespace ModularBuilder\Styles;

/**
 * Class PropertyWhitelist.
 */
class PropertyWhitelist {

	/**
	 * Whitelisted properties mapping CamelCase to kebab-case.
	 *
	 * @var array<string, string>
	 */
	public const ALLOWED_PROPERTIES = array(
		// Typography.
		'fontFamily'              => 'font-family',
		'fontSize'                => 'font-size',
		'fontWeight'              => 'font-weight',
		'fontStyle'               => 'font-style',
		'lineHeight'              => 'line-height',
		'letterSpacing'           => 'letter-spacing',
		'textAlign'               => 'text-align',
		'textDecoration'          => 'text-decoration',
		'textTransform'           => 'text-transform',

		// Color.
		'color'                   => 'color',

		// Background.
		'backgroundColor'         => 'background-color',
		'backgroundImage'         => 'background-image',
		'backgroundSize'          => 'background-size',
		'backgroundPosition'      => 'background-position',
		'backgroundRepeat'        => 'background-repeat',

		// Border.
		'borderWidth'             => 'border-width',
		'borderStyle'             => 'border-style',
		'borderColor'             => 'border-color',
		'borderRadius'            => 'border-radius',
		'borderTopWidth'          => 'border-top-width',
		'borderRightWidth'        => 'border-right-width',
		'borderBottomWidth'       => 'border-bottom-width',
		'borderLeftWidth'         => 'border-left-width',
		'borderTopColor'          => 'border-top-color',
		'borderRightColor'        => 'border-right-color',
		'borderBottomColor'       => 'border-bottom-color',
		'borderLeftColor'         => 'border-left-color',
		'borderTopStyle'          => 'border-top-style',
		'borderRightStyle'        => 'border-right-style',
		'borderBottomStyle'       => 'border-bottom-style',
		'borderLeftStyle'         => 'border-left-style',
		'borderTopLeftRadius'     => 'border-top-left-radius',
		'borderTopRightRadius'    => 'border-top-right-radius',
		'borderBottomRightRadius' => 'border-bottom-right-radius',
		'borderBottomLeftRadius'  => 'border-bottom-left-radius',

		// Shadow.
		'boxShadow'               => 'box-shadow',
		'textShadow'              => 'text-shadow',

		// Spacing.
		'padding'                 => 'padding',
		'paddingTop'              => 'padding-top',
		'paddingRight'            => 'padding-right',
		'paddingBottom'           => 'padding-bottom',
		'paddingLeft'             => 'padding-left',
		'margin'                  => 'margin',
		'marginTop'               => 'margin-top',
		'marginRight'             => 'margin-right',
		'marginBottom'            => 'margin-bottom',
		'marginLeft'              => 'margin-left',
		'gap'                     => 'gap',
		'rowGap'                  => 'row-gap',
		'columnGap'               => 'column-gap',

		// Sizing.
		'width'                   => 'width',
		'minWidth'                => 'min-width',
		'maxWidth'                => 'max-width',
		'height'                  => 'height',
		'minHeight'               => 'min-height',
		'maxHeight'               => 'max-height',
		'aspectRatio'             => 'aspect-ratio',

		// Layout.
		'display'                 => 'display',
		'flexDirection'           => 'flex-direction',
		'flexWrap'                => 'flex-wrap',
		'justifyContent'          => 'justify-content',
		'alignItems'              => 'align-items',
		'alignContent'            => 'align-content',
		'alignSelf'               => 'align-self',
		'order'                   => 'order',
		'flexGrow'                => 'flex-grow',
		'flexShrink'              => 'flex-shrink',
		'flexBasis'               => 'flex-basis',
		'overflow'                => 'overflow',
		'overflowX'               => 'overflow-x',
		'overflowY'               => 'overflow-y',

		// Position.
		'position'                => 'position',
		'top'                     => 'top',
		'right'                   => 'right',
		'bottom'                  => 'bottom',
		'left'                    => 'left',
		'zIndex'                  => 'z-index',

		// Effects.
		'opacity'                 => 'opacity',
		'transform'               => 'transform',
		'transition'              => 'transition',
		'cursor'                  => 'cursor',
		'filter'                  => 'filter',
		'backdropFilter'          => 'backdrop-filter',

		// Generated content.
		'content'                 => 'content',
	);

	/**
	 * Convert property name to kebab-case if valid.
	 *
	 * @param string $prop Property name (camelCase or kebab-case).
	 * @return string|null
	 */
	public static function normalize_property( string $prop ): ?string {
		if ( isset( self::ALLOWED_PROPERTIES[ $prop ] ) ) {
			return self::ALLOWED_PROPERTIES[ $prop ];
		}

		// Also check if already in kebab-case and in whitelist.
		$kebab_values = array_flip( self::ALLOWED_PROPERTIES );
		if ( isset( $kebab_values[ $prop ] ) ) {
			return $prop;
		}

		return null;
	}

	/**
	 * Sanitize and validate CSS property value.
	 *
	 * @param string $property Property name.
	 * @param mixed  $value    Raw value.
	 * @return string|null Null if value is invalid or dangerous.
	 */
	public static function sanitize_value( string $property, $value ): ?string {
		if ( ! is_scalar( $value ) ) {
			return null;
		}

		$val = trim( (string) $value );
		if ( '' === $val ) {
			return null;
		}

		// Reject dangerous patterns: javascript:, vbscript:, expression(), behavioral HTC, html tags.
		if ( preg_match( '/(javascript\s*:|vbscript\s*:|expression\s*\(|<|>|url\s*\(\s*["\']?\s*javascript)/i', $val ) ) {
			return null;
		}

		// Strip curly braces and semicolons that could break selector syntax.
		$val = str_replace( array( '{', '}', ';' ), '', $val );

		return $val;
	}
}
