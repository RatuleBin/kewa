<?php
if ( ! defined( 'ABSPATH' ) ) { exit; }
$home = home_url( '/' );
$logo = get_template_directory_uri() . '/assets/images/uploads/2026/04/737047E3-C762-437D-8686-34965F934A9F.png';
$current_slug = is_front_page() ? 'home' : sanitize_title( (string) get_post_field( 'post_name', get_queried_object_id() ) );
$current_attr = static function ( $slug ) use ( $current_slug ) { return $current_slug === $slug ? ' aria-current="page"' : ''; };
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
				<li><a href="<?php echo esc_url( $home ); ?>"<?php echo $current_attr( 'home' ); ?>>Home</a></li>
				<li><a href="<?php echo esc_url( home_url( '/lake-care/' ) ); ?>"<?php echo $current_attr( 'lake-care' ); ?>>About LakeCare</a></li>
				<li class="lc-nav-has-children<?php echo in_array( $current_slug, array( 'carefirst-academy', 'student-login', 'student-dashboard' ), true ) ? ' is-current-parent' : ''; ?>">
					<a href="<?php echo esc_url( home_url( '/carefirst-academy/' ) ); ?>"<?php echo $current_attr( 'carefirst-academy' ); ?>>CareFirst Academy</a>
					<button class="lc-submenu-toggle" type="button" aria-expanded="false" aria-label="Show CareFirst Academy links"><span aria-hidden="true">⌄</span></button>
					<ul class="lc-submenu">
						<li><a href="<?php echo esc_url( home_url( '/student-login/' ) ); ?>"<?php echo $current_attr( 'student-login' ); ?>>Student Login</a></li>
						<li><a href="<?php echo esc_url( home_url( '/student-dashboard/' ) ); ?>"<?php echo $current_attr( 'student-dashboard' ); ?>>Student Dashboard</a></li>
					</ul>
				</li>
				<li><a href="<?php echo esc_url( home_url( '/care-advocacy/' ) ); ?>"<?php echo $current_attr( 'care-advocacy' ); ?>>Care Advocacy</a></li>
				<li class="lc-nav-has-children<?php echo in_array( $current_slug, array( 'care-next', 'care-faith-youth', 'care-community-youth' ), true ) ? ' is-current-parent' : ''; ?>">
					<a href="<?php echo esc_url( home_url( '/care-next/' ) ); ?>"<?php echo $current_attr( 'care-next' ); ?>>Care Next</a>
					<button class="lc-submenu-toggle" type="button" aria-expanded="false" aria-label="Show Care Next links"><span aria-hidden="true">⌄</span></button>
					<ul class="lc-submenu">
						<li><a href="<?php echo esc_url( home_url( '/care-faith-youth/' ) ); ?>"<?php echo $current_attr( 'care-faith-youth' ); ?>>CARE Faith Youth</a></li>
						<li><a href="<?php echo esc_url( home_url( '/care-community-youth/' ) ); ?>"<?php echo $current_attr( 'care-community-youth' ); ?>>CARE Community Youth</a></li>
					</ul>
				</li>
				<li><a href="<?php echo esc_url( home_url( '/care-media/' ) ); ?>"<?php echo $current_attr( 'care-media' ); ?>>CARE Media</a></li>
			</ul>
		</nav>
		<a class="lc-site-header__cta" href="<?php echo esc_url( home_url( '/booking-now/' ) ); ?>">Booking Now</a>
	</div>
</header>
