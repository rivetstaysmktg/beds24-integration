<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class Beds24_Sync
{

	public function __construct()
	{
		// Manual admin buttons
		add_action('admin_post_beds24_manual_sync', array($this, 'manual_sync_handler'));

		// Server Cron external endpoint intercept
		add_action('init', array($this, 'listen_for_server_cron'));
	}

	public function listen_for_server_cron()
	{
		if (isset($_GET['beds24_cron']) && isset($_GET['token'])) {

			$stored_token = get_option('beds24_cron_token');
			if (empty($stored_token) || $_GET['token'] !== $stored_token) {
				status_header(403);
				die('Invalid or missing Beds24 cron token.');
			}

			$sync_type = sanitize_text_field($_GET['beds24_cron']);

			switch ($sync_type) {
				case 'listings':
					$this->sync_listings();
					echo 'Listings Sync Complete.';
					break;
				case 'images':
					$this->sync_images();
					echo 'Images Sync Complete.';
					break;
				case 'availability':
					$this->sync_availability();
					echo 'Availability Sync Complete.';
					break;
				default:
					echo 'Unknown sync type.';
					break;
			}
			exit; // Prevent further WP execution
		}
	}

	public function manual_sync_handler()
	{
		if (!current_user_can('manage_options')) {
			wp_die('Unauthorized user');
		}

		check_admin_referer('beds24_manual_sync_nonce', 'beds24_nonce');

		$sync_type = isset($_POST['sync_type']) ? sanitize_text_field($_POST['sync_type']) : 'listings';

		switch ($sync_type) {
			case 'images':
				$this->sync_images();
				break;
			case 'availability':
				$this->sync_availability();
				break;
			case 'listings':
			default:
				$this->sync_listings();
				break;
		}

		wp_redirect(admin_url('options-general.php?page=beds24-integration&sync=' . $sync_type . '_success'));
		exit;
	}

	/**
	 * Sync listings and textual metadata
	 */
	public function sync_listings()
	{
		$api = new Beds24_API();
		$response = $api->get_properties();

		if (is_wp_error($response)) {
			error_log('Beds24 Sync Error: ' . $response->get_error_message());
			return false;
		}

		if (!isset($response['data']) || empty($response['data'])) {
			return true;
		}

		foreach ($response['data'] as $property) {
			$property_id = $property['id'];
			$property_name = isset($property['name']) ? $property['name'] : 'Unnamed Property';

			$existing_post = $this->get_post_by_beds24_id($property_id);

			$post_data = array(
				'post_title' => sanitize_text_field($property_name),
				'post_type' => 'listing',
				'post_status' => 'publish',
			);

			if (isset($property['texts'][0]['text'])) {
				$post_data['post_content'] = wp_kses_post($property['texts'][0]['text']);
			}

			if ($existing_post) {
				$post_data['ID'] = $existing_post->ID;
				$post_id = wp_update_post($post_data);
			}
			else {
				$post_id = wp_insert_post($post_data);
			}

			if (!is_wp_error($post_id)) {
				update_post_meta($post_id, 'beds24_property_id', $property_id);
				update_post_meta($post_id, 'beds24_raw_data', $property);

				if (isset($property['roomTypes']) && is_array($property['roomTypes'])) {
					update_post_meta($post_id, 'beds24_room_types', $property['roomTypes']);
				}
			}
		}

		return true;
	}

	/**
	 * Sync property images and download them into WP Media
	 */
	public function sync_images()
	{
		// Need WordPress file functions to sideload images
		if (!function_exists('media_sideload_image')) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$api = new Beds24_API();
		$response = $api->get_properties();

		if (is_wp_error($response) || empty($response['data'])) {
			return false;
		}

		foreach ($response['data'] as $property) {
			if (!isset($property['pictures']) || empty($property['pictures'])) {
				continue;
			}

			$existing_post = $this->get_post_by_beds24_id($property['id']);
			if (!$existing_post) {
				continue;
			}
			$post_id = $existing_post->ID;

			// Handle primary thumbnail (first image)
			$thumbnail_id = get_post_thumbnail_id($post_id);
			$first_picture_url = $property['pictures'][0]['url'];

			// Custom check: do we already have this image saved?
			$saved_images = get_post_meta($post_id, 'beds24_saved_images', true);
			if (!is_array($saved_images)) {
				$saved_images = array();
			}

			foreach ($property['pictures'] as $index => $pic) {
				$pic_url = $pic['url'];

				// Skip if we already downloaded this URL
				if (array_key_exists($pic_url, $saved_images)) {
					continue;
				}

				// Download to media library
				$attachment_id = media_sideload_image($pic_url, $post_id, $property['name'] . ' Image', 'id');

				if (!is_wp_error($attachment_id)) {
					$saved_images[$pic_url] = $attachment_id;

					// Set as featured image if it is the first picture and no thumbnail exists
					if ($index === 0 && !$thumbnail_id) {
						set_post_thumbnail($post_id, $attachment_id);
					}
				}
			}

			update_post_meta($post_id, 'beds24_saved_images', $saved_images);
		}

		return true;
	}

	/**
	 * Sync Availability / Inventory and store as metadata
	 */
	public function sync_availability()
	{
		$api = new Beds24_API();

		// 1. Get all synced beds24 properties in DB
		$args = array(
			'post_type' => 'listing',
			'posts_per_page' => -1,
			'fields' => 'ids' // just IDs for performance
		);
		$query = new WP_Query($args);

		if (!$query->have_posts()) {
			return false;
		}

		// Calculate dates for syncing (e.g. from today to 90 days out)
		$today = date('Y-m-d');
		$future = date('Y-m-d', strtotime('+90 days'));

		foreach ($query->posts as $post_id) {
			$property_id = get_post_meta($post_id, 'beds24_property_id', true);
			$room_types = get_post_meta($post_id, 'beds24_room_types', true);

			if (!$property_id || empty($room_types)) {
				continue;
			}

			$availability_data = array();

			// Request availability for each room
			foreach ($room_types as $room) {
				// We reuse check_availability logic but check the full window. 
				// The API expects 'departure' so we check from today to +90.
				$result = $api->check_availability((int)$property_id, (int)$room['id'], $today, $future, 1);

				if (!is_wp_error($result)) {
					$availability_data[$room['id']] = $result;
				}
			}

			// Store it against the post as a cached snapshot
			update_post_meta($post_id, 'beds24_availability_cache', $availability_data);
			update_post_meta($post_id, 'beds24_availability_last_sync', time());
		}

		return true;
	}

	private function get_post_by_beds24_id($property_id)
	{
		$args = array(
			'post_type' => 'listing',
			'meta_query' => array(
					array(
					'key' => 'beds24_property_id',
					'value' => $property_id,
				),
			),
			'posts_per_page' => 1,
			'post_status' => 'any'
		);
		$query = new WP_Query($args);

		return $query->have_posts() ? $query->posts[0] : false;
	}
}
