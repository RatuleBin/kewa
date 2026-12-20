<?php
/** Logged-in Academy catalog. Authentication is enforced in template_redirect. */
if ( ! defined( 'ABSPATH' ) ) { exit; }
$catalog = shortcode_exists( 'carefirst_courses' ) ? trim( do_shortcode( '[carefirst_courses width="inherit"]' ) ) : '';
get_header();
?>
<main id="content" class="lc-academy-private">
	<nav aria-label="Academy navigation"><a href="<?php echo esc_url( home_url( '/carefirst-academy/' ) ); ?>">About the Academy</a><a href="<?php echo esc_url( function_exists( 'carefirst_lms_dashboard_url' ) ? carefirst_lms_dashboard_url() : home_url( '/student-dashboard/' ) ); ?>">My dashboard</a><a href="<?php echo esc_url( wp_logout_url( home_url( '/carefirst-academy/' ) ) ); ?>">Sign out</a></nav>
	<h1>Explore courses</h1>
	<p>Choose a course and learn at your own pace. Your enrolled courses are available in your dashboard.</p>
	<?php if ( $catalog ) : ?>
		<?php echo $catalog; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- LMS shortcode output. ?>
	<?php else : ?>
		<p>Courses are not available right now. Please contact Academy support for assistance.</p>
	<?php endif; ?>
</main>
<?php get_footer(); ?>
