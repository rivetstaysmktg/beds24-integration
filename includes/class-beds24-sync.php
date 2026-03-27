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

		// Supports both POST forms and GET links from admin pages.
		$sync_type = isset($_REQUEST['sync_type']) ? sanitize_text_field( wp_unslash( $_REQUEST['sync_type'] ) ) : 'listings';
		$beds24_post_id = isset( $_REQUEST['beds24_post_id'] ) ? absint( $_REQUEST['beds24_post_id'] ) : 0;
		$force_replace = isset( $_REQUEST['beds24_force_replace'] ) ? (bool) absint( $_REQUEST['beds24_force_replace'] ) : false;

		switch ($sync_type) {
			case 'images':
				if ( $beds24_post_id > 0 ) {
					$this->sync_images_for_listing( $beds24_post_id, $force_replace );
				} else {
					// Global sync keeps the existing behavior (best-effort incremental downloads).
					$this->sync_images();
				}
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
	 * Update availability for a single listing and store booked/unavailable dates.
	 *
	 * Stores into `reservation_dates` meta as:
	 *   [ <unix_timestamp_for_date> => 99999 ]
	 *
	 * @param int  $post_id
	 * @param bool $debug
	 * @return bool
	 */
	public function update_availability_for_listing( $post_id, $debug = false ) {
		$post_id = absint( $post_id );
		if ( $post_id <= 0 ) {
			return false;
		}

		$property_id = absint( get_post_meta( $post_id, 'beds24_property_id', true ) );
		if ( $property_id <= 0 ) {
			if ( $debug ) {
				echo '<br>No Beds24 ID found for listing ID: ' . esc_html( (string) $post_id );
			}
			return false;
		}

		if ( $debug ) {
			echo '<br>Checking availability for listing ID: ' . esc_html( (string) $post_id );
			echo '<br>Listing has Beds24 ID: ' . esc_html( (string) $property_id );
		}

		$startDate = date( 'Y-m-d' );
		$endDate   = date( 'Y-m-d', strtotime( '+1 year' ) );

		$api      = new Beds24_API();
		$response = $api->get_property_rooms_availability( $property_id, $startDate, $endDate );

		if ( is_wp_error( $response ) ) {
			if ( $debug ) {
				echo '<br>Error: ' . esc_html( $response->get_error_message() );
			}
			return false;
		}

		$availability = array();
		if ( is_array( $response ) ) {
			if ( isset( $response[0]['availability'] ) && is_array( $response[0]['availability'] ) ) {
				$availability = $response[0]['availability'];
			} elseif ( isset( $response['availability'] ) && is_array( $response['availability'] ) ) {
				$availability = $response['availability'];
			}
		}

		if ( empty( $availability ) ) {
			if ( $debug ) {
				echo '<br>No availability data found for listing ID: ' . esc_html( (string) $post_id );
			}
			return false;
		}

		$booked_dates = array();
		foreach ( $availability as $date => $is_available ) {
			if ( empty( $is_available ) ) {
				$timestamp = strtotime( (string) $date );
				if ( $timestamp ) {
					$booked_dates[ $timestamp ] = 99999;
				}
			}
		}

		$result = update_post_meta( $post_id, 'reservation_dates', $booked_dates );

		if ( $debug ) {
			if ( false === $result ) {
				echo '<br>Error: Failed to update reservation dates for listing ID: ' . esc_html( (string) $post_id );
			} else {
				echo '<br>Updated reservation dates for listing ID: ' . esc_html( (string) $post_id );
				echo '<br>Booked Dates: ' . wp_json_encode( $booked_dates );
			}
		}

		return ( false !== $result );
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
				// Store Beds24 booking/pricing config in separate meta keys for easier editing in WP admin.
				$primary_booking_config = $this->extract_primary_booking_config( $property );
				update_post_meta( $post_id, 'beds24_primary_booking_config', $primary_booking_config );

				if (isset($property['roomTypes']) && is_array($property['roomTypes'])) {
					update_post_meta($post_id, 'beds24_room_types', $property['roomTypes']);
				}

				// Best-effort extraction of commonly used booking/pricing fields.
				// If Beds24's response structure differs, the raw config is still saved in `beds24_primary_booking_config`
				// and the admin UI can fall back to that.
				$extracted = $this->extract_booking_pricing_fields( $primary_booking_config );
				foreach ( $extracted as $meta_key => $meta_value ) {
					if ( $meta_value !== null && $meta_value !== '' ) {
						update_post_meta( $post_id, $meta_key, $meta_value );
					}
				}
			}
		}

		return true;
	}

	/**
	 * Extract first booking type config from a property payload.
	 * We keep this conservative: if we can't locate bookingTypes, we return the first roomType.
	 *
	 * @param array $property Beds24 property payload
	 * @return array|null
	 */
	private function extract_primary_booking_config( $property ) {
		if ( empty( $property ) || ! is_array( $property ) ) {
			return null;
		}

		$room_types = [];
		if ( isset( $property['roomTypes'] ) && is_array( $property['roomTypes'] ) ) {
			$room_types = $property['roomTypes'];
		} elseif ( isset( $property['room_types'] ) && is_array( $property['room_types'] ) ) {
			$room_types = $property['room_types'];
		}

		if ( empty( $room_types ) ) {
			return null;
		}

		$room0 = isset( $room_types[0] ) && is_array( $room_types[0] ) ? $room_types[0] : null;
		if ( ! $room0 ) {
			return null;
		}

		if ( isset( $room0['bookingTypes'] ) && is_array( $room0['bookingTypes'] ) && ! empty( $room0['bookingTypes'] ) ) {
			return $room0['bookingTypes'][0];
		}

		if ( isset( $room0['booking_types'] ) && is_array( $room0['booking_types'] ) && ! empty( $room0['booking_types'] ) ) {
			return $room0['booking_types'][0];
		}

		// Fallback: return the room config itself (best-effort).
		return $room0;
	}

	/**
	 * Best-effort extraction of booking/pricing fields from the Beds24 booking config.
	 * Returns null values if not found.
	 *
	 * @param array|null $booking_config
	 * @return array<string, string|null>
	 */
	private function extract_booking_pricing_fields( $booking_config ) {
		if ( empty( $booking_config ) || ! is_array( $booking_config ) ) {
			return [];
		}

		$pricing = [];
		if ( isset( $booking_config['pricing'] ) && is_array( $booking_config['pricing'] ) ) {
			$pricing = $booking_config['pricing'];
		}

		// Helper to pick first existing scalar value.
		$first_scalar = function ( array $arr, array $keys ) {
			foreach ( $keys as $k ) {
				if ( isset( $arr[ $k ] ) && $arr[ $k ] !== '' && ! is_array( $arr[ $k ] ) ) {
					return $arr[ $k ];
				}
			}
			return null;
		};

		// Helper to normalize yes/no values.
		$to_yes_no = function ( $value ) {
			if ( is_bool( $value ) ) {
				return $value ? 'yes' : 'no';
			}
			$v = strtolower( trim( (string) $value ) );
			if ( in_array( $v, [ '1', 'true', 'yes', 'y' ], true ) ) {
				return 'yes';
			}
			if ( in_array( $v, [ '0', 'false', 'no', 'n' ], true ) ) {
				return 'no';
			}
			return null;
		};

		$weekend_days = null;
		$raw_weekend_days = $first_scalar( $booking_config, [ 'weekendDays', 'weekend_days', 'weekendDay' ] );
		if ( $raw_weekend_days !== null ) {
			if ( is_array( $raw_weekend_days ) ) {
				$days = array_map( 'strtolower', $raw_weekend_days );
				if ( in_array( 'saturday', $days, true ) && in_array( 'sunday', $days, true ) ) {
					$weekend_days = 'sat_sun';
				} elseif ( in_array( 'saturday', $days, true ) ) {
					$weekend_days = 'sat';
				} elseif ( in_array( 'sunday', $days, true ) ) {
					$weekend_days = 'sun';
				}
			} else {
				$s = strtolower( (string) $raw_weekend_days );
				$has_sat = strpos( $s, 'sat' ) !== false;
				$has_sun = strpos( $s, 'sun' ) !== false;
				if ( $has_sat && $has_sun ) {
					$weekend_days = 'sat_sun';
				} elseif ( $has_sat ) {
					$weekend_days = 'sat';
				} elseif ( $has_sun ) {
					$weekend_days = 'sun';
				}
			}
		}

		// Base price: try booking config first then pricing.
		$base_price = $first_scalar( $booking_config, [ 'price', 'unitPrice', 'unit_price', 'basePrice', 'base_price' ] );
		if ( $base_price === null && ! empty( $pricing ) ) {
			$base_price = $first_scalar( $pricing, [ 'price', 'unitPrice', 'unit_price', 'basePrice', 'base_price' ] );
		}

		// Weekend unit price
		$weekend_unit_price = $first_scalar( $booking_config, [ 'weekendUnitPrice', 'weekend_unit_price', 'weekendPrice', 'weekend_price' ] );
		if ( $weekend_unit_price === null && ! empty( $pricing ) ) {
			$weekend_unit_price = $first_scalar( $pricing, [ 'weekendUnitPrice', 'weekend_unit_price', 'weekendPrice', 'weekend_price' ] );
		}

		// Weekly / Monthly long-term pricing
		$weekly_unit_price = $first_scalar( $booking_config, [ 'weeklyUnitPrice', 'weekly_unit_price', 'weeklyPrice', 'weekly_price' ] );
		if ( $weekly_unit_price === null && ! empty( $pricing ) ) {
			$weekly_unit_price = $first_scalar( $pricing, [ 'weeklyUnitPrice', 'weekly_unit_price', 'weeklyPrice', 'weekly_price' ] );
		}

		$monthly_unit_price = $first_scalar( $booking_config, [ 'monthlyUnitPrice', 'monthly_unit_price', 'monthlyPrice', 'monthly_price' ] );
		if ( $monthly_unit_price === null && ! empty( $pricing ) ) {
			$monthly_unit_price = $first_scalar( $pricing, [ 'monthlyUnitPrice', 'monthly_unit_price', 'monthlyPrice', 'monthly_price' ] );
		}

		// Labels
		$after_price_label = $first_scalar( $booking_config, [ 'afterPriceLabel', 'after_price_label', 'unitLabelAfterPrice', 'unit_label_after_price', 'afterLabel' ] );
		if ( $after_price_label === null && ! empty( $pricing ) ) {
			$after_price_label = $first_scalar( $pricing, [ 'afterPriceLabel', 'after_price_label', 'unitLabelAfterPrice', 'unit_label_after_price', 'afterLabel' ] );
		}

		// Booking type
		$booking_type = $first_scalar( $booking_config, [ 'bookingType', 'booking_type', 'type', 'name' ] );

		// Instant booking
		$instant_booking_raw = $first_scalar( $booking_config, [ 'instantBooking', 'instant_booking', 'isInstantBooking', 'instantBookingEnabled' ] );
		$instant_booking = $to_yes_no( $instant_booking_raw );

		// Additional guests
		$allow_additional_guests_raw = $first_scalar( $booking_config, [ 'allowAdditionalGuests', 'allow_additional_guests', 'additionalGuestsEnabled' ] );
		$allow_additional_guests = $to_yes_no( $allow_additional_guests_raw );

		$additional_guest_price = $first_scalar( $booking_config, [ 'additionalGuestPrice', 'additional_guest_price', 'extraGuestPrice', 'extra_guest_price' ] );
		if ( $additional_guest_price === null && ! empty( $pricing ) ) {
			$additional_guest_price = $first_scalar( $pricing, [ 'additionalGuestPrice', 'additional_guest_price', 'extraGuestPrice', 'extra_guest_price' ] );
		}

		$additional_guests_allowed_raw = $first_scalar( $booking_config, [ 'additionalGuestsAllowed', 'additional_guests_allowed', 'maxAdditionalGuests', 'max_additional_guests' ] );

		return array_filter(
			[
				'beds24_booking_type'              => $booking_type !== null ? (string) $booking_type : null,
				'beds24_instant_booking'          => $instant_booking,
				'beds24_after_price_label'       => $after_price_label !== null ? (string) $after_price_label : null,
				'beds24_price'                    => $base_price !== null ? (string) $base_price : null,
				'beds24_weekend_unit_price'      => $weekend_unit_price !== null ? (string) $weekend_unit_price : null,
				'beds24_weekend_days'            => $weekend_days,
				'beds24_weekly_unit_price'       => $weekly_unit_price !== null ? (string) $weekly_unit_price : null,
				'beds24_monthly_unit_price'      => $monthly_unit_price !== null ? (string) $monthly_unit_price : null,
				'beds24_allow_additional_guests' => $allow_additional_guests,
				'beds24_additional_guest_price' => $additional_guest_price !== null ? (string) $additional_guest_price : null,
				'beds24_additional_guests_allowed' => $additional_guests_allowed_raw !== null ? (string) $additional_guests_allowed_raw : null,
			],
			function ( $v ) {
				return $v !== null;
			}
		);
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
	 * Sync images for a single listing/post.
	 *
	 * When $force_replace is true, all currently associated images are deleted and replaced
	 * with the latest ones returned by Beds24.
	 *
	 * @param int  $post_id
	 * @param bool $force_replace
	 * @return bool
	 */
	public function sync_images_for_listing( $post_id, $force_replace = false ) {
		$post_id = absint( $post_id );
		if ( $post_id <= 0 ) {
			return false;
		}

		if ( ! function_exists( 'media_sideload_image' ) ) {
			require_once ABSPATH . 'wp-admin/includes/media.php';
			require_once ABSPATH . 'wp-admin/includes/file.php';
			require_once ABSPATH . 'wp-admin/includes/image.php';
		}

		$property_id = absint( get_post_meta( $post_id, 'beds24_property_id', true ) );
		if ( $property_id <= 0 ) {
			return false;
		}

		$api = new Beds24_API();
		$response = $api->get_properties();

		if ( is_wp_error( $response ) || empty( $response['data'] ) ) {
			return false;
		}

		$property = null;
		foreach ( $response['data'] as $p ) {
			if ( isset( $p['id'] ) && absint( $p['id'] ) === $property_id ) {
				$property = $p;
				break;
			}
		}

		if ( empty( $property ) || empty( $property['pictures'] ) || ! is_array( $property['pictures'] ) ) {
			return true;
		}

		$property_name = isset( $property['name'] ) ? $property['name'] : 'Beds24 Property';

		if ( $force_replace ) {
			$old_saved_images = get_post_meta( $post_id, 'beds24_saved_images', true );
			if ( ! is_array( $old_saved_images ) ) {
				$old_saved_images = array();
			}

			// Remove featured image reference first (we may delete its attachment next).
			delete_post_thumbnail( $post_id );

			foreach ( $old_saved_images as $pic_url => $attachment_id ) {
				$attachment_id = absint( $attachment_id );
				if ( $attachment_id > 0 ) {
					// Delete the attachment files too. These were downloaded for this listing.
					wp_delete_attachment( $attachment_id, true );
				}
			}

			// Clear media mapping so the re-download rebuilds it.
			update_post_meta( $post_id, 'beds24_saved_images', array() );
			delete_post_meta( $post_id, 'beds24_manually_uploaded_attachment_ids' );
		}

		$saved_images = array();
		$existing_saved_images = get_post_meta( $post_id, 'beds24_saved_images', true );
		if ( ! is_array( $existing_saved_images ) ) {
			$existing_saved_images = array();
		}

		foreach ( $property['pictures'] as $index => $pic ) {
			if ( empty( $pic['url'] ) ) {
				continue;
			}

			$pic_url = (string) $pic['url'];

			// If not forced, keep already-downloaded URLs.
			if ( ! $force_replace && array_key_exists( $pic_url, $existing_saved_images ) ) {
				$attachment_id = absint( $existing_saved_images[ $pic_url ] );
				if ( $attachment_id > 0 ) {
					$saved_images[ $pic_url ] = $attachment_id;
					if ( $index === 0 ) {
						set_post_thumbnail( $post_id, $attachment_id );
					}
				}
				continue;
			}

			$attachment_id = media_sideload_image( $pic_url, $post_id, $property_name . ' Image', 'id' );
			if ( is_wp_error( $attachment_id ) ) {
				continue;
			}

			$attachment_id = absint( $attachment_id );
			if ( $attachment_id > 0 ) {
				$saved_images[ $pic_url ] = $attachment_id;
				if ( $index === 0 ) {
					set_post_thumbnail( $post_id, $attachment_id );
				}
			}
		}

		update_post_meta( $post_id, 'beds24_saved_images', $saved_images );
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

			// Also store property-level booked/unavailable dates.
			$this->update_availability_for_listing( $post_id, false );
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
