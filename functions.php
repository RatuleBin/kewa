<?php
/** LakeCare theme setup and site structure. */
if (!defined('ABSPATH')) { exit; }

function lakecare_theme_setup() {
    add_theme_support('title-tag');
    add_theme_support('post-thumbnails');
    add_theme_support('custom-logo', array(
        'height' => 392,
        'width' => 350,
        'flex-height' => true,
        'flex-width' => true,
    ));
    add_theme_support('html5', array('search-form', 'gallery', 'caption', 'style', 'script'));
}
add_action('after_setup_theme', 'lakecare_theme_setup');

/**
 * Load LakeCare Forms from the theme so contact and intake forms do not require
 * a separately installed plugin. If the standalone plugin is active, let it
 * own the bootstrap for this request to avoid duplicate classes and hooks.
 */
function lakecare_boot_embedded_forms() {
    if (class_exists('LCF_Registry', false)) {
        return;
    }

    // Avoid duplicate shortcodes if either legacy standalone form is active.
    if (class_exists('LakeCare_Contact_Form', false) || class_exists('LakeCare_Intake_Form', false)) {
        return;
    }

    $forms_dir = trailingslashit(get_template_directory()) . 'companion-plugin/lakecare-forms/';
    if (!is_readable($forms_dir . 'includes/class-lcf-form.php') || !is_readable($forms_dir . 'includes/class-lcf-registry.php')) {
        return;
    }

    if (!defined('LCF_VERSION')) { define('LCF_VERSION', '1.3.1'); }
    if (!defined('LCF_FILE')) { define('LCF_FILE', $forms_dir . 'lakecare-forms.php'); }
    if (!defined('LCF_DIR')) { define('LCF_DIR', $forms_dir); }
    if (!defined('LCF_MENU_SLUG')) { define('LCF_MENU_SLUG', 'lakecare-forms'); }
    if (!defined('LCF_THEME_MODE')) { define('LCF_THEME_MODE', true); }

    require_once $forms_dir . 'includes/class-lcf-form.php';
    require_once $forms_dir . 'includes/class-lcf-registry.php';
    LCF_Registry::instance()->boot();
}
add_action('after_setup_theme', 'lakecare_boot_embedded_forms', 20);

/** Offer a safe one-click handoff from the old standalone plugin to the theme module. */
function lakecare_forms_standalone_notice() {
    if (!is_admin() || !current_user_can('activate_plugins')) {
        return;
    }
    if (!function_exists('is_plugin_active')) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }

    $plugin_file = 'lakecare-forms/lakecare-forms.php';
    if (!is_plugin_active($plugin_file)) {
        return;
    }

    $deactivate_url = add_query_arg(
        array('action' => 'deactivate', 'plugin' => $plugin_file),
        admin_url('plugins.php')
    );
    $deactivate_url = wp_nonce_url($deactivate_url, 'deactivate-plugin_' . $plugin_file);
    echo '<div class="notice notice-info"><p><strong>LakeCare Forms is built into this theme.</strong> The standalone plugin is still active. You can deactivate it; the theme will continue to provide the forms and existing submissions/settings will be kept. <a class="button" href="' . esc_url($deactivate_url) . '">Switch to theme-integrated forms</a></p></div>';
}
add_action('admin_notices', 'lakecare_forms_standalone_notice');

/**
 * Keep the CareFirst student-only wp-admin redirect from blocking users who
 * have legitimate WordPress site/plugin management capabilities. This is a
 * redirect exception only; WordPress still enforces access on each admin page.
 */
function lakecare_allow_staff_wp_admin_access($block_admin) {
    $staff_capabilities = array(
        'manage_options',
        'activate_plugins',
        'install_plugins',
        'update_plugins',
        'edit_plugins',
        'switch_themes',
    );

    foreach ($staff_capabilities as $capability) {
        if (current_user_can($capability)) {
            return false;
        }
    }

    return $block_admin;
}
add_filter('carefirst_lms_block_admin', 'lakecare_allow_staff_wp_admin_access', 10, 1);

/** Use the LakeCare logo as the public site icon when the theme renders the page head. */
function lakecare_theme_favicon() {
    remove_action('wp_head', 'wp_site_icon', 99);
    $favicon_url = get_theme_file_uri('/assets/images/lakecare-favicon.png');
    $favicon_ico_url = get_theme_file_uri('/assets/images/lakecare-favicon.ico');
    $touch_icon_url = get_theme_file_uri('/assets/images/apple-touch-icon.png');
    printf('<link rel="icon" type="image/png" sizes="64x64" href="%s">' . "\n", esc_url($favicon_url));
    printf('<link rel="shortcut icon" href="%s">' . "\n", esc_url($favicon_ico_url));
    printf('<link rel="apple-touch-icon" sizes="180x180" href="%s">' . "\n", esc_url($touch_icon_url));
}
add_action('wp_head', 'lakecare_theme_favicon', 1);

function lakecare_enqueue_assets() {
    $theme_dir = get_template_directory();
    $theme_uri = get_template_directory_uri();
    $theme_css_path = get_stylesheet_directory() . '/style.css';
    $theme_css_version = file_exists($theme_css_path) ? (string) filemtime($theme_css_path) : '1.0.0';

    wp_enqueue_style('lakecare-google-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Judson:ital,wght@0,400;0,700;1,400&display=swap', array(), null);
    wp_enqueue_style('lakecare-theme', get_stylesheet_uri(), array('lakecare-google-fonts'), $theme_css_version);

    if (is_front_page()) {
        $home_path = $theme_dir . '/assets/css/home-page.css';
        $home_version = file_exists($home_path) ? (string) filemtime($home_path) : '1.0.0';
        wp_enqueue_style('lakecare-home-page', $theme_uri . '/assets/css/home-page.css', array('lakecare-theme'), $home_version);
    }

    if (is_page('sustainability-in-life')) {
        $sustainability_path = $theme_dir . '/assets/css/sustainability-in-life.css';
        $sustainability_version = file_exists($sustainability_path) ? (string) filemtime($sustainability_path) : '1.0.0';
        wp_enqueue_style('lakecare-sustainability-in-life', $theme_uri . '/assets/css/sustainability-in-life.css', array('lakecare-theme'), $sustainability_version);
    }
    if (is_page('about-lakecare')) {
        $about_path = $theme_dir . '/assets/css/about-lakecare.css';
        $about_version = file_exists($about_path) ? (string) filemtime($about_path) : '1.0.0';
        wp_enqueue_style('lakecare-about-lakecare', $theme_uri . '/assets/css/about-lakecare.css', array('lakecare-theme'), $about_version);
    }
    if (is_page('about-us')) {
        $about_us_path = $theme_dir . '/assets/css/about-us.css';
        $about_us_version = file_exists($about_us_path) ? (string) filemtime($about_us_path) : '1.0.0';
        wp_enqueue_style('lakecare-about-us', $theme_uri . '/assets/css/about-us.css', array('lakecare-theme'), $about_us_version);
    }
    if (is_page('our-team')) {
        $team_path = $theme_dir . '/assets/css/our-team.css';
        $team_version = file_exists($team_path) ? (string) filemtime($team_path) : '1.0.0';
        wp_enqueue_style('lakecare-our-team', $theme_uri . '/assets/css/our-team.css', array('lakecare-theme'), $team_version);
    }
    if (is_page(array('kewa-lake', 'keziah-kazi', 'nason-buchanan'))) {
        $team_profile_path = $theme_dir . '/assets/css/team-profiles.css';
        $team_profile_version = file_exists($team_profile_path) ? (string) filemtime($team_profile_path) : '1.0.0';
        wp_enqueue_style('lakecare-team-profiles', $theme_uri . '/assets/css/team-profiles.css', array('lakecare-theme'), $team_profile_version);
    }
    if (is_page('privacy-policy')) {
        $privacy_path = $theme_dir . '/assets/css/privacy-policy.css';
        $privacy_version = file_exists($privacy_path) ? (string) filemtime($privacy_path) : '1.0.0';
        wp_enqueue_style('lakecare-privacy', $theme_uri . '/assets/css/privacy-policy.css', array('lakecare-theme'), $privacy_version);
    }
    if (is_page('care-next')) {
        $care_next_path = $theme_dir . '/assets/css/care-next.css';
        $care_next_version = file_exists($care_next_path) ? (string) filemtime($care_next_path) : '1.0.0';
        wp_enqueue_style('lakecare-care-next', $theme_uri . '/assets/css/care-next.css', array('lakecare-theme'), $care_next_version);
    }
    if (is_page('care-faith')) {
        $care_faith_path = $theme_dir . '/assets/css/care-faith.css';
        $care_faith_version = file_exists($care_faith_path) ? (string) filemtime($care_faith_path) : '1.0.0';
        wp_enqueue_style('lakecare-care-faith', $theme_uri . '/assets/css/care-faith.css', array('lakecare-theme'), $care_faith_version);
    }
    if (is_page('care-advocacy')) {
        $care_advocacy_path = $theme_dir . '/assets/css/care-advocacy.css';
        $care_advocacy_version = file_exists($care_advocacy_path) ? (string) filemtime($care_advocacy_path) : '1.0.0';
        wp_enqueue_style('lakecare-care-advocacy', $theme_uri . '/assets/css/care-advocacy.css', array('lakecare-theme'), $care_advocacy_version);
    }
    if (is_page('partnership')) {
        $partnership_path = $theme_dir . '/assets/css/partnership.css';
        $partnership_version = file_exists($partnership_path) ? (string) filemtime($partnership_path) : '1.0.0';
        wp_enqueue_style('lakecare-partnership', $theme_uri . '/assets/css/partnership.css', array('lakecare-theme'), $partnership_version);
    }
    if (is_page('care-community')) {
        $care_community_path = $theme_dir . '/assets/css/care-community.css';
        $care_community_version = file_exists($care_community_path) ? (string) filemtime($care_community_path) : '1.0.0';
        wp_enqueue_style('lakecare-care-community', $theme_uri . '/assets/css/care-community.css', array('lakecare-theme'), $care_community_version);
    }
    if (is_page(array('the-care-project', 'care-project'))) {
        $project_path = $theme_dir . '/assets/css/care-project.css';
        $project_version = file_exists($project_path) ? (string) filemtime($project_path) : '1.0.0';
        wp_enqueue_style('lakecare-care-project', $theme_uri . '/assets/css/care-project.css', array('lakecare-theme'), $project_version);
    }
    if (is_page('matters-of-the-heart')) {
        $moth_path = $theme_dir . '/assets/css/matters-of-the-heart.css';
        $moth_version = file_exists($moth_path) ? (string) filemtime($moth_path) : '1.0.0';
        wp_enqueue_style('lakecare-matters-of-the-heart', $theme_uri . '/assets/css/matters-of-the-heart.css', array('lakecare-theme'), $moth_version);
    }
    if (is_page(array('carefirst-academy', 'academy-courses'))) {
        $academy_path = $theme_dir . '/assets/css/carefirst-academy.css';
        $academy_version = file_exists($academy_path) ? (string) filemtime($academy_path) : '1.0.0';
        wp_enqueue_style('lakecare-carefirst-academy', $theme_uri . '/assets/css/carefirst-academy.css', array('lakecare-theme'), $academy_version);
    }

    if (is_page('contact-us')) {
        $contact_path = $theme_dir . '/assets/css/contact-us.css';
        $contact_version = file_exists($contact_path) ? (string) filemtime($contact_path) : '1.0.0';
        wp_enqueue_style('lakecare-contact-us', $theme_uri . '/assets/css/contact-us.css', array('lakecare-theme'), $contact_version);
    }

    $nav_script = $theme_dir . '/assets/js/site-navigation.js';
    wp_enqueue_script('lakecare-navigation', $theme_uri . '/assets/js/site-navigation.js', array(), file_exists($nav_script) ? (string) filemtime($nav_script) : '1.0.0', true);
}
add_action('wp_enqueue_scripts', 'lakecare_enqueue_assets');

/** Load the shared typography and brand system after page-specific styles. */
function lakecare_enqueue_design_system() {
    $design_path = get_template_directory() . '/assets/css/design-system.css';
    $design_uri = get_template_directory_uri() . '/assets/css/design-system.css';
    wp_enqueue_style(
        'lakecare-design-system',
        $design_uri,
        array('lakecare-theme'),
        file_exists($design_path) ? (string) filemtime($design_path) : '1.0.0'
    );
}
add_action('wp_enqueue_scripts', 'lakecare_enqueue_design_system', 100);

/** Bundled plugins required for Session Booking and CareFirst Academy courses. */
function lakecare_companion_plugins() {
    $bundle_dir = get_template_directory() . '/companion-plugin/';
    return array(
        'Session Booking' => array(
            'main_file' => 'lakecare-session-booking/session-booking.php',
            'package' => $bundle_dir . 'lakecare-session-booking.zip',
        ),
        'CareFirst Courses' => array(
            'main_file' => 'carefirst-courses/carefirst-courses.php',
            'package' => $bundle_dir . 'carefirst-courses.zip',
        ),
    );
}

function lakecare_missing_companion_plugins() {
    if ( ! function_exists( 'is_plugin_active' ) ) {
        require_once ABSPATH . 'wp-admin/includes/plugin.php';
    }
    $missing = array();
    foreach ( lakecare_companion_plugins() as $name => $plugin ) {
        if ( ! is_plugin_active( $plugin['main_file'] ) ) {
            $missing[ $name ] = $plugin;
        }
    }
    return $missing;
}

/** One-click installs and activates the bundled Session Booking and CareFirst Courses plugins. */
function lakecare_companion_plugin_notice() {
    if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
        return;
    }
    $result = get_transient( 'lakecare_companion_setup_result' );
    if ( is_array( $result ) ) {
        delete_transient( 'lakecare_companion_setup_result' );
        $class = ! empty( $result['ok'] ) ? 'notice-success' : 'notice-error';
        echo '<div class="notice ' . esc_attr( $class ) . '"><p>' . esc_html( isset( $result['message'] ) ? $result['message'] : '' ) . '</p></div>';
    }
    $missing = lakecare_missing_companion_plugins();
    if ( ! $missing ) {
        return;
    }
    $url = wp_nonce_url( admin_url( 'admin-post.php?action=lakecare_setup_companion_plugins' ), 'lakecare_setup_companion_plugins' );
    echo '<div class="notice notice-info"><p><strong>LakeCare features:</strong> contact and intake forms are built into the theme; booking and CareFirst Academy courses use bundled plugins. <a class="button button-primary" href="' . esc_url( $url ) . '">Install and activate booking and Academy plugins</a></p></div>';
}
add_action( 'admin_notices', 'lakecare_companion_plugin_notice' );

function lakecare_setup_companion_plugins() {
    if ( ! current_user_can( 'install_plugins' ) || ! current_user_can( 'activate_plugins' ) ) {
        wp_die( esc_html__( 'You are not allowed to install LakeCare plugins.', 'lakecare' ), '', array( 'response' => 403 ) );
    }
    check_admin_referer( 'lakecare_setup_companion_plugins' );
    require_once ABSPATH . 'wp-admin/includes/plugin.php';
    require_once ABSPATH . 'wp-admin/includes/file.php';
    require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';

    $errors = array();
    foreach ( lakecare_missing_companion_plugins() as $name => $plugin ) {
        if ( ! file_exists( WP_PLUGIN_DIR . '/' . $plugin['main_file'] ) ) {
            if ( ! is_readable( $plugin['package'] ) ) {
                $errors[] = $name . ' package is missing from the theme.';
                continue;
            }
            $temporary_zip = wp_tempnam( basename( $plugin['package'] ) );
            if ( ! $temporary_zip || ! copy( $plugin['package'], $temporary_zip ) ) {
                $errors[] = 'Could not prepare the ' . $name . ' package for installation.';
                continue;
            }
            $local_package = static function ( $reply, $package ) use ( $temporary_zip ) {
                return $package === $temporary_zip ? $temporary_zip : $reply;
            };
            add_filter( 'upgrader_pre_download', $local_package, 10, 2 );
            $upgrader = new Plugin_Upgrader( new Automatic_Upgrader_Skin() );
            $installed = $upgrader->install( $temporary_zip );
            remove_filter( 'upgrader_pre_download', $local_package, 10 );
            if ( file_exists( $temporary_zip ) ) {
                wp_delete_file( $temporary_zip );
            }
            if ( is_wp_error( $installed ) ) {
                $errors[] = $name . ': ' . $installed->get_error_message();
                continue;
            }
            if ( ! $installed || ! file_exists( WP_PLUGIN_DIR . '/' . $plugin['main_file'] ) ) {
                $errors[] = 'WordPress could not install ' . $name . '. Check filesystem permissions and try again.';
                continue;
            }
        }
        // Keep activation hooks enabled: bundled plugins create their database tables and defaults there.
        $activated = activate_plugin( $plugin['main_file'], '', false, false );
        if ( is_wp_error( $activated ) ) {
            $errors[] = $name . ': ' . $activated->get_error_message();
        }
    }

    $ok = empty( $errors );
    $message = $ok ? 'Session Booking and CareFirst Courses are installed and active. Contact and intake forms are provided by the theme.' : implode( ' ', $errors );
    set_transient( 'lakecare_companion_setup_result', array( 'ok' => $ok, 'message' => $message ), MINUTE_IN_SECONDS );
    wp_safe_redirect( admin_url( 'plugins.php' ) );
    exit;
}
add_action( 'admin_post_lakecare_setup_companion_plugins', 'lakecare_setup_companion_plugins' );

// The theme already loads the LakeCare Inter/Judson font pair used by the companion booking plugin.
add_filter('ssb_load_google_fonts', '__return_false');

function lakecare_page_definitions() {
    return array(
        array('title' => 'Home', 'slug' => 'home'),
        array('title' => 'About Us', 'slug' => 'about-us', 'template' => 'page-about-us.php'),
        array('title' => 'Our Team', 'slug' => 'our-team', 'template' => 'page-our-team.php'),
        array('title' => 'Kewa Lake', 'slug' => 'kewa-lake', 'parent' => 'our-team', 'template' => 'page-kewa-lake.php'),
        array('title' => 'Keziah Kazi', 'slug' => 'keziah-kazi', 'parent' => 'our-team', 'template' => 'page-keziah-kazi.php'),
        array('title' => 'Nason Buchanan', 'slug' => 'nason-buchanan', 'parent' => 'our-team', 'template' => 'page-nason-buchanan.php'),
        array('title' => 'About LakeCare', 'slug' => 'about-lakecare', 'template' => 'page-about-lakecare.php'),
        array('title' => 'CareFirst Academy', 'slug' => 'carefirst-academy', 'template' => 'page-carefirst-academy.php'),
        array('title' => 'Academy Courses', 'slug' => 'academy-courses', 'template' => 'page-academy-courses.php', 'content' => '[carefirst_courses]'),
        array('title' => 'CARE Advocacy', 'slug' => 'care-advocacy', 'template' => 'page-care-advocacy.php'),
        array('title' => 'Matters of the Heart', 'slug' => 'matters-of-the-heart', 'template' => 'page-matters-of-the-heart.php'),
        array('title' => 'CARE Next', 'slug' => 'care-next', 'template' => 'page-care-next.php'),
        array('title' => 'CARE Faith Youth', 'slug' => 'care-faith', 'parent' => 'care-next', 'template' => 'page-care-faith.php'),
        array('title' => 'CARE Community Youth', 'slug' => 'care-community', 'parent' => 'care-next', 'template' => 'page-care-community.php'),
        array('title' => 'CARE Media', 'slug' => 'care-media', 'template' => 'page-care-media.php'),
        array('title' => 'Schedule a Session', 'slug' => 'booking-now', 'template' => 'page-booking-now.php', 'content' => '[session_booking]'),
        array('title' => 'Partnerships', 'slug' => 'partnership', 'template' => 'page-partnership.php'),
        array('title' => 'Contact Us', 'slug' => 'contact-us', 'template' => 'page-contact-us.php'),
        array('title' => 'Privacy Policy', 'slug' => 'privacy-policy', 'template' => 'page-privacy-policy.php'),
    );
}

function lakecare_ensure_pages() {
    $page_ids = array();
    foreach (lakecare_page_definitions() as $page) {
        $lookup_path = !empty($page['parent']) ? $page['parent'] . '/' . $page['slug'] : $page['slug'];
        $existing = get_page_by_path($lookup_path, OBJECT, 'page');
        if (!$existing && !empty($page['parent'])) {
            $existing = get_page_by_path($page['slug'], OBJECT, 'page');
        }
        $parent_id = !empty($page['parent']) && !empty($page_ids[$page['parent']]) ? $page_ids[$page['parent']] : 0;
        if ($existing) {
            $page_ids[$page['slug']] = (int) $existing->ID;
            if ($existing->post_title !== $page['title']) {
                wp_update_post(array('ID' => $existing->ID, 'post_title' => $page['title']));
            }
            $current_template = get_post_meta($existing->ID, '_wp_page_template', true);
            // These pages have first-party templates; restore them if Elementor or a stale template was selected.
            if (!empty($page['template']) && $current_template !== $page['template']) {
                update_post_meta($existing->ID, '_wp_page_template', $page['template']);
            }
            if ($parent_id && (int) $existing->post_parent !== (int) $parent_id) {
                wp_update_post(array('ID' => $existing->ID, 'post_parent' => $parent_id));
            }
            if (!empty($page['content'])) {
                $content = trim((string) $existing->post_content);
                $shortcode = '';
                if (preg_match('/^\s*\[([A-Za-z0-9_-]+)/', $page['content'], $match)) {
                    $shortcode = $match[1];
                }
                $has_required_shortcode = $shortcode && has_shortcode($content, $shortcode);
                if (!$has_required_shortcode) {
                    $content = $content ? $content . "\n\n" . $page['content'] : $page['content'];
                    wp_update_post(array('ID' => $existing->ID, 'post_content' => $content));
                }
            }
            continue;
        }
        $id = wp_insert_post(array(
            'post_type' => 'page',
            'post_status' => 'publish',
            'post_title' => $page['title'],
            'post_name' => $page['slug'],
            'post_parent' => $parent_id,
            'post_content' => !empty($page['content']) ? $page['content'] : '',
        ));
        if (!is_wp_error($id) && $id) {
            $page_ids[$page['slug']] = (int) $id;
            if (!empty($page['template'])) {
                update_post_meta($id, '_wp_page_template', $page['template']);
            }
        }
    }
    return $page_ids;
}

/** Provision the requested pages once per theme structure version. */
function lakecare_provision_site() {
    if (get_option('lakecare_site_structure_version') === '20') { return; }

    // Prevent simultaneous first page loads from creating duplicate pages.
    $lock_option = 'lakecare_site_structure_lock';
    $lock_time = (int) get_option($lock_option, 0);
    if ($lock_time && (time() - $lock_time) > 300) {
        delete_option($lock_option);
    }
    if (!add_option($lock_option, time(), '', 'no')) { return; }

    try {
        if (get_option('lakecare_site_structure_version') === '20') { return; }
        $page_ids = lakecare_ensure_pages();

        // Retire confirmed legacy public pages without deleting their content, including both historical CARE Project slugs.
        foreach (array('the-care-project', 'care-project', 'sustainability-in-life') as $retired_slug) {
            $retired_pages = get_posts(array(
                'post_type' => 'page',
                'post_status' => array('publish', 'private', 'draft'),
                'name' => $retired_slug,
                'numberposts' => -1,
                'fields' => 'ids',
            ));
            foreach ($retired_pages as $retired_id) {
                wp_update_post(array('ID' => (int) $retired_id, 'post_status' => 'draft'));
            }
        }
        foreach (lakecare_page_definitions() as $page) {
            if (empty($page_ids[$page['slug']])) { return; }
        }

        // The supplied Home design is the requested site front page.
        if (!empty($page_ids['home'])) {
            update_option('show_on_front', 'page');
            update_option('page_on_front', $page_ids['home']);
        }
        if (!empty($page_ids['privacy-policy']) && !get_option('wp_page_for_privacy_policy')) {
            update_option('wp_page_for_privacy_policy', $page_ids['privacy-policy']);
        }
        update_option('lakecare_site_structure_version', '20');
    } finally {
        delete_option($lock_option);
    }
}
add_action('init', 'lakecare_provision_site', 20);
add_action('after_switch_theme', 'lakecare_provision_site');
