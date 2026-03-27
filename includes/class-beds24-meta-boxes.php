<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class Beds24_Meta_Boxes
{

	public function __construct()
	{
		add_action('add_meta_boxes', array($this, 'register_meta_boxes'));
		add_action('admin_enqueue_scripts', array($this, 'admin_enqueue_scripts'));
		add_action('save_post_listing', array($this, 'save_meta_boxes'));
		add_action('save_post_beds24_review', array($this, 'save_review_meta_boxes'));
	}

	public function admin_enqueue_scripts($hook)
	{
		global $post;

		if (!$post || 'listing' !== $post->post_type) {
			return;
		}

		wp_enqueue_media();
		wp_enqueue_style('beds24-admin-css', BEDS24_PLUGIN_URL . 'assets/css/beds24-admin.css', array(), BEDS24_PLUGIN_VERSION);
		wp_enqueue_script('beds24-admin-js', BEDS24_PLUGIN_URL . 'assets/js/beds24-admin.js', array('jquery'), time(), true);
	}

	public function register_meta_boxes()
	{
		add_meta_box(
			'beds24_listing_details',
			'Listing Details',
			array($this, 'render_listing_details_meta_box'),
			'listing',
			'normal',
			'high'
		);

		add_meta_box(
			'beds24_property_status',
			'Property Status & Amenities',
			array($this, 'render_property_status_meta_box'),
			'listing',
			'side',
			'default'
		);

		add_meta_box(
			'beds24_property_images',
			'Beds24 Images',
			array($this, 'render_listing_images_meta_box'),
			'listing',
			'normal',
			'low'
		);
 
		add_meta_box(
			'beds24_listing_extra',
			'Extra Information (Subtitle, Policies, Map)',
			array($this, 'render_listing_extra_meta_box'),
			'listing',
			'normal',
			'default'
		);
 
		// Remove legacy beds24_reviews_box from listing
 
		add_meta_box(
			'beds24_review_details',
			'Review Details',
			array($this, 'render_review_details_meta_box'),
			'beds24_review',
			'normal',
			'high'
		);
 
		add_meta_box(
			'beds24_review_author',
			'Author',
			array($this, 'render_review_author_meta_box'),
			'beds24_review',
			'normal',
			'default'
		);
 
		add_meta_box(
			'beds24_house_rules',
			'House Rules (Smoke, Pets, Party, Children, Additional Rules)',
			array($this, 'render_house_rules_meta_box'),
			'listing',
			'normal',
			'default'
		);
	}

	public function render_listing_details_meta_box($post)
	{
		wp_nonce_field('beds24_save_listing_details', 'beds24_listing_details_nonce');

		$price = get_post_meta($post->ID, 'beds24_price', true);
		$bedrooms = get_post_meta($post->ID, 'beds24_bedrooms', true);
		$bathrooms = get_post_meta($post->ID, 'beds24_bathrooms', true);
		$guests = get_post_meta($post->ID, 'beds24_guests', true);
		$location = get_post_meta($post->ID, 'beds24_location', true);
		$collection = get_post_meta($post->ID, 'beds24_collection', true);

		// Booking / pricing fields (from our best-effort extraction + fallback to raw booking config).
		$primary_booking_config = get_post_meta($post->ID, 'beds24_primary_booking_config', true);

		$booking_type = get_post_meta($post->ID, 'beds24_booking_type', true);
		if (empty($booking_type)) {
			$booking_type = $this->first_scalar_from_config(
				is_array($primary_booking_config) ? $primary_booking_config : [],
				array('bookingType', 'booking_type', 'type', 'name')
			);
		}
		if (empty($booking_type)) {
			$booking_type = 'Night';
		}

		$instant_booking = get_post_meta($post->ID, 'beds24_instant_booking', true);
		if (empty($instant_booking)) {
			$instant_booking = $this->to_yes_no(
				$this->first_scalar_from_config(
					is_array($primary_booking_config) ? $primary_booking_config : [],
					array('instantBooking', 'instant_booking', 'isInstantBooking', 'instantBookingEnabled')
				)
			);
		}
		if (empty($instant_booking)) {
			$instant_booking = 'no';
		}

		$after_price_label = get_post_meta($post->ID, 'beds24_after_price_label', true);
		if (empty($after_price_label) && is_array($primary_booking_config)) {
			$after_price_label = $this->first_scalar_from_config(
				$primary_booking_config,
				array('afterPriceLabel', 'after_price_label', 'unitLabelAfterPrice', 'unit_label_after_price', 'afterLabel')
			);
			if (empty($after_price_label) && isset($primary_booking_config['pricing']) && is_array($primary_booking_config['pricing'])) {
				$after_price_label = $this->first_scalar_from_config(
					$primary_booking_config['pricing'],
					array('afterPriceLabel', 'after_price_label', 'unitLabelAfterPrice', 'unit_label_after_price', 'afterLabel')
				);
			}
		}

		$base_price = get_post_meta($post->ID, 'beds24_price', true);
		if (empty($base_price) && is_array($primary_booking_config)) {
			$fallback_price = $this->first_scalar_from_config(
				$primary_booking_config,
				array('price', 'unitPrice', 'unit_price', 'basePrice', 'base_price', 'nightPrice', 'night_price')
			);
			if (empty($fallback_price) && isset($primary_booking_config['pricing']) && is_array($primary_booking_config['pricing'])) {
				$fallback_price = $this->first_scalar_from_config(
					$primary_booking_config['pricing'],
					array('price', 'unitPrice', 'unit_price', 'basePrice', 'base_price', 'nightPrice', 'night_price')
				);
			}
			if (!empty($fallback_price)) {
				$base_price = (string) $fallback_price;
				$price = $base_price;
			}
		}

		$weekend_unit_price = get_post_meta($post->ID, 'beds24_weekend_unit_price', true);
		if (empty($weekend_unit_price) && is_array($primary_booking_config)) {
			$weekend_unit_price = $this->first_scalar_from_config(
				$primary_booking_config,
				array('weekendUnitPrice', 'weekend_unit_price', 'weekendPrice', 'weekend_price')
			);
			if (empty($weekend_unit_price) && isset($primary_booking_config['pricing']) && is_array($primary_booking_config['pricing'])) {
				$weekend_unit_price = $this->first_scalar_from_config(
					$primary_booking_config['pricing'],
					array('weekendUnitPrice', 'weekend_unit_price', 'weekendPrice', 'weekend_price')
				);
			}
		}

		$weekend_days = get_post_meta($post->ID, 'beds24_weekend_days', true);
		if (empty($weekend_days) && is_array($primary_booking_config)) {
			$raw_weekend_days = $this->first_scalar_from_config(
				$primary_booking_config,
				array('weekendDays', 'weekend_days', 'weekendDay')
			);
			$weekend_days = $this->normalize_weekend_days($raw_weekend_days);
		}
		if (empty($weekend_days)) {
			$weekend_days = 'sat_sun';
		}

		$weekly_unit_price = get_post_meta($post->ID, 'beds24_weekly_unit_price', true);
		if (empty($weekly_unit_price) && is_array($primary_booking_config)) {
			$weekly_unit_price = $this->first_scalar_from_config(
				$primary_booking_config,
				array('weeklyUnitPrice', 'weekly_unit_price', 'weeklyPrice', 'weekly_price')
			);
			if (empty($weekly_unit_price) && isset($primary_booking_config['pricing']) && is_array($primary_booking_config['pricing'])) {
				$weekly_unit_price = $this->first_scalar_from_config(
					$primary_booking_config['pricing'],
					array('weeklyUnitPrice', 'weekly_unit_price', 'weeklyPrice', 'weekly_price')
				);
			}
		}

		$monthly_unit_price = get_post_meta($post->ID, 'beds24_monthly_unit_price', true);
		if (empty($monthly_unit_price) && is_array($primary_booking_config)) {
			$monthly_unit_price = $this->first_scalar_from_config(
				$primary_booking_config,
				array('monthlyUnitPrice', 'monthly_unit_price', 'monthlyPrice', 'monthly_price')
			);
			if (empty($monthly_unit_price) && isset($primary_booking_config['pricing']) && is_array($primary_booking_config['pricing'])) {
				$monthly_unit_price = $this->first_scalar_from_config(
					$primary_booking_config['pricing'],
					array('monthlyUnitPrice', 'monthly_unit_price', 'monthlyPrice', 'monthly_price')
				);
			}
		}

		$allow_additional_guests = get_post_meta($post->ID, 'beds24_allow_additional_guests', true);
		if (empty($allow_additional_guests) && is_array($primary_booking_config)) {
			$allow_additional_guests = $this->to_yes_no(
				$this->first_scalar_from_config(
					$primary_booking_config,
					array('allowAdditionalGuests', 'allow_additional_guests', 'additionalGuestsEnabled')
				)
			);
		}
		if (empty($allow_additional_guests)) {
			$allow_additional_guests = 'no';
		}

		$additional_guest_price = get_post_meta($post->ID, 'beds24_additional_guest_price', true);
		if (empty($additional_guest_price) && is_array($primary_booking_config)) {
			$additional_guest_price = $this->first_scalar_from_config(
				$primary_booking_config,
				array('additionalGuestPrice', 'additional_guest_price', 'extraGuestPrice', 'extra_guest_price')
			);
			if (empty($additional_guest_price) && isset($primary_booking_config['pricing']) && is_array($primary_booking_config['pricing'])) {
				$additional_guest_price = $this->first_scalar_from_config(
					$primary_booking_config['pricing'],
					array('additionalGuestPrice', 'additional_guest_price', 'extraGuestPrice', 'extra_guest_price')
				);
			}
		}

		$additional_guests_allowed = get_post_meta($post->ID, 'beds24_additional_guests_allowed', true);
		if (empty($additional_guests_allowed) && is_array($primary_booking_config)) {
			$additional_guests_allowed = $this->first_scalar_from_config(
				$primary_booking_config,
				array('additionalGuestsAllowed', 'additional_guests_allowed', 'maxAdditionalGuests', 'max_additional_guests')
			);
		}
 
		$checkin_after = get_post_meta($post->ID, 'beds24_checkin_after', true) ?: '04:00 PM';
		$checkout_before = get_post_meta($post->ID, 'beds24_checkout_before', true) ?: '11:00 AM';

		?>
		<table class="form-table">
			<tr>
				<th><label for="beds24_booking_type">Booking Type</label></th>
				<td>
					<select name="beds24_booking_type" id="beds24_booking_type">
						<?php
						$booking_type_options = array('Night' => 'Night', 'Day' => 'Day', 'Hour' => 'Hour');
						foreach ($booking_type_options as $opt_value => $opt_label) {
							printf(
								'<option value="%s" %s>%s</option>',
								esc_attr($opt_value),
								selected($booking_type, $opt_value, false) ? 'selected="selected"' : '',
								esc_html($opt_label)
							);
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="beds24_price">Price (e.g., $420 / night)</label></th>
				<td><input type="text" name="beds24_price" id="beds24_price" value="<?php echo esc_attr($price); ?>"
						class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_instant_booking">Instant booking</label></th>
				<td>
					<label style="display:inline-block;">
						<input type="checkbox" name="beds24_instant_booking" id="beds24_instant_booking" value="yes" <?php echo ('yes' === $instant_booking) ? 'checked="checked"' : ''; ?>>
						Allow instant booking for this place
					</label>
				</td>
			</tr>
			<tr>
				<th><label for="beds24_after_price_label">After price label (e.g., Night / Ht)</label></th>
				<td>
					<input type="text" name="beds24_after_price_label" id="beds24_after_price_label"
						value="<?php echo esc_attr($after_price_label); ?>" class="regular-text"
						placeholder="Leave empty to use theme default">
				</td>
			</tr>
			<tr>
				<th><label for="beds24_bedrooms">Number of Bedrooms</label></th>
				<td><input type="number" name="beds24_bedrooms" id="beds24_bedrooms" value="<?php echo esc_attr($bedrooms); ?>"
						class="small-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_bathrooms">Number of Bathrooms</label></th>
				<td><input type="number" name="beds24_bathrooms" id="beds24_bathrooms"
						value="<?php echo esc_attr($bathrooms); ?>" step="0.5" class="small-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_guests">Max Guests</label></th>
				<td><input type="number" name="beds24_guests" id="beds24_guests" value="<?php echo esc_attr($guests); ?>"
						class="small-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_location">Location / Neighborhood</label></th>
				<td><input type="text" name="beds24_location" id="beds24_location" value="<?php echo esc_attr($location); ?>"
						class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_collection">Collection Type (e.g., Elite Collection)</label></th>
				<td><input type="text" name="beds24_collection" id="beds24_collection"
						value="<?php echo esc_attr($collection); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_checkin_after">Check-in After</label></th>
				<td><input type="text" name="beds24_checkin_after" id="beds24_checkin_after"
						value="<?php echo esc_attr($checkin_after); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_checkout_before">Check-out Before</label></th>
				<td><input type="text" name="beds24_checkout_before" id="beds24_checkout_before"
						value="<?php echo esc_attr($checkout_before); ?>" class="regular-text"></td>
			</tr>
		</table>

		<hr>

		<h3>Weekend & Long-term Pricing</h3>
		<table class="form-table">
			<tr>
				<th><label for="beds24_weekend_unit_price">Weekends unit price</label></th>
				<td><input type="number" step="0.01" name="beds24_weekend_unit_price" id="beds24_weekend_unit_price"
						value="<?php echo esc_attr($weekend_unit_price); ?>" class="small-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_weekend_days">Select weekend pricing days</label></th>
				<td>
					<select name="beds24_weekend_days" id="beds24_weekend_days">
						<option value="sat_sun" <?php selected($weekend_days, 'sat_sun'); ?>>Saturday and Sunday</option>
						<option value="sat" <?php selected($weekend_days, 'sat'); ?>>Saturday</option>
						<option value="sun" <?php selected($weekend_days, 'sun'); ?>>Sunday</option>
					</select>
				</td>
			</tr>
			<tr>
				<th><label for="beds24_weekly_unit_price">Weekly (7 nights) unit price</label></th>
				<td><input type="number" step="0.01" name="beds24_weekly_unit_price" id="beds24_weekly_unit_price"
						value="<?php echo esc_attr($weekly_unit_price); ?>" class="small-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_monthly_unit_price">Monthly (30 nights) unit price</label></th>
				<td><input type="number" step="0.01" name="beds24_monthly_unit_price" id="beds24_monthly_unit_price"
						value="<?php echo esc_attr($monthly_unit_price); ?>" class="small-text"></td>
			</tr>
		</table>

		<hr>

		<h3>Additional Guests</h3>
		<table class="form-table">
			<tr>
				<th><label>Allow additional guests</label></th>
				<td>
					<label style="display:inline-block; margin-right:15px;">
						<input type="radio" name="beds24_allow_additional_guests" value="yes" <?php checked($allow_additional_guests, 'yes'); ?>>
						Yes
					</label>
					<label style="display:inline-block;">
						<input type="radio" name="beds24_allow_additional_guests" value="no" <?php checked($allow_additional_guests, 'no'); ?>>
						No
					</label>
				</td>
			</tr>
			<tr>
				<th><label for="beds24_additional_guest_price">Additional guests price (for 1 extra guest)</label></th>
				<td><input type="number" step="0.01" name="beds24_additional_guest_price" id="beds24_additional_guest_price"
						value="<?php echo esc_attr($additional_guest_price); ?>" class="small-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_additional_guests_allowed">No of guests (additional guests allowed)</label></th>
				<td><input type="number" name="beds24_additional_guests_allowed" id="beds24_additional_guests_allowed"
						value="<?php echo esc_attr($additional_guests_allowed); ?>" class="small-text"></td>
			</tr>
		</table>
		<?php
	}

	/**
	 * Render synced property images (downloaded via Beds24 image sync).
	 *
	 * The sync process stores a URL => attachment_id mapping in `beds24_saved_images`.
	 *
	 * @param WP_Post $post
	 * @return void
	 */
	public function render_listing_images_meta_box($post)
	{
		$saved_images = get_post_meta($post->ID, 'beds24_saved_images', true);
		if (!is_array($saved_images)) {
			$saved_images = array();
		}

		$featured_id = (int) get_post_thumbnail_id($post->ID);

		$images = array();
		foreach ($saved_images as $pic_url => $attachment_id) {
			$attachment_id = (int) $attachment_id;
			if ($attachment_id <= 0) {
				continue;
			}
			$images[] = array(
				'id' => $attachment_id,
				'url' => (string) $pic_url,
			);
		}

		?>
		<div class="beds24-images-meta-box">
			<p>
				<strong>Managed Beds24 images</strong>
				<br />
				Select images to keep on this listing and choose which one should be the featured image.
				Unselecting an image removes it from the listing metadata (it will sync again next time if Beds24 still returns
				it).
			</p>

			<?php
			$sync_url = wp_nonce_url(
				admin_url(
					'admin-post.php?action=beds24_manual_sync&sync_type=images&beds24_post_id=' . (int) $post->ID . '&beds24_force_replace=1'
				),
				'beds24_manual_sync_nonce',
				'beds24_nonce'
			);
			?>
			<a class="button button-secondary" href="<?php echo esc_url($sync_url); ?>">
				Sync Images From API (Replace)
			</a>

			<hr />

			<div style="margin-bottom:12px;">
				<button type="button" class="button button-primary" id="beds24-add-images">
					Add Images From Media Library
				</button>
				<input type="hidden" name="beds24_manual_image_ids" id="beds24_manual_image_ids" value="" />
			</div>
			<p style="margin-top:6px; color:#666;">
				Select images from your media library. They will be attached to this listing after you click
				<strong>Update</strong>.
			</p>

			<hr />

			<?php if (empty($images)): ?>
				<p>No synced images yet for this listing.</p>
			<?php else: ?>
				<input type="hidden" name="beds24_images_keep_submitted" value="1" />
				<div style="display:flex; flex-wrap:wrap; gap:12px; align-items:flex-start;">
					<?php foreach ($images as $img): ?>
						<?php
						$id = (int) $img['id'];
						?>
						<div style="border:1px solid #ccd0d4; padding:10px; border-radius:6px; width:190px; background:#fff;">
							<label style="display:block; margin-bottom:6px; font-weight:600;">
								<input type="checkbox" name="beds24_keep_image_ids[]" value="<?php echo esc_attr($id); ?>"
									checked="checked" />
								Keep
							</label>

							<label style="display:block; margin-bottom:8px; font-size:12px;">
								<input type="radio" name="beds24_featured_image_id" value="<?php echo esc_attr($id); ?>" <?php echo checked($featured_id, $id, false); ?> />
								Set featured
							</label>

							<div>
								<?php echo wp_get_attachment_image($id, array(180, 120), false, array('style' => 'width:100%; height:auto;')); ?>
							</div>
						</div>
					<?php endforeach; ?>
				</div>
			<?php endif; ?>
		</div>
		<?php
	}

	public function render_property_status_meta_box($post)
	{
		$statuses = array(
			'guest_favorite' => 'Guest Favorite',
			'business_ready' => 'Business Ready',
			'new_addition' => 'New Addition',
			'verified_layout' => 'Verified Layout',
			'superhost' => 'Superhost Property',
		);

		$saved_statuses = get_post_meta($post->ID, 'beds24_statuses', true) ?: array();

		echo '<h4>Status Badges</h4>';
		foreach ($statuses as $key => $label) {
			$checked = in_array($key, $saved_statuses) ? 'checked' : '';
			echo '<label style="display:block; margin-bottom:5px;"><input type="checkbox" name="beds24_statuses[]" value="' . esc_attr($key) . '" ' . $checked . '> ' . esc_html($label) . '</label>';
		}

		echo '<hr>';

		echo '<h4>Amenities</h4>';

		// Custom Search Box for Amenities
		?>
		<div class="beds24-amenities-search-container">
			<input type="text" class="beds24-amenities-search" placeholder="Search Amenities..." />
		</div>

		<div class="beds24-amenities-list">
			<?php
			$amenities = get_terms(array(
				'taxonomy' => 'amenity',
				'hide_empty' => false,
			));

			$selected_amenities = wp_get_object_terms($post->ID, 'amenity', array('fields' => 'ids'));

			if (!is_wp_error($amenities) && !empty($amenities)) {
				foreach ($amenities as $term) {
					$checked = in_array($term->term_id, $selected_amenities) ? 'checked' : '';
					echo '<label class="beds24-amenity-item">';
					echo '<input type="checkbox" name="tax_input[amenity][]" value="' . esc_attr($term->term_id) . '" ' . $checked . '> ';
					echo '<span>' . esc_html($term->name) . '</span>';
					echo '</label>';
				}
			} else {
				echo '<p>No amenities found. <a href="' . admin_url('edit-tags.php?taxonomy=amenity&post_type=listing') . '">Add some</a></p>';
			}
			?>
		</div>

		<?php
		// Primary Amenity Selection
		$primary_amenity = get_post_meta($post->ID, 'beds24_primary_amenity', true);
		?>
		<div class="beds24-primary-amenity-container">
			<label for="beds24_primary_amenity">SELECT THE PRIMARY AMENITIES</label>
			<select name="beds24_primary_amenity" id="beds24_primary_amenity">
				<option value="">None</option>
				<?php
				if (!is_wp_error($amenities) && !empty($amenities)) {
					foreach ($amenities as $term) {
						echo '<option value="' . esc_attr($term->term_id) . '" ' . selected($primary_amenity, $term->term_id, false) . '>' . esc_html($term->name) . '</option>';
					}
				}
				?>
			</select>
		</div>
		<?php
	}
 
	public function render_listing_extra_meta_box($post)
	{
		$subtitle = get_post_meta($post->ID, 'beds24_subtitle', true);
		$privacy_policy = get_post_meta($post->ID, 'beds24_privacy_policy', true);
		$latitude = get_post_meta($post->ID, 'beds24_latitude', true);
		$longitude = get_post_meta($post->ID, 'beds24_longitude', true);
		?>
		<table class="form-table">
			<tr>
				<th><label for="beds24_subtitle">Sub Title</label></th>
				<td><input type="text" name="beds24_subtitle" id="beds24_subtitle" value="<?php echo esc_attr($subtitle); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_latitude">Latitude</label></th>
				<td><input type="text" name="beds24_latitude" id="beds24_latitude" value="<?php echo esc_attr($latitude); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_longitude">Longitude</label></th>
				<td><input type="text" name="beds24_longitude" id="beds24_longitude" value="<?php echo esc_attr($longitude); ?>" class="regular-text"></td>
			</tr>
			<tr>
				<th><label for="beds24_privacy_policy">Privacy Policy Content</label></th>
				<td>
					<?php wp_editor($privacy_policy, 'beds24_privacy_policy', array('textarea_rows' => 5)); ?>
				</td>
			</tr>
			<?php $cancellation_policy = get_post_meta($post->ID, 'beds24_cancellation_policy', true); ?>
			<tr>
				<th><label for="beds24_cancellation_policy">Cancellation Policy</label></th>
				<td>
					<?php wp_editor($cancellation_policy, 'beds24_cancellation_policy', array('textarea_rows' => 5)); ?>
				</td>
			</tr>
		</table>
		<?php
	}
 
	public function render_house_rules_meta_box($post) {
		$smoke = get_post_meta($post->ID, 'beds24_smoke_allowed', true) ?: '0';
		$pets = get_post_meta($post->ID, 'beds24_pets_allowed', true) ?: '0';
		$party = get_post_meta($post->ID, 'beds24_party_allowed', true) ?: '0';
		$children = get_post_meta($post->ID, 'beds24_children_allowed', true) ?: '0';
		$additional_rules = get_post_meta($post->ID, 'beds24_additional_rules', true);
 
		?>
		<table class="form-table">
			<tr>
				<th><label>Smoking Allowed?</label></th>
				<td>
					<label><input type="radio" name="beds24_smoke_allowed" value="1" <?php checked($smoke, '1'); ?>> Yes</label> &nbsp;
					<label><input type="radio" name="beds24_smoke_allowed" value="0" <?php checked($smoke, '0'); ?>> No</label>
				</td>
			</tr>
			<tr>
				<th><label>Pets Allowed?</label></th>
				<td>
					<label><input type="radio" name="beds24_pets_allowed" value="1" <?php checked($pets, '1'); ?>> Yes</label> &nbsp;
					<label><input type="radio" name="beds24_pets_allowed" value="0" <?php checked($pets, '0'); ?>> No</label>
				</td>
			</tr>
			<tr>
				<th><label>Party Allowed?</label></th>
				<td>
					<label><input type="radio" name="beds24_party_allowed" value="1" <?php checked($party, '1'); ?>> Yes</label> &nbsp;
					<label><input type="radio" name="beds24_party_allowed" value="0" <?php checked($party, '0'); ?>> No</label>
				</td>
			</tr>
			<tr>
				<th><label>Children Allowed?</label></th>
				<td>
					<label><input type="radio" name="beds24_children_allowed" value="1" <?php checked($children, '1'); ?>> Yes</label> &nbsp;
					<label><input type="radio" name="beds24_children_allowed" value="0" <?php checked($children, '0'); ?>> No</label>
				</td>
			</tr>
			<tr>
				<th><label for="beds24_additional_rules">Additional Rules</label></th>
				<td>
					<textarea name="beds24_additional_rules" id="beds24_additional_rules" rows="5" class="large-text"><?php echo esc_textarea($additional_rules); ?></textarea>
				</td>
			</tr>
		</table>
		<?php
	}
 
	public function render_review_details_meta_box($post)
	{
		wp_nonce_field('beds24_save_review_details', 'beds24_review_details_nonce');

		$display_type = get_post_meta($post->ID, 'beds24_review_display_type', true) ?: 'listing';
		$listing_id = get_post_meta($post->ID, 'beds24_review_listing_id', true);
		$rating = get_post_meta($post->ID, 'beds24_review_rating', true) ?: '5';

		$listings = get_posts(array(
			'post_type' => 'listing',
			'posts_per_page' => -1,
			'orderby' => 'title',
			'order' => 'ASC',
		));
		?>
		<table class="form-table">
			<tr>
				<th><label>Where to display</label></th>
				<td>
					<label><input type="radio" name="beds24_review_display_type" value="experience" <?php checked($display_type, 'experience'); ?>> Experience Detail Page</label><br>
					<label><input type="radio" name="beds24_review_display_type" value="listing" <?php checked($display_type, 'listing'); ?>> Listing Detail Page</label><br>
					<label><input type="radio" name="beds24_review_display_type" value="host" <?php checked($display_type, 'host'); ?>> Host Profile</label><br>
					<label><input type="radio" name="beds24_review_display_type" value="renter" <?php checked($display_type, 'renter'); ?>> Renter Profile</label>
				</td>
			</tr>
			<tr>
				<th><label>Select a Listing</label></th>
				<td>
					<select name="beds24_review_listing_id" class="regular-text">
						<option value="">-- Select Listing --</option>
						<?php foreach ($listings as $listing): ?>
							<option value="<?php echo $listing->ID; ?>" <?php selected($listing_id, $listing->ID); ?>>
								<?php echo esc_html($listing->post_title); ?>
							</option>
						<?php endforeach; ?>
					</select>
				</td>
			</tr>
			<tr>
				<th><label>Rating</label></th>
				<td>
					<select name="beds24_review_rating">
						<?php for ($i = 1; $i <= 5; $i++): ?>
							<option value="<?php echo $i; ?>" <?php selected($rating, $i); ?>>
								<?php echo $i; ?> Star<?php echo $i > 1 ? 's' : ''; ?>
							</option>
						<?php endfor; ?>
					</select>
				</td>
			</tr>
		</table>
		<?php
	}

	public function render_review_author_meta_box($post)
	{
		$author_user_id = get_post_meta($post->ID, 'beds24_reviewer_user_id', true);
		?>
		<p>
			<label><strong>Select User:</strong></label><br>
			<?php
			wp_dropdown_users(array(
				'name' => 'beds24_reviewer_user_id',
				'selected' => $author_user_id,
				'show_option_none' => '-- Select User --',
				'class' => 'regular-text',
			));
			?>
		</p>
		<?php
	}

	public function save_review_meta_boxes($post_id)
	{
		if (!isset($_POST['beds24_review_details_nonce']) || !wp_verify_nonce($_POST['beds24_review_details_nonce'], 'beds24_save_review_details')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		$fields = array(
			'beds24_review_display_type',
			'beds24_review_listing_id',
			'beds24_review_rating',
			'beds24_reviewer_user_id',
		);

		foreach ($fields as $field) {
			if (isset($_POST[$field])) {
				update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
			}
		}
	}

	public function save_meta_boxes($post_id)
	{
		if (!isset($_POST['beds24_listing_details_nonce']) || !wp_verify_nonce($_POST['beds24_listing_details_nonce'], 'beds24_save_listing_details')) {
			return;
		}

		if (defined('DOING_AUTOSAVE') && DOING_AUTOSAVE) {
			return;
		}

		if (!current_user_can('edit_post', $post_id)) {
			return;
		}

		$fields = array(
			'beds24_price',
			'beds24_bedrooms',
			'beds24_bathrooms',
			'beds24_guests',
			'beds24_location',
			'beds24_collection',
			'beds24_booking_type',
			'beds24_after_price_label',
			'beds24_weekend_unit_price',
			'beds24_weekend_days',
			'beds24_weekly_unit_price',
			'beds24_monthly_unit_price',
			'beds24_additional_guest_price',
			'beds24_additional_guests_allowed',
			'beds24_checkin_after',
			'beds24_checkout_before',
			'beds24_subtitle',
			'beds24_latitude',
			'beds24_longitude',
			'beds24_smoke_allowed',
			'beds24_pets_allowed',
			'beds24_party_allowed',
			'beds24_children_allowed',
			'beds24_additional_rules',
		);

		foreach ($fields as $field) {
			if (isset($_POST[$field])) {
				update_post_meta($post_id, $field, sanitize_text_field($_POST[$field]));
			}
		}

		// Checkbox / radio fields.
		$instant_booking = isset($_POST['beds24_instant_booking']) ? 'yes' : 'no';
		update_post_meta($post_id, 'beds24_instant_booking', sanitize_text_field($instant_booking));

		$allow_additional_guests = isset($_POST['beds24_allow_additional_guests']) ? sanitize_text_field($_POST['beds24_allow_additional_guests']) : 'no';
		update_post_meta($post_id, 'beds24_allow_additional_guests', sanitize_text_field($allow_additional_guests));
 
		// Save Privacy Policy & Cancellation Policy (handle HTML from editor)
		if (isset($_POST['beds24_privacy_policy'])) {
			update_post_meta($post_id, 'beds24_privacy_policy', wp_kses_post($_POST['beds24_privacy_policy']));
		}
		if (isset($_POST['beds24_cancellation_policy'])) {
			update_post_meta($post_id, 'beds24_cancellation_policy', wp_kses_post($_POST['beds24_cancellation_policy']));
		}
 
		// Save Statuses
		$statuses = isset($_POST['beds24_statuses']) ? array_map('sanitize_text_field', $_POST['beds24_statuses']) : array();
		update_post_meta($post_id, 'beds24_statuses', $statuses);

		// Save Amenities
		$amenities = isset($_POST['beds24_amenities']) ? array_map('sanitize_text_field', $_POST['beds24_amenities']) : array();
		update_post_meta($post_id, 'beds24_amenities', $amenities);

		// ---- Image metadata management (Beds24 synced images) ----
		$saved_images = get_post_meta($post_id, 'beds24_saved_images', true);
		if (!is_array($saved_images)) {
			$saved_images = array();
		}

		$existing_featured_id = (int) get_post_thumbnail_id($post_id);
		$attachment_ids = array();
		foreach ($saved_images as $pic_url => $attachment_id) {
			$attachment_ids[] = (int) $attachment_id;
		}
		$attachment_ids = array_values(array_filter(array_unique($attachment_ids)));

		// Keep/remove: unselecting removes from `beds24_saved_images` for this listing.
		if (isset($_POST['beds24_images_keep_submitted'])) {
			$keep_ids_raw = isset($_POST['beds24_keep_image_ids']) && is_array($_POST['beds24_keep_image_ids']) ? $_POST['beds24_keep_image_ids'] : array();
			$keep_ids = array_map('absint', $keep_ids_raw);
			$keep_ids = array_values(array_filter(array_unique($keep_ids)));

			$new_saved_images = array();
			foreach ($saved_images as $pic_url => $attachment_id) {
				$attachment_id = (int) $attachment_id;
				if (in_array($attachment_id, $keep_ids, true)) {
					$new_saved_images[$pic_url] = $attachment_id;
				}
			}

			update_post_meta($post_id, 'beds24_saved_images', $new_saved_images);
			$saved_images = $new_saved_images;
		}

		// Rebuild attachment ids after any keep/remove filtering.
		$attachment_ids = array();
		foreach ($saved_images as $pic_url => $attachment_id) {
			$attachment_ids[] = (int) $attachment_id;
		}
		$attachment_ids = array_values(array_filter(array_unique($attachment_ids)));

		// If featured was removed from the listing, fix featured.
		if ($existing_featured_id > 0 && !in_array($existing_featured_id, $attachment_ids, true)) {
			delete_post_thumbnail($post_id);
			$existing_featured_id = 0;
		}
		if ($existing_featured_id === 0 && !empty($attachment_ids)) {
			set_post_thumbnail($post_id, $attachment_ids[0]);
			$existing_featured_id = (int) $attachment_ids[0];
		}

		// Manual add: attach images selected via Media Library.
		$manual_ids_raw = isset($_POST['beds24_manual_image_ids']) ? sanitize_text_field($_POST['beds24_manual_image_ids']) : '';
		if (!empty($manual_ids_raw)) {
			$ids = explode(',', $manual_ids_raw);
			$ids = array_map('absint', $ids);
			$ids = array_values(array_filter(array_unique($ids)));

			foreach ($ids as $attachment_id) {
				$url = wp_get_attachment_url($attachment_id);
				if ($url) {
					// Deduplicate: if already attached via same URL, skip.
					if (isset($saved_images[$url]) && absint($saved_images[$url]) > 0) {
						continue;
					}
					$saved_images[$url] = $attachment_id;
					$attachment_ids[] = $attachment_id;
				}
			}

			update_post_meta($post_id, 'beds24_saved_images', $saved_images);
			$attachment_ids = array_values(array_filter(array_unique($attachment_ids)));

			// If there's no featured image yet, use the first selected one.
			if ($existing_featured_id === 0 && !empty($ids)) {
				set_post_thumbnail($post_id, $ids[0]);
				$existing_featured_id = (int) $ids[0];
			}
		}

		// Featured selection from the UI thumbnails (radio buttons).
		if (isset($_POST['beds24_featured_image_id'])) {
			$featured_image_id = absint($_POST['beds24_featured_image_id']);
			if ($featured_image_id > 0 && in_array($featured_image_id, $attachment_ids, true)) {
				set_post_thumbnail($post_id, $featured_image_id);
			}
		}
	}

	/**
	 * @param array $config
	 * @param array $keys
	 * @return string|null
	 */
	private function first_scalar_from_config($config, array $keys)
	{
		if (empty($config) || !is_array($config)) {
			return null;
		}
		foreach ($keys as $key) {
			if (isset($config[$key]) && $config[$key] !== '' && !is_array($config[$key])) {
				return (string) $config[$key];
			}
		}
		return null;
	}

	/**
	 * @param mixed $value
	 * @return string|null 'yes'|'no' or null
	 */
	private function to_yes_no($value)
	{
		if (is_bool($value)) {
			return $value ? 'yes' : 'no';
		}
		if ($value === null) {
			return null;
		}
		$v = strtolower(trim((string) $value));
		if (in_array($v, array('1', 'true', 'yes', 'y'), true)) {
			return 'yes';
		}
		if (in_array($v, array('0', 'false', 'no', 'n'), true)) {
			return 'no';
		}
		return null;
	}

	/**
	 * Normalize weekend days to one of: sat_sun|sat|sun
	 *
	 * @param mixed $raw
	 * @return string|null
	 */
	private function normalize_weekend_days($raw)
	{
		if (is_array($raw)) {
			$days = array_map('strtolower', $raw);
			if (in_array('saturday', $days, true) && in_array('sunday', $days, true)) {
				return 'sat_sun';
			}
			if (in_array('saturday', $days, true)) {
				return 'sat';
			}
			if (in_array('sunday', $days, true)) {
				return 'sun';
			}
			return null;
		}

		if ($raw === null) {
			return null;
		}

		$s = strtolower((string) $raw);
		$has_sat = strpos($s, 'sat') !== false;
		$has_sun = strpos($s, 'sun') !== false;
		if ($has_sat && $has_sun) {
			return 'sat_sun';
		}
		if ($has_sat) {
			return 'sat';
		}
		if ($has_sun) {
			return 'sun';
		}

		return null;
	}
}
