<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class Beds24_API
{

	private $api_key;
	private $api_url = 'https://api.beds24.com/v2/';

	public function __construct()
	{
		$this->api_key = get_option('beds24_api_key');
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

		// Token is missing or expired, we need to authenticate
		$api_key = get_option('beds24_api_key'); // This could be an Invite Code or a Refresh Token
		if (empty($api_key)) {
			// Fallback to the hardcoded token you provided if the settings page isn't filled out
			$api_key = 'xQN/fUNBFprp960EA4d7i5pSBOi6eefjPITRvTazj0IAcX9kIkSBdWvMIlQckygaderqF59Rj8BToXN/uvBXQ+n78mTRco1Ih3JPr32L29RnrglTufFW6unraPFqzAZT77aFb2HPCaIxGQU+VmIrB7nqIEZEf1dW0+R1KLGXmC0=';
		}

		// First, try using it as a Refresh Token
		$url = $this->api_url . 'authentication/token';
		$args = array(
			'method' => 'GET',
			'headers' => array(
				'refreshToken' => $api_key,
				'Content-Type' => 'application/json',
			),
			'timeout' => 45,
			'sslverify' => false, // Added to prevent local cURL SSL errors
		);

		$response = wp_remote_request($url, $args);

		if (!is_wp_error($response)) {
			$response_code = wp_remote_retrieve_response_code($response);
			if ($response_code < 400) {
				$body = json_decode(wp_remote_retrieve_body($response), true);
				if (isset($body['token']) && isset($body['expiresIn'])) {
					update_option('beds24_access_token', $body['token']);
					update_option('beds24_token_expires', time() + $body['expiresIn']);
					return $body['token'];
				}
			}
		}

		// If we reach here, the above failed. This means either the token is invalid, or it's an Invite Code.
		// Let's attempt to use it as an Invite Code at /authentication/setup
		$setup_url = $this->api_url . 'authentication/setup';
		$setup_args = array(
			'method' => 'GET',
			'headers' => array(
				'code' => $api_key,
				'Content-Type' => 'application/json',
			),
			'timeout' => 45,
			'sslverify' => false,
		);

		$setup_response = wp_remote_request($setup_url, $setup_args);

		if (!is_wp_error($setup_response)) {
			$setup_code = wp_remote_retrieve_response_code($setup_response);
			if ($setup_code < 400) {
				$setup_body = json_decode(wp_remote_retrieve_body($setup_response), true);
				if (isset($setup_body['token']) && isset($setup_body['refreshToken']) && isset($setup_body['expiresIn'])) {
					// We successfully exchanged the Invite Code for a Refresh Token and Access Token!
					// Crucial: Overwrite the settings option with the NEW Refresh Token so it works going forward.
					update_option('beds24_api_key', $setup_body['refreshToken']);

					// Save the access token
					update_option('beds24_access_token', $setup_body['token']);
					update_option('beds24_token_expires', time() + $setup_body['expiresIn']);

					return $setup_body['token'];
				}
			}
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
			return new WP_Error('missing_token', 'Could not obtain a valid Beds24 token. Please check your Refresh Token in settings.');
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
	 * Get properties list
	 */
	public function get_properties()
	{
		return $this->request('properties');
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
	 * Property-level availability (rooms availability aggregated by propertyId).
	 *
	 * This matches the Beds24 endpoint used by your snippet:
	 * /inventory/rooms/availability/?startDate=...&endDate=...&propertyId=...
	 *
	 * @param int    $property_id
	 * @param string $startDate Y-m-d
	 * @param string $endDate   Y-m-d
	 * @return array|WP_Error
	 */
	public function get_property_rooms_availability( $property_id, $startDate, $endDate ) {
		$property_id = absint( $property_id );
		if ( $property_id <= 0 ) {
			return new WP_Error( 'invalid_property_id', 'Invalid Beds24 property id.' );
		}

		$startDate = sanitize_text_field( $startDate );
		$endDate   = sanitize_text_field( $endDate );

		$endpoint = 'inventory/rooms/availability/?startDate=' . rawurlencode( $startDate ) . '&endDate=' . rawurlencode( $endDate ) . '&propertyId=' . $property_id;
		return $this->request( $endpoint, 'GET' );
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
