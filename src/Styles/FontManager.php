<?php
/**
 * Font manager for Google Fonts and custom fonts.
 *
 * @package ModularBuilder\Styles
 */

declare( strict_types=1 );

namespace ModularBuilder\Styles;

/**
 * Class FontManager.
 *
 * Manages Google Fonts URL generation, custom font-face declarations,
 * and font asset enqueueing.
 */
class FontManager {

	public const OPTION_KEY = '_modular_builder_fonts';

	/**
	 * Build Google Fonts URL for requested families and weights.
	 *
	 * @param array<string, array<int, string>> $google_fonts Map of family name to array of weights.
	 * @param string                            $display      Font display strategy ('swap', 'auto', 'block', etc.).
	 * @return string Google fonts URL, or empty string if no valid fonts provided.
	 */
	public function build_google_fonts_url( array $google_fonts, string $display = 'swap' ): string {
		if ( empty( $google_fonts ) ) {
			return '';
		}

		$family_params = array();

		foreach ( $google_fonts as $family => $weights ) {
			$family_name = trim( (string) $family );
			if ( '' === $family_name ) {
				continue;
			}

			// Clean family name for URL (replace spaces with plus).
			$encoded_family = str_replace( ' ', '+', $family_name );

			// Filter weights to numeric strings (e.g. '400', '600', '700').
			$clean_weights = array();
			if ( is_array( $weights ) ) {
				foreach ( $weights as $w ) {
					$clean_w = preg_replace( '/[^0-9]/', '', (string) $w );
					if ( '' !== $clean_w ) {
						$clean_weights[] = $clean_w;
					}
				}
			}

			if ( empty( $clean_weights ) ) {
				$clean_weights = array( '400' );
			}

			sort( $clean_weights, SORT_NUMERIC );
			$unique_weights = array_unique( $clean_weights );

			$family_params[] = sprintf(
				'family=%s:wght@%s',
				$encoded_family,
				implode( ';', $unique_weights )
			);
		}

		if ( empty( $family_params ) ) {
			return '';
		}

		$valid_displays = array( 'swap', 'auto', 'block', 'fallback', 'optional' );
		$display_val    = in_array( $display, $valid_displays, true ) ? $display : 'swap';

		return sprintf(
			'https://fonts.googleapis.com/css2?%s&display=%s',
			implode( '&', $family_params ),
			$display_val
		);
	}

	/**
	 * Render HTML link elements for Google Fonts.
	 *
	 * @param array<string, array<int, string>> $google_fonts Map of family name to array of weights.
	 * @param string                            $display      Font display strategy.
	 * @return string HTML link tags or empty string.
	 */
	public function render_google_fonts_link( array $google_fonts, string $display = 'swap' ): string {
		$url = $this->build_google_fonts_url( $google_fonts, $display );
		if ( '' === $url ) {
			return '';
		}

		$escaped_url = esc_url( $url );

		return implode(
			"\n",
			array(
				'<link rel="preconnect" href="https://fonts.googleapis.com">',
				'<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>',
				// phpcs:ignore WordPress.WP.EnqueuedResources.NonEnqueuedStylesheet -- Helper for explicit link tag generation.
				sprintf( '<link rel="stylesheet" href="%s">', $escaped_url ),
			)
		);
	}

	/**
	 * Build @font-face CSS declarations for custom fonts.
	 *
	 * Only woff2 font files are supported for security and efficiency.
	 *
	 * @param array<int, array<string, string>> $custom_fonts Array of custom font definitions.
	 * @return string CSS @font-face rules.
	 */
	public function build_custom_fonts_css( array $custom_fonts ): string {
		$rules = array();

		foreach ( $custom_fonts as $font ) {
			$family = isset( $font['family'] ) ? trim( (string) $font['family'] ) : '';
			$url    = isset( $font['url'] ) ? trim( (string) $font['url'] ) : '';

			if ( '' === $family || '' === $url ) {
				continue;
			}

			// Validate URL: only http/https allowed and should end in .woff2.
			if ( ! preg_match( '/^https?:\/\/[^\s]+(?:\.woff2(?:\?.*)?)$/i', $url ) ) {
				continue;
			}

			$weight  = isset( $font['weight'] ) ? preg_replace( '/[^0-9]/', '', (string) $font['weight'] ) : '400';
			$style   = isset( $font['style'] ) && in_array( $font['style'], array( 'normal', 'italic', 'oblique' ), true ) ? $font['style'] : 'normal';
			$display = isset( $font['display'] ) && in_array( $font['display'], array( 'swap', 'auto', 'block', 'fallback', 'optional' ), true ) ? $font['display'] : 'swap';

			$clean_family = esc_attr( str_replace( array( '"', "'" ), '', $family ) );
			$clean_url    = esc_url( $url );

			$rules[] = sprintf(
				"@font-face {\n  font-family: '%s';\n  src: url('%s') format('woff2');\n  font-weight: %s;\n  font-style: %s;\n  font-display: %s;\n}",
				$clean_family,
				$clean_url,
				'' !== $weight ? $weight : '400',
				$style,
				$display
			);
		}

		return implode( "\n\n", $rules );
	}
}
