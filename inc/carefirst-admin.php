<?php
/** CareFirst Academy administration and companion plugin activation. */
if ( ! defined( 'ABSPATH' ) ) { exit; }

/** Install the bundled companion if absent and activate it when the theme is activated. */
function lakecare_activate_companion_academy() {
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	delete_transient( 'lakecare_academy_activation_notice' );
	$candidates = array();
	foreach ( get_plugins() as $file => $plugin ) {
		// The captured site identifies its LMS directory as carefirst-courses.
		if ( 0 === strpos( $file, 'carefirst-courses/' ) ) { $candidates[] = $file; }
	}
	if ( ! $candidates ) {
		$package = get_template_directory() . '/bundled-plugins/carefirst-courses.zip';
		if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) || ! is_readable( $package ) || file_exists( WP_PLUGIN_DIR . '/carefirst-courses' ) ) {
			set_transient( 'lakecare_academy_activation_notice', 'CareFirst Courses could not be installed automatically. Install the bundled plugin manually, or ask a site administrator for help.', WEEK_IN_SECONDS );
			return;
		}
		// Use WordPress's upgrader, never overwrite an existing plugin directory.
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		$upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
		$installed = $upgrader->install( $package );
		if ( is_wp_error( $installed ) || ! $installed ) {
			set_transient( 'lakecare_academy_activation_notice', 'CareFirst Courses could not be installed automatically. Upload the bundled plugin ZIP via Plugins, or ask your host for help with filesystem permissions.', WEEK_IN_SECONDS );
			return;
		}
		wp_clean_plugins_cache( true );
		foreach ( get_plugins() as $file => $plugin ) {
			if ( 0 === strpos( $file, 'carefirst-courses/' ) ) { $candidates[] = $file; }
		}
	}
	if ( 1 !== count( $candidates ) ) {
		$message = $candidates
			? 'Multiple plugins were found in the CareFirst Courses directory. Activate the correct LMS manually.'
			: 'CareFirst Courses is not installed. Install the genuine companion plugin, then activate it from Plugins.';
		set_transient( 'lakecare_academy_activation_notice', $message, WEEK_IN_SECONDS );
		return;
	}
	$file = $candidates[0];
	if ( is_plugin_active( $file ) ) { return; }
	if ( ! current_user_can( 'activate_plugin', $file ) ) {
		set_transient( 'lakecare_academy_activation_notice', 'CareFirst Courses could not be activated automatically. Ask an administrator with plugin activation permissions to activate it.', WEEK_IN_SECONDS );
		return;
	}
	if ( is_multisite() && is_network_only_plugin( $file ) ) {
		set_transient( 'lakecare_academy_activation_notice', 'CareFirst Courses requires network activation. Ask a network administrator to activate it.', WEEK_IN_SECONDS );
		return;
	}
	// Reuse the theme's empty placeholder instead of creating student-dashboard-2.
	// Never replace an existing LMS dashboard setting or a page containing user content.
	$assigned_dashboard = 0;
	if ( ! get_option( 'carefirst_lms_dashboard_page' ) ) {
		global $wpdb;
		$existing_shortcode_page = $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_type = 'page' AND post_status = 'publish' AND post_content LIKE '%[carefirst_dashboard%' LIMIT 1" );
		$placeholder = get_page_by_path( 'student-dashboard', OBJECT, 'page' );
		if ( ! $existing_shortcode_page && $placeholder && 'publish' === $placeholder->post_status && '' === trim( $placeholder->post_content ) && add_option( 'carefirst_lms_dashboard_page', (int) $placeholder->ID ) ) {
			$assigned_dashboard = (int) $placeholder->ID;
		}
	}
	$result = activate_plugin( $file );
	if ( is_wp_error( $result ) ) {
		if ( $assigned_dashboard && (int) get_option( 'carefirst_lms_dashboard_page' ) === $assigned_dashboard ) { delete_option( 'carefirst_lms_dashboard_page' ); }
		set_transient( 'lakecare_academy_activation_notice', 'CareFirst Courses could not be activated automatically: ' . $result->get_error_message(), WEEK_IN_SECONDS );
	}
}
add_action( 'after_switch_theme', 'lakecare_activate_companion_academy' );

/** Also run once when this theme is updated while already active.
 * A later deliberate plugin deactivation is not repeatedly overridden.
 */
function lakecare_academy_setup_on_theme_update() {
	if ( get_option( 'lakecare_academy_bundled_setup_v1' ) || ! current_user_can( 'manage_options' ) || ! current_user_can( 'activate_plugins' ) ) { return; }
	if ( ( isset( $_SERVER['REQUEST_METHOD'] ) && 'GET' !== $_SERVER['REQUEST_METHOD'] ) || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() ) || ( function_exists( 'wp_doing_cron' ) && wp_doing_cron() ) ) { return; }
	// Attempt once; a failed install can be retried explicitly on the setup screen.
	if ( ! add_option( 'lakecare_academy_bundled_setup_v1', 1, '', false ) ) { return; }
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	if ( is_plugin_active( 'carefirst-courses/carefirst-courses.php' ) ) { return; }
	lakecare_activate_companion_academy();
	if ( is_plugin_active( 'carefirst-courses/carefirst-courses.php' ) ) {
		set_transient( 'lakecare_academy_enabled_notice', 1, MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'edit.php?post_type=carefirst_course' ) );
		exit;
	}
}
add_action( 'admin_init', 'lakecare_academy_setup_on_theme_update', 20 );

function lakecare_academy_activation_admin_notice() {
	if ( ! current_user_can( 'manage_options' ) ) { return; }
	$message = get_transient( 'lakecare_academy_activation_notice' );
	if ( ! $message ) { return; }
	delete_transient( 'lakecare_academy_activation_notice' );
	echo '<div class="notice notice-warning is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
}
add_action( 'admin_notices', 'lakecare_academy_activation_admin_notice' );

/** Allow an administrator to install or enable the bundled LMS on an already-active theme. */
function lakecare_academy_enable_plugin() {
	if ( ! current_user_can( 'manage_options' ) || ! current_user_can( 'activate_plugins' ) ) {
		wp_die( esc_html__( 'You are not allowed to activate plugins.' ), '', array( 'response' => 403 ) );
	}
	check_admin_referer( 'lakecare_enable_academy' );
	lakecare_activate_companion_academy();
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	wp_clean_plugins_cache( true );
	if ( is_plugin_active( 'carefirst-courses/carefirst-courses.php' ) ) {
		set_transient( 'lakecare_academy_enabled_notice', 1, MINUTE_IN_SECONDS );
		wp_safe_redirect( admin_url( 'edit.php?post_type=carefirst_course' ) );
	} else {
		wp_safe_redirect( admin_url( 'admin.php?page=lakecare-academy' ) );
	}
	exit;
}
add_action( 'admin_post_lakecare_enable_academy', 'lakecare_academy_enable_plugin' );

function lakecare_academy_enabled_admin_notice() {
	if ( ! current_user_can( 'manage_options' ) || ! get_transient( 'lakecare_academy_enabled_notice' ) ) { return; }
	delete_transient( 'lakecare_academy_enabled_notice' );
	echo '<div class="notice notice-success is-dismissible"><p>CareFirst Courses is active. Use the CareFirst Academy menu to manage courses, students, payments, reviews and settings. Review payment settings before accepting enrollments.</p></div>';
}
add_action( 'admin_notices', 'lakecare_academy_enabled_admin_notice' );

/** Provide an administrator entry point without replacing the standalone LMS. */
function lakecare_academy_register_admin_page() {
	global $menu;
	foreach ( (array) $menu as $item ) {
		if ( isset( $item[1], $item[2] ) && 'edit.php?post_type=carefirst_course' === $item[2] && current_user_can( $item[1] ) ) { return; }
	}
	add_menu_page( 'CareFirst Academy', 'CareFirst Academy', 'manage_options', 'lakecare-academy', 'lakecare_academy_admin_page', 'dashicons-welcome-learn-more', 58 );
}
add_action( 'admin_menu', 'lakecare_academy_register_admin_page', 99 );

function lakecare_academy_admin_page() {
	if ( ! current_user_can( 'manage_options' ) ) { wp_die( esc_html__( 'You are not allowed to access this page.' ) ); }
	require_once ABSPATH . 'wp-admin/includes/plugin.php';
	$matches = array();
	foreach ( get_plugins() as $file => $plugin ) {
		if ( preg_match( '/care[\s-]*first/i', $plugin['Name'] . ' ' . $file ) ) {
			$matches[ $file ] = $plugin;
		}
	}
	global $menu;
	$academy_menus = array();
	foreach ( (array) $menu as $item ) {
		if ( empty( $item[0] ) || empty( $item[1] ) || empty( $item[2] ) || 'lakecare-academy' === $item[2] || ! current_user_can( $item[1] ) ) { continue; }
		if ( ! preg_match( '/care[\s-]*first/i', wp_strip_all_tags( $item[0] ) ) ) { continue; }
		$slug = $item[2];
		// Only link to local WordPress admin pages registered by the plugin.
		if ( ! preg_match( '/^[a-zA-Z0-9_.\/-]+(?:\?[a-zA-Z0-9_=&%-]+)?$/', $slug ) || 0 === strpos( $slug, '/' ) || false !== strpos( $slug, '..' ) ) { continue; }
		$url = false !== strpos( $slug, '.php' ) ? admin_url( $slug ) : admin_url( 'admin.php?page=' . rawurlencode( $slug ) );
		$academy_menus[] = array( 'title' => wp_strip_all_tags( $item[0] ), 'url' => $url );
	}
	?>
	<div class="wrap">
		<h1>CareFirst Academy</h1>
		<p>This is the LakeCare theme's shortcut to the standalone CareFirst Academy plugin. Courses, students, and enrollments are managed by the plugin, not by this theme.</p>
		<h2>Plugin status</h2>
		<?php if ( $matches ) : ?>
			<ul>
			<?php foreach ( $matches as $file => $plugin ) : ?>
				<li><strong><?php echo esc_html( $plugin['Name'] ); ?></strong> — <?php echo is_plugin_active( $file ) ? 'Active' : 'Inactive'; ?></li>
			<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p>No installed plugin with CareFirst in its name or file path was found. The plugin ZIP is bundled in the theme under bundled-plugins.</p>
		<?php endif; ?>
		<?php if ( ! is_plugin_active( 'carefirst-courses/carefirst-courses.php' ) && current_user_can( 'activate_plugins' ) ) : ?>
			<?php if ( isset( $matches['carefirst-courses/carefirst-courses.php'] ) || current_user_can( 'install_plugins' ) ) : ?>
				<form action="<?php echo esc_url( admin_url( 'admin-post.php' ) ); ?>" method="post">
					<?php wp_nonce_field( 'lakecare_enable_academy' ); ?>
					<input type="hidden" name="action" value="lakecare_enable_academy">
					<?php submit_button( 'Install / activate CareFirst Courses', 'primary', 'submit', false ); ?>
				</form>
				<p>After activation, the Academy management menu will replace this status page. The supplied plugin can allow free demo enrollments until payment is configured.</p>
			<?php else : ?>
				<p>Ask an administrator with permission to install plugins to install and activate CareFirst Courses.</p>
			<?php endif; ?>
		<?php endif; ?>
		<p>Course shortcode: <strong><?php echo shortcode_exists( 'carefirst_courses' ) ? 'Available' : 'Not available'; ?></strong>. Student dashboard shortcode: <strong><?php echo shortcode_exists( 'carefirst_dashboard' ) ? 'Available' : 'Not available'; ?></strong>.</p>
		<?php if ( $academy_menus ) : ?>
			<h2>Plugin administration</h2><ul>
			<?php foreach ( $academy_menus as $academy_menu ) : ?>
				<li><a href="<?php echo esc_url( $academy_menu['url'] ); ?>"><?php echo esc_html( $academy_menu['title'] ); ?></a></li>
			<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p>No accessible CareFirst plugin menu was detected. If the plugin is installed, activate it and check its documentation or ask the site administrator about permissions.</p>
		<?php endif; ?>
		<p><a class="button button-primary" href="<?php echo esc_url( home_url( '/carefirst-academy/' ) ); ?>">View Academy page</a>
		<?php if ( current_user_can( 'activate_plugins' ) ) : ?>
			<a class="button" href="<?php echo esc_url( admin_url( 'plugins.php' ) ); ?>">Manage plugins</a>
		<?php elseif ( is_multisite() ) : ?>
			Ask a network administrator to install or activate the plugin if necessary.
		<?php endif; ?></p>
	</div>
	<?php
}

