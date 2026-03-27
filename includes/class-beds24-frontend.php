<?php
if (!defined('ABSPATH')) {
	exit; // Exit if accessed directly.
}

class Beds24_Frontend
{

	public function __construct()
	{

		add_shortcode('searchbar_main', array($this, 'searchbar_main_shortcode'));

		add_shortcode('beds24_listings', array($this, 'beds24_listing_shortcode'));

		add_action('wp_enqueue_scripts', array($this, 'enqueue_scripts'));

	}

	public function enqueue_scripts()
	{

		wp_enqueue_script(
			'tailwind',
			'https://cdn.tailwindcss.com',
			[],
			null,
			false
		);

		wp_enqueue_style(
			'material-symbols',
			'https://fonts.googleapis.com/css2?family=Material+Symbols+Outlined:wght,FILL@100..700,0..1&display=swap',
			[],
			null
		);
 
		wp_enqueue_style(
			'swiper-css',
			'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
			[],
			'11.0.0'
		);
 
		wp_enqueue_script(
			'swiper-js',
			'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
			[],
			'11.0.0',
			true
		);
 
		wp_enqueue_style('beds24-frontend-css', BEDS24_PLUGIN_URL . 'assets/css/beds24-frontend.css', array(), time());

		wp_enqueue_script('beds24-frontend-js', BEDS24_PLUGIN_URL . 'assets/js/beds24-frontend.js', array('jquery', 'swiper-js'), time(), true);


		wp_localize_script('beds24-frontend-js', 'beds24_ajax', array(
			'ajax_url' => admin_url('admin-ajax.php'),
			'nonce' => wp_create_nonce('beds24_frontend_nonce')
		));

	}

	public function searchbar_main_shortcode()
	{
		ob_start();
		?>
		<div class="rs-booking-container">
			<div class="search-bar">
				<div class="search-field" onclick="toggleDropdown(event, 'locationDropdown')">
					<div class="field-content">
						<span class="placeholder-text">Where to go?</span>
						<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"
							stroke-linecap="round" stroke-linejoin="round" class="drop-icon">
							<circle cx="11" cy="11" r="8"></circle>
							<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
						</svg>
					</div>

					<div class="dropdown-menu" id="locationDropdown">
						<input type="text" placeholder="Where to go?" class="location-search-input"
							onclick="event.stopPropagation()">
						<ul class="location-list">
							<li class="active">300 Front Luxury Condos</li>
							<li>Jarvis District Suites</li>
							<li>Neptune Fort York Suites</li>
							<li>RivetStays - Dan Leckie</li>
							<li>RivetStays - The Atmos</li>
							<li>RivetStays - The Britt</li>
							<li>RivetStays - The Fly Luxury Suites</li>
						</ul>
					</div>
				</div>

				<div class="divider"></div>

				<div class="search-field date-field" onclick="toggleDropdown(event, 'calendarDropdown')">
					<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
						stroke-linecap="round" stroke-linejoin="round" class="icon">
						<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
						<line x1="16" y1="2" x2="16" y2="6"></line>
						<line x1="8" y1="2" x2="8" y2="6"></line>
						<line x1="3" y1="10" x2="21" y2="10"></line>
					</svg>
					<div class="field-text">
						<span class="label">Arrive</span>
						<span id="arriveValue" class="value">Arrive</span>
					</div>
				</div>

				<div class="divider"></div>

				<div class="search-field date-field" onclick="toggleDropdown(event, 'calendarDropdown')">
					<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
						stroke-linecap="round" stroke-linejoin="round" class="icon">
						<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
						<line x1="16" y1="2" x2="16" y2="6"></line>
						<line x1="8" y1="2" x2="8" y2="6"></line>
						<line x1="3" y1="10" x2="21" y2="10"></line>
					</svg>
					<div class="field-text">
						<span class="label">Depart</span>
						<span id="departValue" class="value">Depart</span>
					</div>
				</div>

				<div class="dropdown-menu calendar-dropdown" id="calendarDropdown">
					<div class="calendar-header">
						<div class="months-wrapper" id="monthsWrapper">
							<!-- Dynamic Months will be injected here -->
						</div>
					</div>
					<div class="calendar-footer">
						<button class="cal-btn prev" id="prevMonth"><svg viewBox="0 0 24 24" width="16" height="16" fill="none"
								stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
								<polyline points="15 18 9 12 15 6"></polyline>
							</svg></button>
						<button class="cal-btn next" id="nextMonth"><svg viewBox="0 0 24 24" width="16" height="16" fill="none"
								stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
								<polyline points="9 18 15 12 9 6"></polyline>
							</svg></button>
					</div>
				</div>

				<div class="divider"></div>

				<div class="search-field guest-field" onclick="toggleDropdown(event, 'guestDropdown')">
					<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
						stroke-linecap="round" stroke-linejoin="round" class="icon">
						<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
						<circle cx="9" cy="7" r="4"></circle>
						<path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
						<path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
					</svg>
					<div class="field-text">
						<span class="label">Guests</span>
						<span id="guestDisplay" class="value">1</span>
					</div>

					<div class="dropdown-menu guest-dropdown" id="guestDropdown">
						<div class="guest-row">
							<div class="guest-info">
								<strong id="adultCount">1</strong> Adults
							</div>
							<div class="guest-controls">
								<button class="circle-btn" onclick="event.stopPropagation(); changeGuests('adult', -1)"><svg
										viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor"
										stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
										<line x1="5" y1="12" x2="19" y2="12"></line>
									</svg></button>
								<button class="circle-btn" onclick="event.stopPropagation(); changeGuests('adult', 1)"><svg
										viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor"
										stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
										<line x1="12" y1="5" x2="12" y2="19"></line>
										<line x1="5" y1="12" x2="19" y2="12"></line>
									</svg></button>
							</div>
						</div>
						<div class="guest-row">
							<div class="guest-info">
								<strong id="childCount">0</strong> Children
							</div>
							<div class="guest-controls">
								<button class="circle-btn" onclick="event.stopPropagation(); changeGuests('child', -1)"><svg
										viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor"
										stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
										<line x1="5" y1="12" x2="19" y2="12"></line>
									</svg></button>
								<button class="circle-btn" onclick="event.stopPropagation(); changeGuests('child', 1)"><svg
										viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor"
										stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
										<line x1="12" y1="5" x2="12" y2="19"></line>
										<line x1="5" y1="12" x2="19" y2="12"></line>
									</svg></button>
							</div>
						</div>
						<button class="apply-btn"
							onclick="event.stopPropagation(); toggleDropdown(event, 'guestDropdown')">Apply</button>
					</div>
				</div>

				<div class="divider"></div>

				<button class="search-btn">SEARCH</button>
			</div>
		</div>

		<?php
		return ob_get_clean();
	}

	public function beds24_listing_shortcode()
	{

		ob_start();
		?>
		<div class="rs-booking-container">
			<div class="search-bar">
				<div class="search-field" onclick="toggleDropdown(event, 'locationDropdown')">
					<div class="field-content">
						<span class="placeholder-text">Where to go?</span>
						<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.5"
							stroke-linecap="round" stroke-linejoin="round" class="drop-icon">
							<circle cx="11" cy="11" r="8"></circle>
							<line x1="21" y1="21" x2="16.65" y2="16.65"></line>
						</svg>
					</div>

					<div class="dropdown-menu" id="locationDropdown">
						<input type="text" placeholder="Where to go?" class="location-search-input"
							onclick="event.stopPropagation()">
						<ul class="location-list">
							<li class="active">300 Front Luxury Condos</li>
							<li>Jarvis District Suites</li>
							<li>Neptune Fort York Suites</li>
							<li>RivetStays - Dan Leckie</li>
							<li>RivetStays - The Atmos</li>
							<li>RivetStays - The Britt</li>
							<li>RivetStays - The Fly Luxury Suites</li>
						</ul>
					</div>
				</div>

				<div class="divider"></div>

				<div class="search-field date-field" onclick="toggleDropdown(event, 'calendarDropdown')">
					<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
						stroke-linecap="round" stroke-linejoin="round" class="icon">
						<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
						<line x1="16" y1="2" x2="16" y2="6"></line>
						<line x1="8" y1="2" x2="8" y2="6"></line>
						<line x1="3" y1="10" x2="21" y2="10"></line>
					</svg>
					<div class="field-text">
						<span class="label">Arrive</span>
						<span id="arriveValue" class="value">Arrive</span>
					</div>
				</div>

				<div class="divider"></div>

				<div class="search-field date-field" onclick="toggleDropdown(event, 'calendarDropdown')">
					<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
						stroke-linecap="round" stroke-linejoin="round" class="icon">
						<rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
						<line x1="16" y1="2" x2="16" y2="6"></line>
						<line x1="8" y1="2" x2="8" y2="6"></line>
						<line x1="3" y1="10" x2="21" y2="10"></line>
					</svg>
					<div class="field-text">
						<span class="label">Depart</span>
						<span id="departValue" class="value">Depart</span>
					</div>
				</div>

				<div class="dropdown-menu calendar-dropdown" id="calendarDropdown">
					<div class="calendar-header">
						<div class="months-wrapper" id="monthsWrapper">
							<!-- Dynamic Months will be injected here -->
						</div>
					</div>
					<div class="calendar-footer">
						<button class="cal-btn prev" id="prevMonth"><svg viewBox="0 0 24 24" width="16" height="16" fill="none"
								stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
								<polyline points="15 18 9 12 15 6"></polyline>
							</svg></button>
						<button class="cal-btn next" id="nextMonth"><svg viewBox="0 0 24 24" width="16" height="16" fill="none"
								stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round">
								<polyline points="9 18 15 12 9 6"></polyline>
							</svg></button>
					</div>
				</div>

				<div class="divider"></div>

				<div class="search-field guest-field" onclick="toggleDropdown(event, 'guestDropdown')">
					<svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2"
						stroke-linecap="round" stroke-linejoin="round" class="icon">
						<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
						<circle cx="9" cy="7" r="4"></circle>
						<path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
						<path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
					</svg>
					<div class="field-text">
						<span class="label">Guests</span>
						<span id="guestDisplay" class="value">1</span>
					</div>

					<div class="dropdown-menu guest-dropdown" id="guestDropdown">
						<div class="guest-row">
							<div class="guest-info">
								<strong id="adultCount">1</strong> Adults
							</div>
							<div class="guest-controls">
								<button class="circle-btn" onclick="event.stopPropagation(); changeGuests('adult', -1)"><svg
										viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor"
										stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
										<line x1="5" y1="12" x2="19" y2="12"></line>
									</svg></button>
								<button class="circle-btn" onclick="event.stopPropagation(); changeGuests('adult', 1)"><svg
										viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor"
										stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
										<line x1="12" y1="5" x2="12" y2="19"></line>
										<line x1="5" y1="12" x2="19" y2="12"></line>
									</svg></button>
							</div>
						</div>
						<div class="guest-row">
							<div class="guest-info">
								<strong id="childCount">0</strong> Children
							</div>
							<div class="guest-controls">
								<button class="circle-btn" onclick="event.stopPropagation(); changeGuests('child', -1)"><svg
										viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor"
										stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
										<line x1="5" y1="12" x2="19" y2="12"></line>
									</svg></button>
								<button class="circle-btn" onclick="event.stopPropagation(); changeGuests('child', 1)"><svg
										viewBox="0 0 24 24" width="12" height="12" fill="none" stroke="currentColor"
										stroke-width="4" stroke-linecap="round" stroke-linejoin="round">
										<line x1="12" y1="5" x2="12" y2="19"></line>
										<line x1="5" y1="12" x2="19" y2="12"></line>
									</svg></button>
							</div>
						</div>
						<button class="apply-btn"
							onclick="event.stopPropagation(); toggleDropdown(event, 'guestDropdown')">Apply</button>
					</div>
				</div>

				<div class="divider"></div>

				<div class="action-buttons">
					<button class="filter-btn"><svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="currentColor"
							stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 5px;">
							<line x1="4" y1="21" x2="4" y2="14"></line>
							<line x1="4" y1="10" x2="4" y2="3"></line>
							<line x1="12" y1="21" x2="12" y2="12"></line>
							<line x1="12" y1="8" x2="12" y2="3"></line>
							<line x1="20" y1="21" x2="20" y2="16"></line>
							<line x1="20" y1="12" x2="20" y2="3"></line>
							<line x1="1" y1="14" x2="7" y2="14"></line>
							<line x1="9" y1="8" x2="15" y2="8"></line>
							<line x1="17" y1="16" x2="23" y2="16"></line>
						</svg> Filter</button>
					<button class="search-btn">SEARCH</button>
				</div>
			</div>

			<div class="filter-panel" id="filterPanel">
				<!-- Row 1: Unit Type & Bathrooms -->
				<div class="filter-row">
					<div class="filter-label">Unit Type</div>
					<div class="filter-inputs">
						<select class="filter-select">
							<option>Studio unit</option>
						</select>
						<select class="filter-select">
							<option>Bathrooms</option>
						</select>
					</div>
				</div>

				<hr class="filter-divider">

				<!-- Row 2: Price -->
				<div class="filter-row">
					<div class="filter-label">Price</div>
					<div class="filter-inputs price-inputs-container za-width">
						<div class="price-slider-wrapper">
							<div class="slider-track" id="sliderTrack"></div>
							<input type="range" id="minPrice" class="min-price slider-handle" min="0" max="1000" value="100"
								oninput="updateSlider(event)">
							<input type="range" id="maxPrice" class="max-price slider-handle" min="0" max="1000" value="720"
								oninput="updateSlider(event)">
						</div>
						<div class="price-display" id="priceDisplay">CA$100.00 - CA$720.00</div>
					</div>
				</div>

				<hr class="filter-divider">

				<!-- Row 3: Amenities -->
				<div class="filter-row">
					<div class="filter-label">Amenities</div>
					<div class="filter-inputs amenities-container za-width">
						<div class="amenities-grid">
							<div class="amenity-item"><input type="checkbox"> <svg viewBox="0 0 24 24" width="14" height="14"
									fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
									stroke-linejoin="round" style="margin-right:5px">
									<path d="M2 12h20M12 2v20M4.93 4.93l14.14 14.14M19.07 4.93L4.93 19.07"></path>
								</svg> Air conditioning</div>
							<div class="amenity-item"><input type="checkbox"> <svg viewBox="0 0 24 24" width="14" height="14"
									fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
									stroke-linejoin="round" style="margin-right:5px">
									<rect x="3" y="3" width="18" height="18" rx="2" ry="2"></rect>
									<line x1="9" y1="3" x2="9" y2="21"></line>
								</svg> Balcony
							</div>
							<div class="amenity-item"><input type="checkbox"> <svg viewBox="0 0 24 24" width="14" height="14"
									fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
									stroke-linejoin="round" style="margin-right:5px">
									<rect x="2" y="7" width="20" height="15" rx="2" ry="2"></rect>
									<polyline points="17 2 12 7 7 2"></polyline>
								</svg> Cable</div>
							<div class="amenity-item"><input type="checkbox"> <svg viewBox="0 0 24 24" width="14" height="14"
									fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
									stroke-linejoin="round" style="margin-right:5px">
									<path d="M17 8h1a4 4 0 1 1 0 8h-1"></path>
									<path d="M3 8h14v9a4 4 0 0 1-4 4H7a4 4 0 0 1-4-4V8z"></path>
									<line x1="6" y1="2" x2="6" y2="4"></line>
									<line x1="10" y1="2" x2="10" y2="4"></line>
									<line x1="14" y1="2" x2="14" y2="4"></line>
								</svg> Coffee maker</div>
							<div class="amenity-item"><input type="checkbox"> <svg viewBox="0 0 24 24" width="14" height="14"
									fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
									stroke-linejoin="round" style="margin-right:5px">
									<path d="M16 2v4"></path>
									<path d="M8 2v4"></path>
									<path d="M3 10h18"></path>
									<path d="M5 22h14a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v13a2 2 0 0 0 2 2z">
									</path>
								</svg>
								Desk</div>
							<div class="amenity-item"><input type="checkbox"> <svg viewBox="0 0 24 24" width="14" height="14"
									fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
									stroke-linejoin="round" style="margin-right:5px">
									<path d="M3 2v7c0 1.1.9 2 2 2h4V2"></path>
									<path d="M7 2v20"></path>
									<path d="M21 15V2v0a5 5 0 0 0-5 5v6c0 1.1.9 2 2 2h3Zm0 0v7"></path>
								</svg> Dining
								area</div>
						</div>
						<div class="extra-amenities" id="extraAmenities">
							<div class="amenity-item"><input type="checkbox"> <svg viewBox="0 0 24 24" width="14" height="14"
									fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
									stroke-linejoin="round" style="margin-right:5px">
									<path d="M5 12.55a11 11 0 0 1 14.08 0"></path>
									<path d="M1.42 9a16 16 0 0 1 21.16 0"></path>
									<path d="M8.53 16.11a6 6 0 0 1 6.95 0"></path>
									<line x1="12" y1="20" x2="12.01" y2="20"></line>
								</svg> Wifi</div>
							<div class="amenity-item"><input type="checkbox"> <svg viewBox="0 0 24 24" width="14" height="14"
									fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
									stroke-linejoin="round" style="margin-right:5px">
									<rect x="1" y="3" width="22" height="18" rx="2" ry="2"></rect>
									<path d="M9 17V7h4a3 3 0 0 1 0 6H9"></path>
								</svg>
								Parking</div>
							<div class="amenity-item"><input type="checkbox"> <svg viewBox="0 0 24 24" width="14" height="14"
									fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
									stroke-linejoin="round" style="margin-right:5px">
									<path
										d="M2 6c.6.5 1.2 1 2.5 1C7 7 7 5 9.5 5c2.6 0 2.6 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1">
									</path>
									<path
										d="M2 12c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.6 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1">
									</path>
									<path
										d="M2 18c.6.5 1.2 1 2.5 1 2.5 0 2.5-2 5-2 2.6 0 2.6 2 5 2 2.5 0 2.5-2 5-2 1.3 0 1.9.5 2.5 1">
									</path>
								</svg> Pool</div>
						</div>
						<span class="more-btn" onclick="toggleMore(event)">More <svg viewBox="0 0 24 24" width="14" height="14"
								fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round"
								stroke-linejoin="round" style="margin-left:5px">
								<circle cx="12" cy="12" r="1"></circle>
								<circle cx="12" cy="5" r="1"></circle>
								<circle cx="12" cy="19" r="1"></circle>
							</svg></span>
					</div>
				</div>

				<div class="filter-footer">
					<button class="reset-filters">Reset</button>
					<button class="apply-filters">Apply Filters</button>
				</div>
			</div>
		</div>
		<div class="rs-wrapper">
			<!-- Listings Content -->
			<div class="rs-content-area">
				<header class="rs-top-header">
					<div class="rs-sort-container">
						<div class="rs-sort-dropdown" id="sortDropdown">
							<span>Sort by:</span>
							<div class="rs-sort-dropdown-active">
								<span id="currentSort">Recommended</span>
								<svg width="12" height="12" viewBox="0 0 24 24" fill="none" stroke="currentColor"
									stroke-width="3" stroke-linecap="round" stroke-linejoin="round" style="margin-left:5px">
									<path d="m6 9 6 6 6-6" />
								</svg>
							</div>
						</div>
						<ul class="rs-sort-menu" id="sortMenu">
							<li class="active" data-sort="Recommended">Recommended</li>
							<li data-sort="Price: High to Low">Price: High to Low</li>
							<li data-sort="Price: Low to High">Price: Low to High</li>
							<li data-sort="Review Score: Highest">Review Score: Highest</li>
						</ul>
					</div>
				</header>

				<div class="rs-card-grid">
					<!-- Example Card 1 -->
					<article class="rs-property-card">
						<div class="rs-card-top-bar">
							<div class="rs-top-stars">
								<svg viewBox="0 0 24 24">
									<path
										d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
								</svg>
							</div>
							<div class="rs-top-rating-text">
								<a href="#">4.76 (312 reviews)</a>
							</div>
						</div>

						<div class="rs-image-section">
							<img src="https://staging14.rivetstays.com/wp-content/uploads/2023/11/15-1-749x500.jpg"
								alt="Property Image">
							<div class="rs-image-tag-bottom">
								<div class="rs-img-badge">
									<svg class="rs-star-icon" viewBox="0 0 24 24">
										<path
											d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
									</svg>
									Guest Favorite
								</div>
								<div class="rs-divider"></div>
								<div class="rs-img-badge">
									<svg class="rs-briefcase-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<rect x="2" y="7" width="20" height="14" rx="2" ry="2"></rect>
										<path d="M16 21V5a2 2 0 0 0-2-2h-4a2 2 0 0 0-2 2v16"></path>
									</svg>
									Business Ready
								</div>
							</div>
						</div>

						<div class="rs-details-section">
							<div class="rs-status-badges">
								<span class="rs-badge rs-badge-brown">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
										stroke-linecap="round" stroke-linejoin="round">
										<path
											d="M22 17H2a3 3 0 0 0 3-3V9a7 7 0 0 1 14 0v5a3 3 0 0 0 3 3zm-8.27 4a2 2 0 0 1-3.46 0">
										</path>
									</svg>
									New Addition
								</span>
								<span class="rs-badge rs-badge-tan">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
										stroke-linecap="round" stroke-linejoin="round">
										<path d="M20 6 9 17l-5-5"></path>
									</svg>
									Verified Layout
								</span>
							</div>
							<h2 class="rs-property-title">Executive 2BR Suite in Downtown Toronto</h2>
							<div class="rs-rating-sub-row">
								<svg viewBox="0 0 24 24">
									<path
										d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
								</svg>
								4.76 (336 Reviews)
							</div>
							<div class="rs-review-quote">"Spacious, clean, and incredible views!"</div>
							<div class="rs-address">Queen St. West, Toronto, ON</div>
							<div class="rs-amenities-row">
								<div class="rs-amenity">
									<svg class="rs-bed-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path
											d="M2 4v16M2 8h18M2 12h18M2 4h18M22 4v16M18 12c2.21 0 4 1.79 4 4v4H2v-4c0-2.21 1.79-4 4-4h12z">
										</path>
									</svg> 2 Beds
								</div>
								<div class="rs-amenity">
									<svg class="rs-bath-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path
											d="M9 6 6.5 3.5a1.5 1.5 0 0 1 2.12-2.12L12 4.88 15.38 1.5a1.5 1.5 0 0 1 2.12 2.12L15 6M2 13h20M19 13v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7M3 16s.5-1 4.5-1S12 16 12 16s.5-1 4.5-1S21 16 21 16">
										</path>
									</svg> 2 Baths
								</div>
								<div class="rs-amenity">
									<svg class="rs-users-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
										<circle cx="9" cy="7" r="4"></circle>
										<path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
										<path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
									</svg> 4 Guests
								</div>
							</div>
							<div class="rs-property-cat">Downtown / Business Hub</div>
							<div class="rs-description-container">
								<p class="rs-description-text">Experience the best of Toronto in this stylish 2-bedroom
									executive suite. Located in the heart of downtown, this property offers incredible city
									skyline views, modern amenities, and easy access to top-tier dining and entertainment.
								</p>
								<span class="rs-learn-more-btn">Learn more ...</span>
							</div>
							<footer class="rs-card-footer">
								<div class="rs-footer-alert">
									<svg class="rs-fire-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color:#f97316">
										<path
											d="M8.5 14.5A2.5 2.5 0 0 0 11 12c0-1.38-.5-2-1-3-1.072-2.143-.224-4.054 2-6 .5 2.5 2 4.9 4 6.5 2 1.6 3 3.5 3 5.5a7 7 0 1 1-14 0c0-1.153.433-2.256 1.189-3.103a4.44 4.44 0 0 1 1.311 3.103Z" />
									</svg>
									Very High Demand - Rare Find
								</div>
							</footer>
						</div>
					</article>

					<!-- Example Card 2 -->
					<article class="rs-property-card">
						<div class="rs-card-top-bar">
							<div class="rs-top-stars">
								<svg viewBox="0 0 24 24">
									<path
										d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
								</svg>
							</div>
							<div class="rs-top-rating-text">
								<a href="#">4.92 (185 reviews)</a>
							</div>
						</div>

						<div class="rs-image-section">
							<img src="https://staging14.rivetstays.com/wp-content/uploads/2023/11/15-1-749x500.jpg"
								alt="Property Image">
							<div class="rs-image-tag-bottom">
								<div class="rs-img-badge">
									<svg class="rs-star-icon" viewBox="0 0 24 24">
										<path
											d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
									</svg>
									Traveler Favorite
								</div>
							</div>
						</div>

						<div class="rs-details-section">
							<div class="rs-status-badges">
								<span class="rs-badge rs-badge-brown">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
										stroke-linecap="round" stroke-linejoin="round">
										<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
									</svg>
									Superhost Property
								</span>
							</div>
							<h2 class="rs-property-title">Cosy Studio with Stunning Waterfront Views</h2>
							<div class="rs-rating-sub-row">
								<svg viewBox="0 0 24 24">
									<path
										d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
								</svg>
								4.92 (212 Reviews)
							</div>
							<div class="rs-review-quote">"Perfect location for a weekend getaway!"</div>
							<div class="rs-address">Harbourfront, Toronto, ON</div>
							<div class="rs-amenities-row">
								<div class="rs-amenity">
									<svg class="rs-bed-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path
											d="M2 4v16M2 8h18M2 12h18M2 4h18M22 4v16M18 12c2.21 0 4 1.79 4 4v4H2v-4c0-2.21 1.79-4 4-4h12z">
										</path>
									</svg> 1 Bed
								</div>
								<div class="rs-amenity">
									<svg class="rs-bath-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path
											d="M9 6 6.5 3.5a1.5 1.5 0 0 1 2.12-2.12L12 4.88 15.38 1.5a1.5 1.5 0 0 1 2.12 2.12L15 6M2 13h20M19 13v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7M3 16s.5-1 4.5-1S12 16 12 16s.5-1 4.5-1S21 16 21 16">
										</path>
									</svg> 1 Bath
								</div>
								<div class="rs-amenity">
									<svg class="rs-users-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
										<circle cx="9" cy="7" r="4"></circle>
										<path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
										<path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
									</svg> 2 Guests
								</div>
							</div>
							<div class="rs-property-cat">Waterfront / Leisure</div>
							<div class="rs-description-container">
								<p class="rs-description-text">Relax and unwind in this cozy studio apartment overlooking
									Lake Ontario. Ideal for solo travelers or couples, the unit features designer finishes
									and a private balcony.</p>
								<span class="rs-learn-more-btn">Learn more ...</span>
							</div>
							<footer class="rs-card-footer">
								<div class="rs-footer-alert">
									<svg class="rs-clock-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<circle cx="12" cy="12" r="10"></circle>
										<polyline points="12 6 12 12 16 14"></polyline>
									</svg>
									Last Booked: 2 hours ago
								</div>
							</footer>
						</div>
					</article>
					<!-- Example Card 2 -->
					<article class="rs-property-card">
						<div class="rs-card-top-bar">
							<div class="rs-top-stars">
								<svg viewBox="0 0 24 24">
									<path
										d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
								</svg>
							</div>
							<div class="rs-top-rating-text">
								<a href="#">4.92 (185 reviews)</a>
							</div>
						</div>

						<div class="rs-image-section">
							<img src="https://staging14.rivetstays.com/wp-content/uploads/2023/11/15-1-749x500.jpg"
								alt="Property Image">
							<div class="rs-image-tag-bottom">
								<div class="rs-img-badge">
									<svg class="rs-star-icon" viewBox="0 0 24 24">
										<path
											d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
									</svg>
									Traveler Favorite
								</div>
							</div>
						</div>

						<div class="rs-details-section">
							<div class="rs-status-badges">
								<span class="rs-badge rs-badge-brown">
									<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5"
										stroke-linecap="round" stroke-linejoin="round">
										<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
									</svg>
									Superhost Property
								</span>
							</div>
							<h2 class="rs-property-title">Cosy Studio with Stunning Waterfront Views</h2>
							<div class="rs-rating-sub-row">
								<svg viewBox="0 0 24 24">
									<path
										d="M12 2l3.09 6.26L22 9.27l-5 4.87 1.18 6.88L12 17.77l-6.18 3.25L7 14.14 2 9.27l6.91-1.01L12 2z" />
								</svg>
								4.92 (212 Reviews)
							</div>
							<div class="rs-review-quote">"Perfect location for a weekend getaway!"</div>
							<div class="rs-address">Harbourfront, Toronto, ON</div>
							<div class="rs-amenities-row">
								<div class="rs-amenity">
									<svg class="rs-bed-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path
											d="M2 4v16M2 8h18M2 12h18M2 4h18M22 4v16M18 12c2.21 0 4 1.79 4 4v4H2v-4c0-2.21 1.79-4 4-4h12z">
										</path>
									</svg> 1 Bed
								</div>
								<div class="rs-amenity">
									<svg class="rs-bath-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path
											d="M9 6 6.5 3.5a1.5 1.5 0 0 1 2.12-2.12L12 4.88 15.38 1.5a1.5 1.5 0 0 1 2.12 2.12L15 6M2 13h20M19 13v7a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-7M3 16s.5-1 4.5-1S12 16 12 16s.5-1 4.5-1S21 16 21 16">
										</path>
									</svg> 1 Bath
								</div>
								<div class="rs-amenity">
									<svg class="rs-users-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
										<circle cx="9" cy="7" r="4"></circle>
										<path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
										<path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
									</svg> 2 Guests
								</div>
							</div>
							<div class="rs-property-cat">Waterfront / Leisure</div>
							<div class="rs-description-container">
								<p class="rs-description-text">Relax and unwind in this cozy studio apartment overlooking
									Lake Ontario. Ideal for solo travelers or couples, the unit features designer finishes
									and a private balcony.</p>
								<span class="rs-learn-more-btn">Learn more ...</span>
							</div>
							<footer class="rs-card-footer">
								<div class="rs-footer-alert">
									<svg class="rs-clock-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor"
										stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
										<circle cx="12" cy="12" r="10"></circle>
										<polyline points="12 6 12 12 16 14"></polyline>
									</svg>
									Last Booked: 2 hours ago
								</div>
							</footer>
						</div>
					</article>
				</div>
			</div>

			<!-- Sticky Map -->
			<div class="rs-map-area">
				<header class="rs-map-header">
					<div class="rs-left-controls">
						<div class="rs-btn-group">
							<button class="rs-control-btn sq-btn">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4"
									stroke-linecap="round" stroke-linejoin="round">
									<line x1="12" y1="5" x2="12" y2="19"></line>
									<line x1="5" y1="12" x2="19" y2="12"></line>
								</svg>
							</button>
							<button class="rs-control-btn sq-btn">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="4"
									stroke-linecap="round" stroke-linejoin="round">
									<line x1="5" y1="12" x2="19" y2="12"></line>
								</svg>
							</button>
						</div>
					</div>
					<div class="rs-right-controls">
						<div class="rs-view-dropdown-container">
							<button class="rs-control-btn" id="viewBtn">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
									stroke-linecap="round" stroke-linejoin="round">
									<circle cx="12" cy="12" r="10"></circle>
									<line x1="2" y1="12" x2="22" y2="12"></line>
									<path
										d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z">
									</path>
								</svg>
								VIEW
							</button>
							<ul class="rs-view-menu" id="viewMenu">
								<li>Roadmap</li>
								<li>Satellite</li>
								<li>Hybrid</li>
								<li>Terrain</li>
							</ul>
						</div>
						<div class="rs-btn-group">
							<button class="rs-control-btn">
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
									stroke-linecap="round" stroke-linejoin="round">
									<polyline points="15 18 9 12 15 6"></polyline>
								</svg>
								PREV
							</button>
							<button class="rs-control-btn">
								NEXT
								<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3"
									stroke-linecap="round" stroke-linejoin="round">
									<polyline points="9 18 15 12 9 6"></polyline>
								</svg>
							</button>
						</div>
					</div>
				</header>
				<iframe id="map-iframe"
					src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d184552.57289561073!2d-79.51814050212002!3d43.71812279093845!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x89d4cb90d7c63ba5%3A0x32355718449c7477!2sToronto%2C%20ON!5e0!3m2!1sen!2sca!4v1710927000000!5m2!1sen!2sca"
					allowfullscreen="" loading="lazy"></iframe>
			</div>
		</div>
		<?php
		return ob_get_clean();
	}
}
