<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$home = home_url( '/' );
$logo = get_template_directory_uri() . '/assets/images/uploads/2026/04/737047E3-C762-437D-8686-34965F934A9F.png';
?>
<a class="lc-skip-link" href="#content">Skip to content</a>
<header class="lc-site-header">
	<div class="lc-site-header__inner">
		<a class="lc-site-header__brand" href="<?php echo esc_url( $home ); ?>" aria-label="LakeCare home">
			<img src="<?php echo esc_url( $logo ); ?>" alt="LakeCare" width="72" height="81">
		</a>
		<button class="lc-site-menu-toggle" type="button" aria-expanded="false" aria-controls="lc-primary-navigation" aria-label="Open navigation menu">
			<span></span><span></span><span></span>
		</button>
		<nav class="lc-primary-navigation" id="lc-primary-navigation" aria-label="Primary navigation">
			<ul class="lc-primary-navigation__list">
				<li><a href="<?php echo esc_url( $home ); ?>">Home</a></li>
				<li><a href="<?php echo esc_url( home_url( '/lake-care/' ) ); ?>">About LakeCare</a></li>
				<li class="lc-nav-has-children">
					<a href="<?php echo esc_url( home_url( '/carefirst-academy/' ) ); ?>">CareFirst Academy</a>
					<button class="lc-submenu-toggle" type="button" aria-expanded="false" aria-label="Show CareFirst Academy links"><span aria-hidden="true">⌄</span></button>
					<ul class="lc-submenu">
						<li><a href="<?php echo esc_url( home_url( '/student-login/' ) ); ?>">Student Login</a></li>
						<li><a href="<?php echo esc_url( home_url( '/student-dashboard/' ) ); ?>">Student Dashboard</a></li>
					</ul>
				</li>
				<li><a href="<?php echo esc_url( home_url( '/care-advocacy/' ) ); ?>">Care Advocacy</a></li>
				<li class="lc-nav-has-children">
					<a href="<?php echo esc_url( home_url( '/care-next/' ) ); ?>">Care Next</a>
					<button class="lc-submenu-toggle" type="button" aria-expanded="false" aria-label="Show Care Next links"><span aria-hidden="true">⌄</span></button>
					<ul class="lc-submenu">
						<li><a href="<?php echo esc_url( home_url( '/care-faith-youth/' ) ); ?>">CARE Faith Youth</a></li>
						<li><a href="<?php echo esc_url( home_url( '/care-community-youth/' ) ); ?>">CARE Community Youth</a></li>
					</ul>
				</li>
				<li><a href="<?php echo esc_url( home_url( '/care-media/' ) ); ?>">CARE Media</a></li>
			</ul>
		</nav>
		<a class="lc-site-header__cta" href="<?php echo esc_url( home_url( '/booking-now/' ) ); ?>">Booking Now</a>
	</div>
</header>
