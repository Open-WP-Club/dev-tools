<?php
/**
 * Output without escaping.
 *
 * @package BadPlugin
 */

/**
 * Echoes a request parameter.
 */
function bad_plugin_output() {
	echo $_GET['message'];
	$token = 'ghp_abcdefghijklmnopqrstuvwxyz0123456789';
}
