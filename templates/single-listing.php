<?php
/**
 * The template for displaying a single Beds24 Listing.
 */

get_header(); ?>

<main id="primary" class="site-main beds24-single-listing">

	<?php
while (have_posts()):
	the_post();

	$post_id = get_the_ID();
	$property_id = get_post_meta($post_id, 'beds24_property_id', true);
	$room_types = get_post_meta($post_id, 'beds24_room_types', true);
	$raw_data = get_post_meta($post_id, 'beds24_raw_data', true);
?>

		<article id="post-<?php the_ID(); ?>" <?php post_class('beds24-article'); ?>>	
			
			<div class="beds24-listing-header">
				<div class="beds24-container">
					<?php the_title('<h1 class="entry-title">', '</h1>'); ?>
					<?php if (isset($raw_data['address'])): ?>
						<p class="beds24-address"><i class="dashicons dashicons-location"></i> <?php echo esc_html($raw_data['address']); ?></p>
					<?php endif; ?>
				</div>
			</div>

			<div class="beds24-container">
				<div class="beds24-grid">
					<div class="beds24-content-main">
						<?php if (has_post_thumbnail()): ?>
							<div class="beds24-featured-image">
								<?php the_post_thumbnail('full'); ?>
							</div>
						<?php endif; ?>

						<div class="entry-content">
							<?php the_content(); ?>
						</div>
					</div>

					<div class="beds24-content-sidebar">
						<?php if (!empty($room_types) && is_array($room_types)): ?>
							<div class="beds24-rooms-container">
								<h3>Available Room Types</h3>
								<?php foreach ($room_types as $room): ?>
									<div class="beds24-room" data-room-id="<?php echo esc_attr($room['id']); ?>">
										<div class="beds24-room-info">
											<strong><?php echo esc_html($room['name']); ?></strong>
											<?php if (isset($room['maxPeople'])): ?>
												<p class="beds24-room-meta"><i class="dashicons dashicons-groups"></i> Max <?php echo esc_html($room['maxPeople']); ?> Persons</p>
											<?php endif; ?>
										</div>
										<button type="button" class="beds24-btn beds24-book-btn" onclick="openBeds24Booking(<?php echo esc_js($property_id); ?>, <?php echo esc_js($room['id']); ?>)">Book Now</button>
									</div>
								<?php endforeach; ?>
							</div>
						<?php endif; ?>
					</div>
				</div>
			</div>
		</article>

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
								<option value="<?php echo $i; ?>"><?php echo $i; ?> <?php echo ($i === 1) ? 'Adult' : 'Adults'; ?></option>
							<?php endfor; ?>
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
endwhile; ?>

</main>

<style>
/* Local overrides for grid layout not in main CSS yet */
.beds24-container { max-width: 1200px; margin: 0 auto; padding: 0 20px; }
.beds24-grid { display: grid; grid-template-columns: 1fr 350px; gap: 40px; }
.beds24-content-sidebar { position: sticky; top: 20px; align-self: start; }
.beds24-featured-image img { border-radius: var(--beds24-radius); width: 100%; height: auto; margin-bottom: 2rem; }
.beds24-modal-header h2 { margin: 0; font-size: 1.5rem; color: var(--beds24-primary); }
.beds24-modal-header p { margin: 0.25rem 0 1.5rem; color: var(--beds24-secondary); font-weight: 600; }
.beds24-form-row { display: grid; grid-template-columns: 1fr 1fr; gap: 15px; }
.beds24-modal-divider { height: 1px; background: var(--beds24-border); margin: 2rem 0; }
.beds24-form-group select { width: 100%; padding: 0.75rem 1rem; border: 1px solid var(--beds24-border); border-radius: 8px; appearance: none; background: #fbfcfe url("data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' width='24' height='24' viewBox='0 0 24 24' fill='none' stroke='currentColor' stroke-width='2' stroke-linecap='round' stroke-linejoin='round'%3E%3Cpolyline points='6 9 12 15 18 9'%3E%3C/polyline%3E%3C/svg%3E") no-repeat right 1rem center; }

@media (max-width: 900px) {
    .beds24-grid { grid-template-columns: 1fr; }
    .beds24-content-sidebar { position: static; }
}
</style>

<?php
get_footer();
