<?php
/**
 * Plugin Name: Bricks MailerLite
 * Description: MailerLite feliratkozás integráció Bricks Builder formokhoz.
 * Version: 1.0.0
 * Author: BeOnline
 * Text Domain: bricks-mailerlite
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'BML_VERSION', '1.0.0' );
define( 'BML_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'BML_PLUGIN_URL', plugin_dir_url( __FILE__ ) );

require_once BML_PLUGIN_DIR . 'includes/class-crypto.php';
require_once BML_PLUGIN_DIR . 'includes/class-mailerlite-api.php';
require_once BML_PLUGIN_DIR . 'includes/class-admin-page.php';
require_once BML_PLUGIN_DIR . 'includes/class-ajax-handler.php';
require_once BML_PLUGIN_DIR . 'includes/class-bricks-action.php';

add_action( 'plugins_loaded', function () {
	BML_Admin_Page::init();
	BML_Ajax_Handler::init();
	BML_Bricks_Action::init();
} );

add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), function ( $links ) {
	$settings_link = '<a href="' . esc_url( admin_url( 'options-general.php?page=bricks-mailerlite' ) ) . '">Beállítások</a>';
	array_unshift( $links, $settings_link );
	return $links;
} );
