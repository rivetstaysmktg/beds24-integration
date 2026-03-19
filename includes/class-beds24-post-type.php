<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class Beds24_Post_Type
{

	public function __construct()
	{
		add_action('init', array($this, 'register_post_type'));
		add_filter('template_include', array($this, 'template_loader'));
		add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));
	}

	public function register_post_type()
	{
		$labels = array(
			'name' => 'Listings',
			'singular_name' => 'Listing',
			'menu_name' => 'Listings',
			'add_new' => 'Add New',
			'add_new_item' => 'Add New Listing',
			'edit_item' => 'Edit Listing',
			'new_item' => 'New Listing',
			'view_item' => 'View Listing',
			'search_items' => 'Search Listings',
			'not_found' => 'No listings found',
			'not_found_in_trash' => 'No listings found in Trash',
		);

		$args = array(
			'labels' => $labels,
			'public' => true,
			'has_archive' => true,
			'publicly_queryable' => true,
			'query_var' => true,
			'rewrite' => array('slug' => 'accommodation'),
			'capability_type' => 'post',
			'hierarchical' => false,
			'menu_position' => 25,
			'menu_icon' => 'dashicons-building',
			'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
		);

		register_post_type('listing', $args);
	}

	public function template_loader($template)
	{
		if (is_singular('listing')) {
			$theme_file = locate_template(array('single-listing.php'));
			$plugin_file = BEDS24_PLUGIN_DIR . 'templates/single-listing.php';

			if ($theme_file) {
				return $theme_file;
			}
			elseif (file_exists($plugin_file)) {
				return $plugin_file;
			}
		}
		elseif (is_post_type_archive('listing')) {
			$theme_file = locate_template(array('archive-listing.php'));
			$plugin_file = BEDS24_PLUGIN_DIR . 'templates/archive-listing.php';

			if ($theme_file) {
				return $theme_file;
			}
			elseif (file_exists($plugin_file)) {
				return $plugin_file;
			}
		}

		return $template;
	}

	public function enqueue_scripts()
	{
		if (is_singular('listing') || is_post_type_archive('listing') || has_shortcode(get_post()->post_content, 'beds24_listings')) {
			wp_enqueue_style('beds24-frontend-css', BEDS24_PLUGIN_URL . 'assets/css/beds24-frontend.css', array(), BEDS24_PLUGIN_VERSION);
			wp_enqueue_script('beds24-frontend-js', BEDS24_PLUGIN_URL . 'assets/js/beds24-frontend.js', array('jquery'), BEDS24_PLUGIN_VERSION, true);

			wp_localize_script('beds24-frontend-js', 'beds24_ajax', array(
				'ajax_url' => admin_url('admin-ajax.php'),
				'nonce' => wp_create_nonce('beds24_frontend_nonce')
			));
		}
	}
}
