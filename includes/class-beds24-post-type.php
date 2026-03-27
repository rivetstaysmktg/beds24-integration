<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class Beds24_Post_Type
{

	public function __construct()
	{
		add_action('init', array($this, 'register_post_type'));
		add_action('init', array($this, 'register_taxonomies'));
		add_action('init', array($this, 'seed_listing_type_terms'), 20); // Run after registration
		add_filter('template_include', array($this, 'template_loader'));
		// add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_scripts' ) );
	}

	public function register_post_type()
	{
		$labels = array(
			'name' => 'Beds24 Listings',
			'singular_name' => 'Beds24 Listing',
			'menu_name' => 'Beds24 Listings',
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
			'rewrite' => array('slug' => 'listing'),
			'capability_type' => 'post',
			'hierarchical' => false,
			'menu_position' => 25,
			'menu_icon' => 'dashicons-building',
			'supports' => array('title', 'editor', 'thumbnail', 'excerpt'),
		);

		register_post_type('listing', $args);

		// Register Review CPT
		$review_labels = array(
			'name' => 'Reviews',
			'singular_name' => 'Review',
			'menu_name' => 'Reviews',
			'add_new' => 'Add New',
			'add_new_item' => 'Add New Review',
			'edit_item' => 'Edit Review',
			'new_item' => 'New Review',
			'view_item' => 'View Review',
			'search_items' => 'Search Reviews',
			'not_found' => 'No reviews found',
			'not_found_in_trash' => 'No reviews found in Trash',
		);

		$review_args = array(
			'labels' => $review_labels,
			'public' => true,
			'has_archive' => false,
			'publicly_queryable' => true,
			'show_ui' => true,
			'show_in_menu' => true,
			'query_var' => true,
			'rewrite' => array('slug' => 'review'),
			'capability_type' => 'post',
			'hierarchical' => false,
			'menu_position' => 26,
			'menu_icon' => 'dashicons-star-filled',
			'supports' => array('title', 'editor'),
		);

		register_post_type('beds24_review', $review_args);
	}

	public function register_taxonomies()
	{
		$taxonomies = array(
			'listing_type' => array(
				'plural' => 'Listing Types',
				'singular' => 'Listing Type',
				'hierarchical' => true,
			),
			'room_type' => array(
				'plural' => 'Room Types',
				'singular' => 'Room Type',
				'hierarchical' => true,
			),
			'amenity' => array(
				'plural' => 'Amenities',
				'singular' => 'Amenity',
				'hierarchical' => true,
				'meta_box_cb' => false, // Custom UI
			),
			'facility' => array(
				'plural' => 'Facilities',
				'singular' => 'Facility',
				'hierarchical' => true,
			),
			'location_country' => array(
				'plural' => 'Countries',
				'singular' => 'Country',
				'hierarchical' => true,
			),
			'location_state' => array(
				'plural' => 'States',
				'singular' => 'State',
				'hierarchical' => true,
			),
			'location_city' => array(
				'plural' => 'Cities',
				'singular' => 'City',
				'hierarchical' => true,
			),
			'location_area' => array(
				'plural' => 'Areas',
				'singular' => 'Area',
				'hierarchical' => true,
			),
			'reservation' => array(
				'plural' => 'Reservations',
				'singular' => 'Reservation',
				'hierarchical' => true,
			),
		);

		foreach ($taxonomies as $slug => $labels_data) {
			$labels = array(
				'name' => $labels_data['plural'],
				'singular_name' => $labels_data['singular'],
				'menu_name' => $labels_data['singular'],
				'all_items' => 'All ' . $labels_data['plural'],
				'edit_item' => 'Edit ' . $labels_data['singular'],
				'view_item' => 'View ' . $labels_data['singular'],
				'update_item' => 'Update ' . $labels_data['singular'],
				'add_new_item' => 'Add New ' . $labels_data['singular'],
				'new_item_name' => 'New ' . $labels_data['singular'] . ' Name',
				'search_items' => 'Search ' . $labels_data['plural'],
				'not_found' => 'No ' . strtolower($labels_data['plural']) . ' found',
			);

			$args = array(
				'labels' => $labels,
				'hierarchical' => $labels_data['hierarchical'],
				'public' => true,
				'show_ui' => true,
				'show_admin_column' => true,
				'show_in_nav_menus' => true,
				'show_tagcloud' => true,
				'show_in_rest' => true, // Gutenberg support
			);

			register_taxonomy($slug, array('listing'), $args);
		}
	}

	public function seed_listing_type_terms()
	{
		if (!taxonomy_exists('listing_type')) {
			return;
		}

		$terms = array('hotel', 'apartment', 'condo', 'cottage');

		foreach ($terms as $term) {
			if (!term_exists($term, 'listing_type')) {
				wp_insert_term(ucfirst($term), 'listing_type', array('slug' => $term));
			}
		}
	}

	public function template_loader($template)
	{
		if (is_singular('listing')) {
			$theme_file = locate_template(array('single-listing.php'));
			$plugin_file = BEDS24_PLUGIN_DIR . 'templates/single-listing.php';

			if ($theme_file) {
				return $theme_file;
			} elseif (file_exists($plugin_file)) {
				return $plugin_file;
			}
		} elseif (is_post_type_archive('listing')) {
			$theme_file = locate_template(array('archive-listing.php'));
			$plugin_file = BEDS24_PLUGIN_DIR . 'templates/archive-listing.php';

			if ($theme_file) {
				return $theme_file;
			} elseif (file_exists($plugin_file)) {
				return $plugin_file;
			}
		}

		return $template;
	}
}
