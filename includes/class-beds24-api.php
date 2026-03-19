<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class Beds24_API
{

	private $api_key;
	private $api_url = 'https://api.beds24.com/v2/';

	private $invite_code;

	public function __construct()
	{
		$this->api_key = get_option('beds24_api_key'); // Legacy fallback
		$this->invite_code = get_option('beds24_invite_code');
	}

	/**
	 * Retrieves an active token using the refresh token if necessary.
	 */
	private function get_valid_token()
	{
		$token = get_option('beds24_access_token');

		$expires = get_option('beds24_token_expires');

		// Check if token exists and is valid for at least 5 more minutes
		if ($token && $expires && time() < ($expires - 300)) {
			return $token;
		}


		// Token is missing or expired, attempt to refresh
		$refreshed_token = $this->refresh_access_token();

		if ($refreshed_token) {
			return $refreshed_token;
		}

		// If refresh fails, attempt setup with Invite Code
		return $this->setup_new_tokens();
	}

	/**
	 * Refreshes the access token using the rotated refresh tokens.
	 */
	private function refresh_access_token()
	{
		$index = (int)get_option('beds24_token_index', 0);
		$refresh_tokens = get_option('beds24_refresh_tokens', array());
		$setting_refresh = get_option('beds24_refresh_token');

		// Ensure we have an array for rotation
		if (!is_array($refresh_tokens)) {
			$refresh_tokens = array();
		}

		// Sync with the setting if present (it acts as the primary refresh token at index 0)
		if (!empty($setting_refresh)) {
			$refresh_tokens[0] = $setting_refresh;
		}
		elseif (empty($refresh_tokens[0]) && !empty($this->api_key)) {
			// Legacy fallback for index 0
			$refresh_tokens[0] = $this->api_key;
		}

		// Rotation logic: Increment and wrap around (0-3)
		$index = ($index + 1) > 3 ? 0 : ($index + 1);
		update_option('beds24_token_index', $index);

		$refresh_token = isset($refresh_tokens[$index]) ? $refresh_tokens[$index] : '';

		if (empty($refresh_token) && $index !== 0) {
			// Fallback to index 0 if the current indexed token is empty
			$refresh_token = isset($refresh_tokens[0]) ? $refresh_tokens[0] : '';
		}

		if (empty($refresh_token)) {
			return false;
		}

		$url = $this->api_url . 'authentication/token';
		$args = array(
			'method' => 'GET',
			'headers' => array(
				'accept' => 'application/json',
				'refreshToken' => $refresh_token,
			),
			'timeout' => 45,
			'sslverify' => false,
		);

		$response = wp_remote_request($url, $args);

		if (is_wp_error($response)) {
			return false;
		}

		$body = json_decode(wp_remote_retrieve_body($response), true);

		if (isset($body['token']) && isset($body['expiresIn'])) {
			update_option('beds24_access_token', $body['token']);
			update_option('beds24_token_expires', time() + $body['expiresIn']);
			return $body['token'];
		}

		return false;
	}

	/**
	 * Sets up new tokens using the Invite Code.
	 */
	private function setup_new_tokens()
	{
		if (empty($this->invite_code)) {
			return false;
		}

		$url = $this->api_url . 'authentication/setup';
		$args = array(
			'method' => 'GET',
			'headers' => array(
				'accept' => 'application/json',
				'code' => $this->invite_code,
			),
			'timeout' => 45,
			'sslverify' => false,
		);

		$response = wp_remote_request($url, $args);

		if (is_wp_error($response)) {
			return false;
		}

		$body = json_decode(wp_remote_retrieve_body($response), true);


		if (isset($body['token']) && isset($body['refreshToken']) && isset($body['expiresIn'])) {
			// Success! Store the new refresh token at index 0 and update the setting
			$refresh_tokens = get_option('beds24_refresh_tokens', array());
			$refresh_tokens[0] = $body['refreshToken'];

			update_option('beds24_refresh_tokens', $refresh_tokens);
			update_option('beds24_refresh_token', $body['refreshToken']); // Update setting field
			update_option('beds24_token_index', 0); // Reset index to 0



			// Save the access token
			update_option('beds24_access_token', $body['token']);
			update_option('beds24_token_expires', time() + $body['expiresIn']);

			return $body['token'];
		}

		return false;
	}

	/**
	 * Makes an API request to Beds24 V2
	 */
	private function request($endpoint, $method = 'GET', $body = null)
	{
		$token = $this->get_valid_token();

		if (empty($token)) {
			return new WP_Error('missing_token', 'Could not obtain a valid Beds24 token. Please check your Invite Code and Refresh Tokens.');
		}

		$url = $this->api_url . ltrim($endpoint, '/');

		$args = array(
			'method' => $method,
			'headers' => array(
				'token' => $token,
				'Content-Type' => 'application/json',
			),
			'timeout' => 45,
		);

		if ($body !== null) {
			$args['body'] = wp_json_encode($body);
		}

		$response = wp_remote_request($url, $args);



		if (is_wp_error($response)) {
			return $response;
		}

		$response_code = wp_remote_retrieve_response_code($response);
		$response_body = wp_remote_retrieve_body($response);
		$data = json_decode($response_body, true);

		if ($response_code >= 400) {
			$error_message = isset($data['error']) ? $data['error'] : 'Unknown API Error';
			if (isset($data['messages']) && is_array($data['messages'])) {
				$error_message .= ' - ' . implode(', ', array_column($data['messages'], 'message'));
			}
			return new WP_Error('api_error', $error_message, $data);
		}

		return $data;
	}

	/**
	 * Get properties list with pagination handling
	 */
	public function get_properties()
	{
		$all_properties = array();
		$endpoint = 'properties?includeTexts=all&includePictures=true&includeOffers=true&includePriceRules=true&includeSearchCriteria=true&includeAllRooms=true&includeUnitDetails=true';

		while ($endpoint) {

			$result = $this->request($endpoint);
			// echo "<pre>";
			// print_r($result);
			// echo "</pre>";
			// exit;
			if (is_wp_error($result)) {
				return $result;
			}

			if (isset($result['data']) && is_array($result['data'])) {
				$all_properties = array_merge($all_properties, $result['data']);
			}

			// Handle pagination
			if (isset($result['pages']['nextPageExists']) && $result['pages']['nextPageExists'] && isset($result['pages']['nextPageLink'])) {
				// Extract the endpoint relative to the base API URL
				$next_link = $result['pages']['nextPageLink'];
				$endpoint = str_replace($this->api_url, '', $next_link);
			}
			else {
				$endpoint = false;
			}
		}

		return $all_properties;
	}

	/**
	 * Check availability and prices for a property/room
	 */
	public function check_availability($property_id, $room_id, $check_in, $check_out, $guests)
	{
		$body = array(
			'propertyId' => (int)$property_id,
			'roomId' => (int)$room_id,
			'arrival' => $check_in,
			'departure' => $check_out,
			'numAdult' => (int)$guests,
		);

		return $this->request('availability', 'POST', $body);
	}

	/**
	 * Create a booking
	 */
	public function create_booking($booking_data)
	{
		// Prepare data according to Beds24 V2 booking endpoint requirements
		$body = array(
			'bookings' => array(
				$booking_data
			)
		);
		return $this->request('bookings', 'POST', $body);
	}
}
