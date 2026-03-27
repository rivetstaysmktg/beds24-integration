<?php
/**
 * Plugin Name: Beds24 Integration
 * Description: Integrates Beds24 listings and booking functionality into WordPress.
 * Version: 1.0.0
 * Author: Your Name
 * Text Domain: beds24-integration
 */

if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

// Define plugin constants
define('BEDS24_PLUGIN_FILE', __FILE__);
define('BEDS24_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('BEDS24_PLUGIN_URL', plugin_dir_url(__FILE__));
define('BEDS24_PLUGIN_VERSION', '1.0.0');

// Include necessary classes
require_once BEDS24_PLUGIN_DIR . 'includes/class-beds24-settings.php';
require_once BEDS24_PLUGIN_DIR . 'includes/class-beds24-api.php';
require_once BEDS24_PLUGIN_DIR . 'includes/class-beds24-post-type.php';
require_once BEDS24_PLUGIN_DIR . 'includes/class-beds24-sync.php';
require_once BEDS24_PLUGIN_DIR . 'includes/class-beds24-meta-boxes.php';
require_once BEDS24_PLUGIN_DIR . 'includes/class-beds24-frontend.php';

/**
 * Initialize the plugin classes
 */
function beds24_integration_init()
{
	// Initialize Settings
	new Beds24_Settings();

	// Initialize Post Type & Templates
	new Beds24_Post_Type();

	// Initialize Sync
	new Beds24_Sync();

	// Initialize Meta Boxes
	new Beds24_Meta_Boxes();

	// Initialize Frontend (AJAX/Shortcodes)
	new Beds24_Frontend();
}
add_action('plugins_loaded', 'beds24_integration_init');

/**
 * Plugin Activation Hook
 */
function beds24_integration_activate()
{
	// Create Custom Post Type rewrite rules on activation
	$post_type = new Beds24_Post_Type();
	$post_type->register_post_type();
	flush_rewrite_rules();

	// Set up cron job if not existing
	if (!wp_next_scheduled('beds24_sync_event')) {
		wp_schedule_event(time(), 'hourly', 'beds24_sync_event');
	}
}
register_activation_hook(__FILE__, 'beds24_integration_activate');

/**
 * Plugin Deactivation Hook
 */
function beds24_integration_deactivate()
{
	// Clear cron job
	$timestamp = wp_next_scheduled('beds24_sync_event');
	if ($timestamp) {
		wp_unschedule_event($timestamp, 'beds24_sync_event');
	}
}
register_deactivation_hook(__FILE__, 'beds24_integration_deactivate');
