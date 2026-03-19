<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class Beds24_Frontend
{

	public function __construct()
	{
		add_shortcode('beds24_listings', array($this, 'render_listings_shortcode'));

		add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));

		// AJAX handlers for checking availability and booking
		add_action('wp_ajax_beds24_check_availability', array($this, 'ajax_check_availability'));
		add_action('wp_ajax_nopriv_beds24_check_availability', array($this, 'ajax_check_availability'));

		add_action('wp_ajax_beds24_create_booking', array($this, 'ajax_create_booking'));
		add_action('wp_ajax_nopriv_beds24_create_booking', array($this, 'ajax_create_booking'));
	}

	public function enqueue_scripts()
	{
		wp_enqueue_style('beds24-frontend-css', BEDS24_PLUGIN_URL . 'assets/css/beds24-frontend.css', array(), BEDS24_PLUGIN_VERSION);
		wp_enqueue_script('beds24-frontend-js', BEDS24_PLUGIN_URL . 'assets/js/beds24-frontend.js', array('jquery'), BEDS24_PLUGIN_VERSION, true);

		wp_localize_script('beds24-frontend-js', 'beds24_ajax', array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('beds24_frontend_nonce')
		));
	}

	public function render_listings_shortcode($atts)
	{
		$args = array(
			'post_type' => 'listing',
			'posts_per_page' => -1,
			'post_status' => 'publish'
		);

		$query = new WP_Query($args);

		ob_start();

		if ($query->have_posts()) {
			echo '<div class="beds24-listings-container">';
			while ($query->have_posts()) {
				$query->the_post();
				$this->render_single_listing();
			}
			echo '</div>';
			wp_reset_postdata();
		}
		else {
			echo '<p>No listings found. Please run a sync in the Beds24 settings.</p>';
		}

		return ob_get_clean();
	}

	private function render_single_listing()
	{
		$post_id = get_the_ID();
		$property_id = get_post_meta($post_id, 'beds24_property_id', true);
		$raw_data = get_post_meta($post_id, 'beds24_raw_data', true);
		$room_types = get_post_meta($post_id, 'beds24_room_types', true);

?>
		<div class="beds24-card beds24-shortcode-item" data-property-id="<?php echo esc_attr($property_id); ?>">
			<?php if (has_post_thumbnail()): ?>
				<div class="beds24-card-image">
					<?php the_post_thumbnail('medium_large'); ?>
				</div>
			<?php
		endif; ?>

			<div class="beds24-card-content">
				<h3 class="beds24-card-title"><?php the_title(); ?></h3>
				
				<div class="beds24-card-excerpt">
					<?php echo wp_trim_words(get_the_excerpt(), 20); ?>
				</div>

				<?php if (!empty($room_types) && is_array($room_types)): ?>
					<div class="beds24-rooms-list">
						<?php foreach (array_slice($room_types, 0, 2) as $room): ?>
							<div class="beds24-room-mini">
								<span><?php echo esc_html($room['name']); ?></span>
								<button type="button" class="beds24-btn-text" onclick="openBeds24Booking(<?php echo esc_js($property_id); ?>, <?php echo esc_js($room['id']); ?>)">Book Now</button>
							</div>
						<?php
			endforeach; ?>
					</div>
				<?php
		endif; ?>

				<div class="beds24-card-footer">
					<a href="<?php the_permalink(); ?>" class="beds24-btn">View Property Details</a>
				</div>
			</div>
		</div>
		
		<!-- Booking Modal -->
		<div id="beds24-booking-modal-<?php echo esc_attr($property_id); ?>" class="beds24-modal">
			<div class="beds24-modal-content">
				<span class="beds24-close" onclick="closeBeds24Booking(<?php echo esc_js($property_id); ?>)">&times;</span>
				<div class="beds24-modal-header">
					<h2>Secure Your Booking</h2>
					<p><?php the_title(); ?></p>
				</div>
				
				<form class="beds24-booking-form" data-property-id="<?php echo esc_attr($property_id); ?>">
					<input type="hidden" name="room_id" class="beds24-room-input" value="">
					
					<div class="beds24-form-row">
						<div class="beds24-form-group">
							<label>Arrival Date</label>
							<input type="date" name="check_in" required min="<?php echo date('Y-m-d'); ?>">
						</div>
						
						<div class="beds24-form-group">
							<label>Departure Date</label>
							<input type="date" name="check_out" required min="<?php echo date('Y-m-d', strtotime('+1 day')); ?>">
						</div>
					</div>
					
					<div class="beds24-form-group">
						<label>Number of Guests</label>
						<select name="guests" required>
							<?php for ($i = 1; $i <= 10; $i++): ?>
								<option value="<?php echo $i; ?>"><?php echo $i; ?> <?php echo($i === 1) ? 'Adult' : 'Adults'; ?></option>
							<?php
		endfor; ?>
						</select>
					</div>

					<div class="beds24-availability-result" style="display:none;"></div>
					
					<div class="beds24-form-actions">
						<button type="button" class="beds24-btn beds24-check-btn">Check Availability</button>
					</div>
					
					<div class="beds24-guest-details" style="display:none;">
						<div class="beds24-modal-divider"></div>
						<h3>Guest Information</h3>
						<div class="beds24-form-row">
							<div class="beds24-form-group">
								<label>First Name</label>
								<input type="text" name="first_name" required placeholder="John">
							</div>
							<div class="beds24-form-group">
								<label>Last Name</label>
								<input type="text" name="last_name" required placeholder="Doe">
							</div>
						</div>
						<div class="beds24-form-group">
							<label>Email Address</label>
							<input type="email" name="email" required placeholder="john.doe@example.com">
						</div>
						<button type="submit" class="beds24-btn beds24-submit-btn">Proceed to Confirmation</button>
					</div>
				</form>
			</div>
		</div>
		<?php
	}

	public function ajax_check_availability()
	{
		check_ajax_referer('beds24_frontend_nonce', 'nonce');

		$property_id = isset($_POST['property_id']) ? intval($_POST['property_id']) : 0;
		$room_id = isset($_POST['room_id']) ? intval($_POST['room_id']) : 0;
		$check_in = isset($_POST['check_in']) ? sanitize_text_field($_POST['check_in']) : '';
		$check_out = isset($_POST['check_out']) ? sanitize_text_field($_POST['check_out']) : '';
		$guests = isset($_POST['guests']) ? intval($_POST['guests']) : 1;

		if (!$property_id || !$check_in || !$check_out) {
			wp_send_json_error('Missing required fields.');
		}

		$api = new Beds24_API();
		$result = $api->check_availability($property_id, $room_id, $check_in, $check_out, $guests);

		if (is_wp_error($result)) {
			wp_send_json_error($result->get_error_message());
		}

		wp_send_json_success($result);
	}

	public function ajax_create_booking()
	{
		check_ajax_referer('beds24_frontend_nonce', 'nonce');

		$property_id = isset($_POST['property_id']) ? intval($_POST['property_id']) : 0;
		$room_id = isset($_POST['room_id']) ? intval($_POST['room_id']) : 0;
		$check_in = isset($_POST['check_in']) ? sanitize_text_field($_POST['check_in']) : '';
		$check_out = isset($_POST['check_out']) ? sanitize_text_field($_POST['check_out']) : '';
		$guests = isset($_POST['guests']) ? intval($_POST['guests']) : 1;

		$first_name = isset($_POST['first_name']) ? sanitize_text_field($_POST['first_name']) : '';
		$last_name = isset($_POST['last_name']) ? sanitize_text_field($_POST['last_name']) : '';
		$email = isset($_POST['email']) ? sanitize_email($_POST['email']) : '';

		if (!$property_id || !$check_in || !$check_out || !$first_name || !$last_name || !$email) {
			wp_send_json_error('Missing required fields.');
		}

		$booking_data = array(
			'propertyId' => $property_id,
			'roomId' => $room_id,
			'arrival' => $check_in,
			'departure' => $check_out,
			'numAdult' => $guests,
			'firstName' => $first_name,
			'lastName' => $last_name,
			'email' => $email,
			'status' => '0' // 0 = New booking
		);

		$api = new Beds24_API();
		$result = $api->create_booking($booking_data);

		if (is_wp_error($result)) {
			wp_send_json_error($result->get_error_message());
		}

		wp_send_json_success('Booking successfully created!');
	}
}
