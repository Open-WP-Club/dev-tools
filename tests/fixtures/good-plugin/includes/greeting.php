<?php
/**
 * The greeting shortcode.
 *
 * @package GoodPlugin
 */

defined( 'ABSPATH' ) || exit;

/**
 * Renders a greeting for the name in the shortcode attributes.
 *
 * @param array<string, string>|string $atts Shortcode attributes.
 * @return string
 */
function good_plugin_greeting( $atts ): string {
	$atts = shortcode_atts( [ 'name' => '' ], (array) $atts, 'good_plugin_greeting' );

	/* translators: %s: the name of the person greeted. */
	$text = sprintf( __( 'Hello, %s!', 'good-plugin' ), $atts['name'] );

	return '<p class="good-plugin-greeting">' . esc_html( $text ) . '</p>';
}
