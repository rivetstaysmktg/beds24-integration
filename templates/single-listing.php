<?php
if (!defined('ABSPATH')) {
  exit;
}

get_header();

$post_id = get_the_ID();

// Fetch Meta Data
$price = get_post_meta($post_id, 'beds24_price', true);
$price_label = get_post_meta($post_id, 'beds24_after_price_label', true) ?: '/ night';
$bedrooms = get_post_meta($post_id, 'beds24_bedrooms', true);
$bathrooms = get_post_meta($post_id, 'beds24_bathrooms', true);
$guests = get_post_meta($post_id, 'beds24_guests', true);
$location = get_post_meta($post_id, 'beds24_location', true);
$collection = get_post_meta($post_id, 'beds24_collection', true) ?: 'Elite Collection';
$amenities_saved = get_post_meta($post_id, 'beds24_amenities', true) ?: array();
$statuses_saved = get_post_meta($post_id, 'beds24_statuses', true) ?: array();
$images_saved = get_post_meta($post_id, 'beds24_saved_images', true) ?: array();
$booking_type = get_post_meta($post_id, 'beds24_booking_type', true) ?: 'Night';

$subtitle = get_post_meta($post_id, 'beds24_subtitle', true);
$checkin_after = get_post_meta($post_id, 'beds24_checkin_after', true) ?: '04:00 PM';
$checkout_before = get_post_meta($post_id, 'beds24_checkout_before', true) ?: '11:00 AM';
$latitude = get_post_meta($post_id, 'beds24_latitude', true);
$longitude = get_post_meta($post_id, 'beds24_longitude', true);
$privacy_policy = get_post_meta($post_id, 'beds24_privacy_policy', true);
$cancellation_policy = get_post_meta($post_id, 'beds24_cancellation_policy', true);
// Fetch Reviews from new CPT
$review_args = array(
  'post_type' => 'beds24_review',
  'meta_query' => array(
    'relation' => 'AND',
    array(
      'key' => 'beds24_review_listing_id',
      'value' => $post_id,
      'compare' => '=',
    ),
    array(
      'key' => 'beds24_review_display_type',
      'value' => 'listing',
      'compare' => '=',
    )
  ),
  'posts_per_page' => -1,
);
$review_query = new WP_Query($review_args);
$total_reviews = $review_query->found_posts;
$average_rating = 5.0;
$all_reviews = array();

if ($total_reviews > 0) {
  $sum_rating = 0;
  while ($review_query->have_posts()) {
    $review_query->the_post();
    $rev_id = get_the_ID();
    $rev_rating = (int) get_post_meta($rev_id, 'beds24_review_rating', true);
    $sum_rating += $rev_rating;
    
    $rev_user_id = get_post_meta($rev_id, 'beds24_reviewer_user_id', true);
    $rev_name = 'Guest';
    if ($rev_user_id) {
      $user_info = get_userdata($rev_user_id);
      if ($user_info) {
        $rev_name = $user_info->display_name;
      }
    }
    
    $all_reviews[] = array(
      'name' => $rev_name,
      'rating' => $rev_rating,
      'date' => get_the_date('M Y'), // Use post date as default
      'comment' => get_the_content(), // Use post content for review text
    );
  }
  $average_rating = round($sum_rating / $total_reviews, 1);
  wp_reset_postdata();
}

// House Rules
$smoke_allowed = get_post_meta($post_id, 'beds24_smoke_allowed', true);
$pets_allowed = get_post_meta($post_id, 'beds24_pets_allowed', true);
$party_allowed = get_post_meta($post_id, 'beds24_party_allowed', true);
$children_allowed = get_post_meta($post_id, 'beds24_children_allowed', true);
$additional_rules = get_post_meta($post_id, 'beds24_additional_rules', true);

// Fetch Amenity Terms
$amenity_terms = wp_get_object_terms($post_id, 'amenity');
$amenity_list = !is_wp_error($amenity_terms) ? $amenity_terms : array();


// Amenities Mapping
$amenities_map = array(
  'ac' => array('label' => 'Air conditioning', 'icon' => 'ac_unit'),
  'balcony' => array('label' => 'Balcony', 'icon' => 'balcony'),
  'cable' => array('label' => 'Cable TV', 'icon' => 'tv'),
  'coffee_maker' => array('label' => 'Coffee maker', 'icon' => 'coffee_maker'),
  'desk' => array('label' => 'Dedicated Workspace', 'icon' => 'work'),
  'dining_area' => array('label' => 'Dining area', 'icon' => 'restaurant'),
  'wifi' => array('label' => 'Gigabit Fiber Wi-Fi', 'icon' => 'wifi'),
  'parking' => array('label' => 'Valet Parking', 'icon' => 'local_parking'),
  'pool' => array('label' => 'Rooftop Infinity Pool', 'icon' => 'pool'),
);

// Prepare Gallery Images
$gallery_images = array();
$all_gallery_images = array();

if (has_post_thumbnail()) {
  $thumb_url = get_the_post_thumbnail_url($post_id, 'full');
  $gallery_images[] = $thumb_url;
  $all_gallery_images[] = $thumb_url;
}

foreach ($images_saved as $url => $id) {
  if ($url !== get_the_post_thumbnail_url($post_id, 'full')) {
    $all_gallery_images[] = $url;
    if (count($gallery_images) < 5) {
      $gallery_images[] = $url;
    }
  }
}

// Fallback images if fewer than 5
while (count($gallery_images) < 5) {
  $gallery_images[] = 'https://via.placeholder.com/800x600?text=Listing+Image';
}
if (empty($all_gallery_images)) {
  $all_gallery_images = $gallery_images;
}
?>

<body class="bg-surface font-body text-on-surface selection:bg-primary/30 pb-24 lg:pb-0">
  <!-- Contact Host Modal -->
  <div class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4" id="contactModal">
    <div class="modal-overlay absolute inset-0" onclick="toggleModal('contactModal')"></div>
    <div
      class="bg-white rounded-3xl w-full max-w-lg relative z-10 shadow-2xl overflow-hidden animate-in fade-in zoom-in duration-300">
      <div class="p-8 border-b border-outline-variant/10 flex justify-between items-center">
        <div class="flex items-center gap-4">
          <img alt="Host" class="w-12 h-12 rounded-full object-cover"
            src="https://lh3.googleusercontent.com/aida-public/AB6AXuDGHHkbfqPBEC6Hfgos0f4jdBNH3MPni9js8nWh3Dx_lMN7h8k3AEk_zeyN2Ih0TrNbY_t1N01VClOTe7Jeo6lXqkOjEoBY-hUlj_DF3zfNPRzvZswOVGedd1izBUADU3hlbjwjQHyE_YU8RJKdRKyOgUIXi8VbvV-Cj2mdblMx8enjV-CIVfkilfsHH93fqtAvAV0aLy89u7fon-NtuNlO4J8qc7WJn5tErJYoVdCZjWYZfLUtL5AqEmM5J02qevrTG-bu6tTk" />
          <div>
            <h3 class="text-xl font-headline font-bold">Contact Marcus</h3>
            <p class="text-xs text-secondary font-bold uppercase tracking-widest">Waypost
              Elite Host</p>
          </div>
        </div>
    <button class="material-symbols-outlined hover:bg-surface p-2 rounded-full"
          onclick="toggleModal('contactModal')">close</button>
      </div>
      <form class="p-8 space-y-4">
        <div>
          <label class="text-xs font-bold uppercase tracking-widest text-secondary mb-2 block">Your
            Name</label>
          <input class="w-full bg-surface border-none rounded-xl focus:ring-2 focus:ring-primary py-3 px-4 font-body"
            placeholder="Elena Vance" type="text" />
        </div>
        <div>
          <label class="text-xs font-bold uppercase tracking-widest text-secondary mb-2 block">Message</label>
          <textarea class="w-full bg-surface border-none rounded-xl focus:ring-2 focus:ring-primary py-3 px-4 font-body"
            placeholder="Hello Marcus, I'm interested in staying at your suite..." rows="4"></textarea>
        </div>
        <button
          class="w-full primary-gradient text-white py-4 rounded-2xl font-bold shadow-lg hover:shadow-xl transition-all"
          type="button">Send Message</button>
      </form>
    </div>
  </div>
  <!-- Read More Modal -->
  <div class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4" id="descriptionModal">
    <div class="modal-overlay absolute inset-0" onclick="toggleModal('descriptionModal')"></div>
    <div class="bg-white rounded-3xl w-full max-w-2xl relative z-10 shadow-2xl overflow-hidden">
      <div class="p-8 border-b border-outline-variant/10 flex justify-between items-center sticky top-0 bg-white z-10">
        <h3 class="text-2xl font-headline font-bold">About this Sanctuary</h3>
        <button class="material-symbols-outlined hover:bg-surface p-2 rounded-full"
          onclick="toggleModal('descriptionModal')">close</button>
      </div>
      <div class="p-8 max-h-[70vh] overflow-y-auto space-y-6 text-secondary leading-relaxed text-lg font-body">
        <p><?php the_content(); ?></p>

      </div>
    </div>
  </div>
  <!-- Amenities Modal -->
  <div class="fixed inset-0 z-[100] hidden flex items-center justify-center p-4" id="amenitiesModal">
    <div class="modal-overlay absolute inset-0" onclick="toggleModal('amenitiesModal')"></div>
    <div class="bg-white rounded-3xl w-full max-w-3xl relative z-10 shadow-2xl overflow-hidden">
      <div class="p-8 border-b border-outline-variant/10 flex justify-between items-center sticky top-0 bg-white z-10">
        <h3 class="text-2xl font-headline font-bold">What this place offers</h3>
        <button class="material-symbols-outlined hover:bg-surface p-2 rounded-full"
          onclick="toggleModal('amenitiesModal')">close</button>
      </div>
      <div class="p-8 max-h-[75vh] overflow-y-auto space-y-10">
        <div class="space-y-6">
          <h4 class="font-headline font-bold text-xl">Amenities</h4>
          <div class="grid grid-cols-1 md:grid-cols-2 gap-y-4">
            <?php foreach ($amenity_list as $term):
              $icon = 'check_circle';
              $name_lc = strtolower($term->name);
              if (strpos($name_lc, 'wifi') !== false)
                $icon = 'wifi';
              elseif (strpos($name_lc, 'ac') !== false || strpos($name_lc, 'air cond') !== false)
                $icon = 'ac_unit';
              elseif (strpos($name_lc, 'park') !== false)
                $icon = 'local_parking';
              elseif (strpos($name_lc, 'pool') !== false)
                $icon = 'pool';
              ?>
              <div class="flex items-center gap-4">
                <span class="material-symbols-outlined text-primary"><?php echo esc_html($icon); ?></span>
                <p><?php echo esc_html($term->name); ?></p>
              </div>
            <?php endforeach; ?>
          </div>
        </div>
      </div>
      <p class="text-secondary text-sm italic">...and 18 more curated
        amenities available upon request.</p>
    </div>
  </div>

  <!-- Full Screen Photo Gallery Modal -->
  <div class="fixed inset-0 z-[200] hidden bg-black flex flex-col" id="galleryModal">
    <div class="p-6 flex justify-between items-center text-white z-10 no-print">
      <span class="font-headline font-bold">Property Gallery</span>
      <button class="material-symbols-outlined hover:bg-white/10 p-2 rounded-full"
        onclick="toggleModal('galleryModal')">close</button>
    </div>
    <div class="flex-grow relative overflow-hidden">
      <!-- Swiper -->
      <div class="swiper gallery-swiper h-full w-full">
        <div class="swiper-wrapper">
          <?php foreach ($all_gallery_images as $img_url): ?>
            <div class="swiper-slide flex items-center justify-center">
              <img src="<?php echo esc_url($img_url); ?>" class="max-h-full max-w-full object-contain shadow-2xl" />
            </div>
          <?php endforeach; ?>
        </div>
        <!-- Add Arrows -->
        <div class="swiper-button-next !text-white !w-12 !h-12 after:!text-2xl bg-black/20 hover:bg-black/40 rounded-full backdrop-blur-sm transition-all"></div>
        <div class="swiper-button-prev !text-white !w-12 !h-12 after:!text-2xl bg-black/20 hover:bg-black/40 rounded-full backdrop-blur-sm transition-all"></div>
        <!-- Add Pagination -->
        <div class="swiper-pagination !bottom-10 !text-white"></div>
      </div>
    </div>
  </div>
  <!-- Mobile Sticky Booking Bar -->
  <div
    class="fixed bottom-0 left-0 right-0 bg-white border-t border-outline-variant/30 px-6 py-4 flex items-center justify-between z-[90] lg:hidden no-print shadow-[0_-4px_16px_rgba(0,0,0,0.05)]">
    <div class="flex flex-col sm:flex-row sm:items-center gap-2 sm:gap-6">
      <div>
        <p class="text-[10px] font-bold uppercase tracking-widest text-secondary">Price</p>
        <div class="flex items-baseline gap-1">
          <span class="text-xl font-headline font-extrabold text-on-surface"><?php echo esc_html($price); ?></span>
          <span class="text-xs text-secondary font-medium"> <?php echo esc_html($price_label); ?></span>
        </div>
      </div>
      <div
        class="flex items-center bg-surface-container-low rounded-xl px-4 py-2 border border-outline-variant/10 divide-x divide-outline-variant/20">
        <div class="pr-4">
          <p class="text-[9px] font-bold uppercase tracking-widest text-secondary mb-0.5">Type</p>
          <p class="text-[11px] font-bold"><?php echo esc_html($booking_type); ?></p>
        </div>
        <div class="pl-4">
          <p class="text-[9px] font-bold uppercase tracking-widest text-secondary mb-0.5">Guests</p>
          <p class="text-[11px] font-bold"><?php echo esc_html($guests); ?> Guests</p>
        </div>
      </div>
    </div>
    <div class="flex flex-col items-end gap-1">
      <button
        class="primary-gradient text-white px-8 py-3.5 rounded-2xl font-bold text-sm shadow-lg active:scale-95 transition-all">
        Reserve My Stay
      </button>
    </div>
  </div>
  <main class="pt-12 pb-20">
    <!-- Gallery Action Bar -->
    <section class="max-w-screen-2xl mx-auto px-8 mb-4 flex justify-end">
      <div class="flex items-center gap-3 no-print">
        <button
          class="flex items-center gap-2 px-5 py-2.5 bg-white rounded-full border border-outline-variant/30 font-bold text-sm hover:bg-surface-container transition-colors shadow-sm"
          onclick="window.print()">
          <span class="material-symbols-outlined text-lg">print</span> Print
        </button>
        <button
          class="flex items-center gap-2 px-5 py-2.5 bg-white rounded-full border border-outline-variant/30 font-bold text-sm hover:bg-surface-container transition-colors shadow-sm no-print"
          onclick="toggleModal('contactModal')">
          <span class="material-symbols-outlined text-lg">chat_bubble</span>
          Contact Host
        </button>
        <button
          class="flex items-center gap-2 px-5 py-2.5 bg-white rounded-full border border-outline-variant/30 font-bold text-sm hover:bg-surface-container transition-colors shadow-sm">
          <span class="material-symbols-outlined text-lg">ios_share</span>
          Share
        </button>
        <button
          class="flex items-center gap-2 px-5 py-2.5 bg-white rounded-full border border-outline-variant/30 font-bold text-sm hover:bg-surface-container transition-colors shadow-sm">
          <span class="material-symbols-outlined text-lg">favorite</span> Save
        </button>
      </div>
    </section>
    <!-- Full Photo Gallery Grid -->
    <section class="max-w-screen-2xl mx-auto px-8 mb-12">
      <div class="grid grid-cols-1 md:grid-cols-4 grid-rows-2 gap-4 h-[500px] md:h-[600px]">
        <div class="md:col-span-2 md:row-span-2 overflow-hidden rounded-2xl">
          <img alt="Gallery Image 1"
            class="w-full h-full object-cover hover:scale-105 transition-transform duration-700 cursor-pointer"
            onclick="openGallery(0)" src="<?php echo esc_url($gallery_images[0]); ?>" />
        </div>
        <div class="overflow-hidden rounded-2xl">
          <img alt="Gallery Image 2"
            class="w-full h-full object-cover hover:scale-105 transition-transform duration-700 cursor-pointer"
            onclick="openGallery(1)" src="<?php echo esc_url($gallery_images[1]); ?>" />
        </div>
        <div class="overflow-hidden rounded-2xl">
          <img alt="Gallery Image 3"
            class="w-full h-full object-cover hover:scale-105 transition-transform duration-700 cursor-pointer"
            onclick="openGallery(2)" src="<?php echo esc_url($gallery_images[2]); ?>" />
        </div>
        <div class="overflow-hidden rounded-2xl">
          <img alt="Gallery Image 4"
            class="w-full h-full object-cover hover:scale-105 transition-transform duration-700 cursor-pointer"
            onclick="openGallery(3)" src="<?php echo esc_url($gallery_images[3]); ?>" />
        </div>
        <div class="overflow-hidden rounded-2xl relative">
          <img alt="Gallery Image 5"
            class="w-full h-full object-cover hover:scale-105 transition-transform duration-700 cursor-pointer"
            onclick="openGallery(4)" src="<?php echo esc_url($gallery_images[4]); ?>" />
          <button onclick="openGallery(0)"
            class="absolute bottom-6 right-6 bg-white/95 backdrop-blur-md px-6 py-2.5 rounded-full font-bold text-sm shadow-xl flex items-center gap-2 no-print hover:bg-white transition-all">
            <span class="material-symbols-outlined">grid_view</span> Show all photos
          </button>
        </div>
      </div>
    </section>
    <!-- Property Header -->
    <section class="max-w-screen-2xl mx-auto px-8 mb-8">
      <div class="flex flex-col gap-2">
        <div class="flex items-center gap-2">
          <span class="material-symbols-outlined text-primary text-sm"
            style="font-variation-settings: 'FILL' 1;">star</span>
          <span
            class="text-sm font-bold tracking-widest text-primary uppercase"><?php echo esc_html($collection); ?></span>
          <span class="text-zinc-300 mx-2">•</span>
          <!-- <span class="text-sm font-bold text-on-surface">Verified Property</span> -->
        </div>
        <h1 class="text-4xl md:text-5xl font-headline font-extrabold tracking-tight text-on-surface">
          <?php the_title(); ?>
        </h1>
        <?php if ($subtitle): ?>
          <h2 class="text-xl md:text-2xl font-headline font-medium text-secondary -mt-1">
            <?php echo esc_html($subtitle); ?>
          </h2>
        <?php endif; ?>
        <p class="text-secondary flex items-center gap-1 font-medium">
          <span class="material-symbols-outlined text-base">location_on</span>
          <?php echo esc_html($location); ?>
        </p>
      </div>
    </section>
    <!-- Content Grid -->
    <section class="max-w-screen-2xl mx-auto px-8">
      <div class="grid grid-cols-1 lg:grid-cols-12 gap-12">
        <!-- Main Content Area -->
        <div class="lg:col-span-8 space-y-12">
          <!-- Quick Details Bar -->
          <div class="grid grid-cols-2 md:grid-cols-5 gap-6 py-8 border-b border-outline-variant/20">
            <div class="flex items-center gap-3">
              <span class="material-symbols-outlined text-primary text-3xl">group</span>
              <div>
                <p class="text-[10px] uppercase tracking-wider font-bold text-secondary">Guests</p>
                <p class="font-bold"><?php echo esc_html($guests); ?> People</p>
              </div>
            </div>
            <div class="flex items-center gap-3">
              <span class="material-symbols-outlined text-primary text-3xl">king_bed</span>
              <div>
                <p class="text-[10px] uppercase tracking-wider font-bold text-secondary">Bedrooms</p>
                <p class="font-bold"><?php echo esc_html($bedrooms); ?> Bedrooms</p>
              </div>
            </div>
            <div class="flex items-center gap-3">
              <span class="material-symbols-outlined text-primary text-3xl">bathtub</span>
              <div>
                <p class="text-[10px] uppercase tracking-wider font-bold text-secondary">Bathrooms</p>
                <p class="font-bold"><?php echo esc_html($bathrooms); ?> Baths</p>
              </div>
            </div>
            <div class="flex items-center gap-3">
              <span class="material-symbols-outlined text-primary text-3xl">login</span>
              <div>
                <p class="text-[10px] uppercase tracking-wider font-bold text-secondary">Check-in After:</p>
                <p class="font-bold"><?php echo esc_html($checkin_after); ?></p>
              </div>
            </div>
            <div class="flex items-center gap-3">
              <span class="material-symbols-outlined text-primary text-3xl">logout</span>
              <div>
                <p class="text-[10px] uppercase tracking-wider font-bold text-secondary">Checkout Before:</p>
                <p class="font-bold"><?php echo esc_html($checkout_before); ?></p>
              </div>
            </div>
          </div>
          <!-- Description -->
          <article class="space-y-6">
            <h2 class="text-3xl font-headline font-bold">Refined Urban
              Sanctuary</h2>
            <div class="prose prose-zinc max-w-none text-secondary leading-relaxed text-lg font-body">
              <p><?php echo get_the_excerpt() ?: wp_trim_words(get_the_content(), 50); ?></p>
            </div>
            <button class="text-primary font-bold flex items-center gap-1 hover:underline no-print group"
              onclick="toggleModal('descriptionModal')">
              Read more <span
                class="material-symbols-outlined text-sm transition-transform group-hover:translate-x-1">arrow_forward</span>
            </button>
          </article>
          <!-- Amenities Section (Simplified) -->
          <section class="space-y-8">
            <h3 class="text-2xl font-headline font-bold">Curated Amenities</h3>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-x-8 gap-y-6">
              <?php
              $count = 0;
              foreach ($amenity_list as $term):
                if ($count < 6):
                  // Simple icon mapping based on name keywords
                  $icon = 'check_circle';
                  $name_lc = strtolower($term->name);
                  if (strpos($name_lc, 'wifi') !== false)
                    $icon = 'wifi';
                  elseif (strpos($name_lc, 'ac') !== false || strpos($name_lc, 'air cond') !== false)
                    $icon = 'ac_unit';
                  elseif (strpos($name_lc, 'park') !== false)
                    $icon = 'local_parking';
                  elseif (strpos($name_lc, 'pool') !== false)
                    $icon = 'pool';
                  elseif (strpos($name_lc, 'kitchen') !== false)
                    $icon = 'kitchen';
                  elseif (strpos($name_lc, 'tv') !== false)
                    $icon = 'tv';
                  ?>
                  <div class="flex items-center gap-4">
                    <span class="material-symbols-outlined text-primary text-3xl"><?php echo esc_html($icon); ?></span>
                    <p class="font-medium text-lg"><?php echo esc_html($term->name); ?></p>
                  </div>
                  <?php
                  $count++;
                endif;
              endforeach;
              if (empty($amenity_list))
                echo '<p class="text-secondary italic">No amenities listed.</p>';
              ?>
            </div>
            <button
              class="mt-4 px-8 py-3 rounded-xl border border-outline-variant font-bold text-on-surface hover:bg-surface-container transition-all"
              onclick="toggleModal('amenitiesModal')">
              See all <?php echo count($amenity_list); ?> amenities
            </button>
          </section>
          <!-- Availability Calendar Section -->
          <section class="space-y-8 pt-8 border-t border-outline-variant/20">
            <div class="flex justify-between items-center">
              <h3 class="text-2xl font-headline font-bold">Availability</h3>
              <div class="flex gap-2">
                <button class="p-2 rounded-full border border-outline-variant hover:bg-white transition-all">
                  <span class="material-symbols-outlined">chevron_left</span>
                </button>
                <button class="p-2 rounded-full border border-outline-variant hover:bg-white transition-all">
                  <span class="material-symbols-outlined">chevron_right</span>
                </button>
              </div>
            </div>
            <div class="grid grid-cols-1 md:grid-cols-2 gap-12">
              <div class="space-y-4">
                <p class="font-bold text-center">December 2023</p>
                <div class="calendar-grid text-xs font-bold text-secondary mb-2">
                  <span class="text-center">S</span><span class="text-center">M</span><span
                    class="text-center">T</span><span class="text-center">W</span><span
                    class="text-center">T</span><span class="text-center">F</span><span class="text-center">S</span>
                </div>
                <div class="calendar-grid gap-2">
                  <span></span><span></span><span></span><span></span><span></span>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center hover:bg-primary-container/20">1</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center hover:bg-primary-container/20">2</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center bg-zinc-200 text-zinc-400 cursor-not-allowed">10</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center bg-zinc-200 text-zinc-400 cursor-not-allowed">11</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center bg-primary text-white font-bold">12</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center bg-primary/20 font-bold">13</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center bg-primary/20 font-bold">14</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center bg-primary/20 font-bold">15</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center bg-primary/20 font-bold">16</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center bg-primary text-white font-bold">17</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center hover:bg-primary-container/20">18</button>
                </div>
              </div>
              <div class="space-y-4">
                <p class="font-bold text-center">January 2024</p>
                <div class="calendar-grid text-xs font-bold text-secondary mb-2">
                  <span class="text-center">S</span><span class="text-center">M</span><span
                    class="text-center">T</span><span class="text-center">W</span><span
                    class="text-center">T</span><span class="text-center">F</span><span class="text-center">S</span>
                </div>
                <div class="calendar-grid gap-2">
                  <span></span>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center hover:bg-primary-container/20">1</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center hover:bg-primary-container/20">2</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center hover:bg-primary-container/20">3</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center hover:bg-primary-container/20">4</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center hover:bg-primary-container/20">5</button>
                  <button
                    class="h-10 w-full rounded-lg flex items-center justify-center hover:bg-primary-container/20">6</button>
                </div>
              </div>
            </div>
          </section>
          <!-- Map & Neighborhood -->
          <section class="space-y-8 pt-8 border-t border-outline-variant/20">
            <div class="flex justify-between items-end">
              <div>
                <h3 class="text-2xl font-headline font-bold">The Neighborhood</h3>
                <p class="text-secondary"><?php echo esc_html($location); ?></p>
              </div>
              <button class="text-primary font-bold flex items-center gap-1 hover:underline no-print">Explore
                guide</button>
            </div>
            <div
              class="beds24-map-container h-96 rounded-3xl overflow-hidden bg-surface-container-highest border border-outline-variant/10 shadow-inner relative group"
              data-lat="<?php echo esc_attr($latitude); ?>" data-lng="<?php echo esc_attr($longitude); ?>">
              <img alt="Map Area" class="w-full h-full object-cover grayscale opacity-80"
                src="https://lh3.googleusercontent.com/aida-public/AB6AXuDP25vKGvqwFuE6JeyaYqi8tVbbrsmLgy3BsMk_IHLxbZO_WKivv_Dyv8KpzUI1ShmVfieTqBhqQKE5bfYrrWEwLqK2itGyh_P9X2eMALp80M5iRct_xsK-BZMQPUAq4AZ9WgQ8s6sp8RT1IFLrlfI8n5Y2QnqaA8UWVtVLT38S7N-TeQVsBAc9AfGtOtH-gonTfrMYCLQ8VovXFzyq1C-kZPdyIZQve2rzeMVPJBqDtb2SpZIHcfkVRutxm9CVKItuAcgqrdts" />
              <div class="absolute inset-0 flex items-center justify-center">
                <div class="bg-primary p-4 rounded-full shadow-2xl animate-bounce">
                  <span class="material-symbols-outlined text-white text-3xl"
                    style="font-variation-settings: 'FILL' 1;">location_on</span>
                </div>
              </div>
            </div>
            <p class="text-secondary leading-relaxed">Located in the heart of
              downtown Toronto, this area is a vibrant mix of luxury shopping,
              world-class dining, and cultural landmarks.</p>
          </section>
          <!-- Reviews Section -->
          <section class="space-y-10 pt-8 border-t border-outline-variant/20">
            <div class="flex flex-col items-center text-center mb-16">
              <div class="flex items-center gap-2 mb-4">
                <span class="material-symbols-outlined text-primary text-4xl"
                  style="font-variation-settings: 'FILL' 1;">star</span>
                <h3 class="text-4xl md:text-5xl font-headline font-extrabold tracking-tight">Guest
                  Journal</h3>
              </div>
              <p class="text-xl text-secondary font-medium"><?php echo number_format($average_rating, 1); ?> ·
                <?php echo esc_html($total_reviews); ?> Reviews
                from our global community
              </p>
            </div>

            <?php if (!empty($all_reviews)): ?>
              <div class="grid grid-cols-1 md:grid-cols-2 gap-8">
                <?php foreach ($all_reviews as $review): ?>
                  <div class="bg-white p-8 rounded-3xl border border-outline-variant/10">
                    <div class="flex items-center gap-4 mb-6">
                      <div
                        class="w-14 h-14 rounded-full bg-primary/10 flex items-center justify-center font-bold text-primary">
                        <?php echo substr(esc_html($review['name']), 0, 1); ?>
                      </div>
                      <div>
                        <p class="font-bold"><?php echo esc_html($review['name']); ?></p>
                        <p class="text-xs text-primary font-bold uppercase tracking-widest">
                          <?php echo esc_html($review['date']); ?>
                        </p>
                      </div>
                      <div class="ml-auto flex">
                        <?php for ($i = 1; $i <= 5; $i++): ?>
                          <span class="material-symbols-outlined text-primary text-sm"
                            style="font-variation-settings: 'FILL' <?php echo $i <= $review['rating'] ? 1 : 0; ?>;">star</span>
                        <?php endfor; ?>
                      </div>
                    </div>
                    <p class="text-lg italic text-on-surface">"<?php echo esc_html($review['comment']); ?>"</p>
                  </div>
                <?php endforeach; ?>
              </div>
            <?php else: ?>
              <p class="text-center text-secondary italic">No reviews yet for this listing.</p>
            <?php endif; ?>

            <div class="pt-12 flex justify-center no-print">
              <button
                class="px-12 py-4 rounded-full border-2 border-primary text-primary hover:bg-primary hover:text-white transition-all font-bold text-lg shadow-md">
                Read all <?php echo esc_html($total_reviews); ?> stories
              </button>
            </div>
          </section>
          <!-- Redesigned Essential Knowledge Section -->
          <section class="mt-16 no-print">
            <div class="bg-surface-container rounded-lg p-10 md:p-12">
              <h3 class="text-2xl font-headline font-extrabold mb-10 text-on-surface">Essential
                Knowledge</h3>
              <div class="grid grid-cols-1 md:grid-cols-3 gap-12">
                <!-- HOUSE RULES -->
                <div class="space-y-6">
                  <div class="flex items-center gap-3">
                    <span class="material-symbols-outlined text-on-surface text-xl">gavel</span>
                    <h4 class="font-headline font-bold text-sm uppercase tracking-widest text-on-surface">House
                      Rules</h4>
                  </div>
                  <ul class="space-y-3 text-sm font-medium text-secondary">
                    <li>Smoking Allowed: <strong><?php echo $smoke_allowed === '1' ? 'Yes' : 'No'; ?></strong></li>
                    <li>Pets Allowed: <strong><?php echo $pets_allowed === '1' ? 'Yes' : 'No'; ?></strong></li>
                    <li>Parties Allowed: <strong><?php echo $party_allowed === '1' ? 'Yes' : 'No'; ?></strong></li>
                    <li>Children Allowed: <strong><?php echo $children_allowed === '1' ? 'Yes' : 'No'; ?></strong></li>
                    <?php if (!empty($additional_rules)): ?>
                      <li class="pt-2 border-t border-outline-variant/30">
                        <span class="block text-xs font-bold uppercase tracking-tighter opacity-70 mb-1">Additional
                          Rules</span>
                        <?php echo nl2br(esc_html($additional_rules)); ?>
                      </li>
                    <?php endif; ?>
                  </ul>
                </div>
                <!-- HEALTH & SAFETY -->
                <?php if (!empty($privacy_policy)) { ?>
                  <div class="space-y-6">
                    <div class="flex items-center gap-3">
                      <span class="material-symbols-outlined text-on-surface text-xl">health_and_safety</span>
                      <h4 class="font-headline font-bold text-sm uppercase tracking-widest text-on-surface">Health &
                        Safety</h4>
                    </div>
                    <div class="text-sm font-medium text-secondary leading-relaxed">
                      <?php echo $privacy_policy ? wp_kses_post($privacy_policy) : 'Standard safety protocols apply. Please check your arrival instructions for details.'; ?>
                    </div>
                  </div>
                <?php } ?>
                <?php if (!empty($cancellation_policy)) { ?>
                  <!-- Cancellation Policy -->
                  <div class="space-y-6">
                    <div class="flex items-center gap-3">
                      <span class="material-symbols-outlined text-on-surface text-xl">policy</span>
                      <h4 class="font-headline font-bold text-sm uppercase tracking-widest text-on-surface">Cancellation
                        Policy</h4>
                    </div>
                    <div class="space-y-4">
                      <div class="text-sm font-medium text-secondary leading-relaxed">
                        <?php echo $cancellation_policy ? wp_kses_post($cancellation_policy) : 'Standard cancellation policy applies. Please contact the host for specific terms.'; ?>
                      </div>
                    </div>
                  </div>
                <?php } ?>
              </div>
            </div>
          </section>
        </div>
        <!-- Sticky Booking Sidebar -->
        <aside class="lg:col-span-4 no-print hidden lg:block">
          <div class="sticky top-12 space-y-6">
            <div class="bg-white rounded-3xl p-8 shadow-2xl shadow-primary/5 border border-outline-variant/20">
              <div class="flex justify-between items-start mb-8">
                <div>
                  <span
                    class="text-3xl font-headline font-extrabold text-on-surface"><?php echo esc_html($price); ?></span>
                  <span class="text-secondary font-medium"> <?php echo esc_html($price_label); ?></span>
                </div>
                <div class="flex items-center gap-1">
                  <span class="material-symbols-outlined text-primary text-sm"
                    style="font-variation-settings: 'FILL' 1;">star</span>
                  <span class="font-bold text-sm"><?php echo number_format($average_rating, 1); ?></span>
                </div>
              </div>
              <div class="space-y-4 mb-8">
                <div
                  class="grid grid-cols-2 bg-surface-container-low rounded-xl overflow-hidden border border-outline-variant/10">
                  <div class="p-4 border-r border-outline-variant/10 hover:bg-white transition-colors cursor-pointer">
                    <label class="text-[10px] font-bold uppercase tracking-wider text-secondary">Check-in</label>
                    <p class="text-sm font-semibold">Dec 12, 2023</p>
                  </div>
                  <div class="p-4 hover:bg-white transition-colors cursor-pointer">
                    <label class="text-[10px] font-bold uppercase tracking-wider text-secondary">Check-out</label>
                    <p class="text-sm font-semibold">Dec 17, 2023</p>
                  </div>
                  <div
                    class="col-span-2 p-4 border-t border-outline-variant/10 hover:bg-white transition-colors cursor-pointer">
                    <label class="text-[10px] font-bold uppercase tracking-wider text-secondary">Guests</label>
                    <div class="flex justify-between items-center">
                      <p class="text-sm font-semibold">2 Adults, 1 Child</p>
                      <span class="material-symbols-outlined text-secondary">expand_more</span>
                    </div>
                  </div>
                </div>
              </div>
              <button
                class="w-full primary-gradient text-white py-4 rounded-2xl font-bold text-lg shadow-lg hover:shadow-xl hover:scale-[1.01] transition-all active:scale-95 mb-4 font-headline">
                Reserve My Stay
              </button>
              <p class="text-center text-xs text-secondary mb-8">You won't be
                charged yet</p>
              <div class="space-y-4 text-sm font-medium font-body">
                <div class="flex justify-between">
                  <span class="text-secondary underline decoration-dotted">5
                    nights x $420</span>
                  <span>$2,100</span>
                </div>
                <div class="flex justify-between">
                  <span class="text-secondary underline decoration-dotted">Luxury
                    service fee</span>
                  <span>$180</span>
                </div>
                <div class="flex justify-between pb-4 border-b border-outline-variant/10">
                  <span class="text-secondary underline decoration-dotted">Occupancy
                    taxes</span>
                  <span>$42</span>
                </div>
                <div class="flex justify-between text-lg font-headline font-extrabold pt-2">
                  <span>Total</span>
                  <span>$2,322</span>
                </div>
              </div>
            </div>
            <!-- <div class="bg-primary-fixed/20 p-6 rounded-3xl border border-primary/10 flex items-center gap-4">
              <div class="bg-primary w-12 h-12 rounded-full flex items-center justify-center flex-shrink-0 shadow-sm">
                <span class="material-symbols-outlined text-white text-2xl">workspace_premium</span>
              </div>
              <div>
                <p class="text-on-primary-fixed font-bold text-sm">Waypost
                  Elite Guarantee</p>
                <p class="text-on-primary-fixed/70 text-xs">Verified luxury
                  standards with 24/7 curated concierge support.</p>
              </div>
            </div> -->
          </div>
        </aside>
      </div>
    </section>
  </main>
  <script>
    function toggleModal(id) {
      const modal = document.getElementById(id);
      if (modal.classList.contains('hidden')) {
        modal.classList.remove('hidden');
        document.body.style.overflow = 'hidden';
      } else {
        modal.classList.add('hidden');
        document.body.style.overflow = 'auto';
      }
    }
  </script>

  <?php get_footer(); ?>
