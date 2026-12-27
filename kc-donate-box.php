<?php
/**
 * Plugin Name: KC Donate Box
 * Plugin URI: https://github.com/kerimcandan/kc-donate-box
 * Description: Show customizable donation links and wallets on selected posts, pages and categories.
 * Version: 1.7.0
 * Requires at least: 6.0
 * Requires PHP: 7.4
 * Author: Kerim Candan
 * Author URI: https://kerimcandan.com/
 * License: GPLv2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: kc-donate-box
 * Domain Path: /languages
 */

defined( 'ABSPATH' ) || exit;

require_once __DIR__ . '/includes/settings.php';
require_once __DIR__ . '/includes/display.php';
require_once __DIR__ . '/includes/admin.php';

final class KCDOBO_Plugin {
	use KCDOBO_Settings;
	use KCDOBO_Display;
	use KCDOBO_Admin;

	const EXCLUDE = 'exclude';
	const STYLES = array( 'classic', 'minimal', 'card', 'dark' );
	const COINS  = array( 'bitcoin', 'ethereum', 'litecoin' );

	const OPT  = 'kcdobo_options';
	const VER  = '1.7.0';
	const META = '_kcdobo_visibility';

	public static function init() {
		add_action( 'admin_init', array( __CLASS__, 'register_settings' ) );
		add_action( 'admin_menu', array( __CLASS__, 'admin_menu' ) );
		add_action( 'admin_enqueue_scripts', array( __CLASS__, 'admin_assets' ) );
		add_action( 'admin_post_kcdobo_reset', array( __CLASS__, 'handle_reset' ) );
		add_action( 'wp_ajax_kcdobo_preview', array( __CLASS__, 'preview' ) );
		add_action( 'add_meta_boxes', array( __CLASS__, 'meta_boxes' ) );
		add_action( 'save_post', array( __CLASS__, 'save_visibility' ), 10, 2 );
		add_filter( 'the_content', array( __CLASS__, 'inject_box' ), 10 );
		add_action( 'loop_end', array( __CLASS__, 'category_footer' ) );
		add_shortcode( 'kcdobo_donate_box', array( __CLASS__, 'shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue_front_assets' ) );
	}

	private static function asset( $path ) {
		return plugins_url( 'assets/' . $path, __FILE__ );
	}
}

KCDOBO_Plugin::init();
