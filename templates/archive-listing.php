<?php
/**
 * The template for displaying archive of Beds24 Listings.
 */

get_header(); ?>

<main id="primary" class="site-main beds24-archive-listing">

	<div class="beds24-archive-header">
		<div class="beds24-container">
			<?php
			the_archive_title( '<h1 class="page-title">', '</h1>' );
			the_archive_description( '<div class="archive-description">', '</div>' );
			?>
		</div>
	</div>

	<div class="beds24-container">
		<?php if ( have_posts() ) : ?>
			<div class="beds24-listings-grid">
				<?php
				while ( have_posts() ) :
					the_post();
					$post_id = get_the_ID();
					$raw_data = get_post_meta($post_id, 'beds24_raw_data', true);
					?>
					<article id="post-<?php the_ID(); ?>" <?php post_class( 'beds24-card' ); ?>>
						<?php if ( has_post_thumbnail() ) : ?>
							<a href="<?php the_permalink(); ?>" class="beds24-card-image">
								<?php the_post_thumbnail( 'medium_large' ); ?>
								<?php if (isset($raw_data['address'])): ?>
									<div class="beds24-card-overlay">
										<span><i class="dashicons dashicons-location"></i> <?php echo esc_html(explode(',', $raw_data['address'])[0]); ?></span>
									</div>
								<?php endif; ?>
							</a>
						<?php endif; ?>

						<div class="beds24-card-content">
							<h2 class="beds24-card-title">
								<a href="<?php the_permalink(); ?>"><?php the_title(); ?></a>
							</h2>
							
							<div class="beds24-card-excerpt">
								<?php echo wp_trim_words(get_the_excerpt(), 15); ?>
							</div>

							<div class="beds24-card-footer">
								<a href="<?php the_permalink(); ?>" class="beds24-btn-text">View Property <i class="dashicons dashicons-arrow-right-alt"></i></a>
							</div>
						</div>
					</article>
				<?php endwhile; ?>
			</div>

			<div class="beds24-pagination">
				<?php the_posts_navigation(); ?>
			</div>

		<?php else : ?>
			<div class="beds24-no-results">
				<p>No listings found. Please check back later.</p>
			</div>
		<?php endif; ?>
	</div>

</main>

<style>
.beds24-archive-listing { background: var(--beds24-bg); padding-bottom: 4rem; }
.beds24-archive-header { background: var(--beds24-primary); color: #fff; padding: 4rem 0; margin-bottom: 3rem; text-align: center; }
.beds24-archive-header h1 { color: #fff; margin: 0; font-size: 2.5rem; }
.beds24-listings-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(350px, 1fr)); gap: 30px; }
.beds24-card { background: #fff; border-radius: var(--beds24-radius); overflow: hidden; box-shadow: var(--beds24-shadow); transition: var(--beds24-transition); display: flex; flex-direction: column; border: 1px solid var(--beds24-border); }
.beds24-card:hover { transform: translateY(-5px); box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1); }
.beds24-card-image { position: relative; display: block; height: 240px; }
.beds24-card-image img { width: 100%; height: 100%; object-fit: cover; }
.beds24-card-overlay { position: absolute; bottom: 0; left: 0; right: 0; background: linear-gradient(transparent, rgba(0,0,0,0.7)); padding: 2rem 1.5rem 1rem; color: #fff; font-size: 0.875rem; }
.beds24-card-content { padding: 1.5rem; flex-grow: 1; display: flex; flex-direction: column; }
.beds24-card-title { font-size: 1.25rem; margin: 0 0 0.75rem; font-weight: 700; }
.beds24-card-title a { color: var(--beds24-primary); text-decoration: none; }
.beds24-card-excerpt { color: var(--beds24-text-light); font-size: 0.9375rem; margin-bottom: 1.5rem; flex-grow: 1; }
.beds24-card-footer { border-top: 1px solid var(--beds24-border); pt: 1rem; margin-top: auto; }
.beds24-btn-text { color: var(--beds24-secondary); font-weight: 700; text-decoration: none; font-size: 0.875rem; display: inline-flex; align-items: center; gap: 5px; }
.beds24-btn-text:hover { color: var(--beds24-primary); }
@media (max-width: 640px) {
    .beds24-listings-grid { grid-template-columns: 1fr; }
}
</style>

<?php
get_footer();
