<?php
/**
 * Plugin Name: Good Plugin
 * Plugin URI: https://github.com/Open-WP-Club/good-plugin
 * Description: A plugin that passes every check.
 * Version: 1.0.0
 * Author: Open WP Club
 * Author URI: https://openwpclub.com/
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: good-plugin
 * Domain Path: /languages
 * Requires at least: 6.8
 * Tested up to: 7.1.4
 * Requires PHP: 8.2
 *
 * @package GoodPlugin
 */

defined( 'ABSPATH' ) || exit;

define( 'GOOD_PLUGIN_VERSION', '1.0.0' );
define( 'GOOD_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );

require_once GOOD_PLUGIN_DIR . 'includes/greeting.php';

add_shortcode( 'good_plugin_greeting', 'good_plugin_greeting' );
