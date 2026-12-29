<?php
/**
 * Constants WordPress and the plugin define before the plugin's code runs, so
 * PHPStan knows them.
 *
 * @package OpenWPClub\DevTools
 */

defined( 'ABSPATH' ) || define( 'ABSPATH', '/tmp/wordpress/' );
defined( 'WPINC' ) || define( 'WPINC', 'wp-includes' );
defined( 'WP_CONTENT_DIR' ) || define( 'WP_CONTENT_DIR', ABSPATH . 'wp-content' );
defined( 'WP_PLUGIN_DIR' ) || define( 'WP_PLUGIN_DIR', WP_CONTENT_DIR . '/plugins' );
defined( 'WP_DEBUG' ) || define( 'WP_DEBUG', false );

// The plugin's own constants, from define( 'NAME', ... ) in its main file and
// top-level includes. Their values are only placeholders: a version is a
// string, everything else takes the type of its literal when it has one.
( static function (): void {
	$files = array_merge( glob( getcwd() . '/*.php' ) ?: [], glob( getcwd() . '/includes/*.php' ) ?: [] );
	foreach ( $files as $file ) {
		$source = (string) file_get_contents( $file );
		if ( ! preg_match_all( '/\bdefine\(\s*[\'"]([A-Za-z_][A-Za-z0-9_]*)[\'"]\s*,\s*([^;]*)\)\s*;/', $source, $matches, PREG_SET_ORDER ) ) {
			continue;
		}
		foreach ( $matches as [ , $name, $value ] ) {
			if ( defined( $name ) ) {
				continue;
			}
			$value = trim( $value );
			if ( preg_match( '/^-?\d+$/', $value ) ) {
				define( $name, (int) $value );
			} elseif ( preg_match( '/^-?\d*\.\d+$/', $value ) ) {
				define( $name, (float) $value );
			} elseif ( preg_match( '/^(true|false)$/i', $value ) ) {
				define( $name, 'true' === strtolower( $value ) );
			} else {
				define( $name, '' );
			}
		}
	}
} )();
