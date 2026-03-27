<?php
/**
 * The template for displaying archive of Beds24 Listings.
 */

get_header(); ?>

<main id="primary" class="site-main beds24-archive">

	<?php if ( have_posts() ) : ?>

		<header class="page-header">
			<?php
			the_archive_title( '<h1 class="page-title">', '</h1>' );
			the_archive_description( '<div class="archive-description">', '</div>' );
			?>
		</header><!-- .page-header -->

		<div class="beds24-listings-container">
			<?php
			/* Start the Loop */
			while ( have_posts() ) :
				the_post();

				$post_id = get_the_ID();
				?>
				<article id="post-<?php the_ID(); ?>" <?php post_class( 'beds24-listing-card' ); ?>>
					
					<header class="entry-header">
						<?php
						if ( has_post_thumbnail() ) {
							echo '<a href="' . esc_url( get_permalink() ) . '">';
							the_post_thumbnail( 'medium' );
							echo '</a>';
						}
						the_title( sprintf( '<h2 class="entry-title"><a href="%s" rel="bookmark">', esc_url( get_permalink() ) ), '</a></h2>' );
						?>
					</header>

					<div class="entry-summary">
						<?php the_excerpt(); ?>
						<p><a class="beds24-btn" href="<?php the_permalink(); ?>">View Details & Book</a></p>
					</div><!-- .entry-summary -->
				</article>

			<?php endwhile; ?>
		</div>

		<?php the_posts_navigation(); ?>

	<?php else : ?>

		<p>No listings found. Please check back later.</p>

	<?php endif; ?>

</main><!-- #main -->

<?php
get_sidebar();
get_footer();
