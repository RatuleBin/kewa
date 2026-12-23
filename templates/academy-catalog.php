<?php
/** Logged-in Academy catalog. Authentication is enforced in template_redirect. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$catalog = shortcode_exists( 'carefirst_courses' ) ? trim( do_shortcode( '[carefirst_courses width="inherit"]' ) ) : '';
get_header();
?>
<main id="content" class="lc-academy-private">
	<nav aria-label="Academy navigation"><a href="<?php echo esc_url( home_url( '/carefirst-academy/' ) ); ?>">About the Academy</a><?php if ( is_user_logged_in() ) : ?><a href="<?php echo esc_url( function_exists( 'carefirst_lms_dashboard_url' ) ? carefirst_lms_dashboard_url() : home_url( '/student-dashboard/' ) ); ?>">My dashboard</a><a href="<?php echo esc_url( wp_logout_url( home_url( '/carefirst-academy/' ) ) ); ?>">Sign out</a><?php else : ?><a href="<?php echo esc_url( home_url( '/student-login/' ) ); ?>">Student Login</a><?php endif; ?></nav>
	<h1>Explore Courses</h1>
	<p>Review public course descriptions and enrollment availability. Course instruction is available only to authorized learners in their private dashboard.</p>
	<?php echo lakecare_academy_complimentary_form(); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- escaped registration form markup. ?>
	<?php if ( $catalog ) : ?>
		<?php echo $catalog; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- LMS shortcode output. ?>
	<?php else : ?>
		<p>Courses are not available right now. Please contact Academy support for assistance.</p>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
