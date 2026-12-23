<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$logo = get_template_directory_uri() . '/assets/images/uploads/2026/04/737047E3-C762-437D-8686-34965F934A9F-1.png';
?>
<footer class="lc-site-footer">
	<div class="lc-site-footer__inner">
		<div class="lc-site-footer__brand-column">
			<a class="lc-site-footer__brand" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="LakeCare home">
				<img src="<?php echo esc_url( $logo ); ?>" alt="LakeCare" width="120" height="172" loading="lazy">
			</a>
			<p>Rooted in healing, built for growth.</p>
		</div>
		<div class="lc-site-footer__links">
			<h2>Explore</h2>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/partnership/' ) ); ?>">Partnerships</a></li>
				<li><a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Contact Us</a></li>
			</ul>
		</div>
		<div class="lc-site-footer__social">
			<h2>Socials</h2>
			<ul><li>LinkedIn</li></ul>
		</div>
		<address class="lc-site-footer__contact">
			<h2>Contact Us</h2>
			<ul>
				<li><a href="<?php echo esc_url( home_url( '/contact-us/' ) ); ?>">Los Angeles, California</a></li>
				<li><a href="tel:+17249132207">+1 (724) 913-2207</a></li>
				<li><a href="mailto:info@lakecare.com">info@lakecare.com</a></li>
			</ul>
		</address>
	</div>
	<div class="lc-site-footer__bottom">
		<p>Copyright © <?php echo esc_html( gmdate( 'Y' ) ); ?> LakeCare</p>
		<a class="lc-site-footer__policy" href="<?php echo esc_url( home_url( '/privacy-policy/' ) ); ?>">Privacy Policy</a>
	</div>
</footer>
