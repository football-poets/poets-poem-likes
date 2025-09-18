<?php
/**
 * User Profile Likes template.
 *
 * Handles markup for the display of Likes on a User Profile screen.
 *
 * @package Poets_Poem_Likes
 * @since 1.0.0
 */

// Exit if accessed directly.
defined( 'ABSPATH' ) || exit;

?>
<!-- assets/templates/user-profile-likes.php -->
<h2><?php esc_html_e( 'User Likes', 'poets-poem-likes' ); ?></h2>

<table class="form-table">
	<tr>
		<th>
			<label for="user_likes"><?php esc_html_e( 'User Likes', 'poets-poem-likes' ); ?></label>
		</th>
		<td>
			<?php if ( $like_query->have_posts() ) : ?>
				<p>
				<?php while ( $like_query->have_posts() ) : ?>
					<?php $like_query->the_post(); ?>
					<?php echo esc_html( $sep ); ?><a href="<?php the_permalink(); ?>" title="<?php the_title_attribute(); ?>"><?php the_title(); ?></a>
					<?php $sep = ' &middot; '; ?>
				<?php endwhile; ?>
				</p>
			<?php else : ?>
				<p><?php esc_html_e( 'Not liked anything yet.', 'poets-poem-likes' ); ?></p>
			<?php endif; ?>
		</td>
	</tr>
</table>
