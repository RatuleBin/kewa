<?php
/** Template Name: LakeCare Booking */
if (!defined('ABSPATH')) { exit; }
get_header();
?>
<main id="main-content" class="lakecare-page lc-booking-page">
  <?php if (have_posts()) : while (have_posts()) : the_post(); ?>
    <section class="lc-booking-intro"><div class="lc-booking-inner">
      <span class="lc-booking-eyebrow">Schedule with LakeCare</span>
      <h1><?php the_title(); ?></h1>
          <p>Choose a session and a time that works for you. Times are shown in the LakeCare booking timezone. Avoid including sensitive medical, crisis, or payment details in optional booking notes.</p>
    </div></section>
    <div class="lc-booking-inner lc-booking-widget">
      <?php if (shortcode_exists('session_booking')) : ?>
        <?php
        $booking_content = (string) get_post_field('post_content', get_the_ID());
        the_content();
        if (!has_shortcode($booking_content, 'session_booking')) {
            echo do_shortcode('[session_booking]'); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- shortcode output is trusted plugin HTML.
        }
        ?>
      <?php else : ?>
        <section class="lc-booking-unavailable" role="status" aria-labelledby="lc-booking-unavailable-title">
          <h2 id="lc-booking-unavailable-title">Online booking is unavailable</h2>
          <p>You can still contact LakeCare to ask about scheduling. Booking requests are not being accepted until the theme booking feature is available.</p>
          <?php if (current_user_can('manage_options')) : ?>
            <p class="lc-booking-admin-note">The theme-integrated booking module did not load. Confirm the latest LakeCare theme files are deployed, then contact site support if booking remains unavailable.</p>
          <?php endif; ?>
          <a class="lc-booking-contact" href="<?php echo esc_url(home_url('/contact-us/?inquiry_type=Booking%20Request')); ?>">Contact LakeCare</a>
        </section>
      <?php endif; ?>
    </div>
  <?php endwhile; endif; ?>
</main>
<?php get_footer(); ?>
