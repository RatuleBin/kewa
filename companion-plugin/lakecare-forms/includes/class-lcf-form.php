<?php
/**
 * Base class for every LakeCare form.
 *
 * Gives each form, for free: shortcode, asset registration, AJAX hooks (logged
 * in + out), a private "submissions" post type under the LakeCare Forms menu,
 * a settings sub-page, and per-IP rate limiting.
 *
 * A form class only has to supply its config and implement:
 *   handle_submission(), render_template(), localize_data(),
 *   admin_columns(), admin_column_content(), render_meta_box(),
 *   render_settings_page(), sanitize_settings(), default_settings().
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

abstract class LCF_Form {

	/**
	 * Config keys:
	 *  id, label, file (__FILE__ of the form), shortcode, action, cpt, option,
	 *  settings_slug, settings_group, rate_prefix, js_object, asset_handle,
	 *  cpt_labels (name, singular, not_found), menu_icon.
	 */
	protected $config = array();

	public function __construct() {
		$this->config = $this->config();
	}

	/** @return array Form configuration (see list above). */
	abstract protected function config();

	abstract public function handle_submission();
	abstract protected function render_template();
	abstract protected function localize_data();
	abstract protected function default_settings();
	abstract public function sanitize_settings( $input );
	abstract public function render_settings_page();
	abstract public function admin_columns( $columns );
	abstract public function admin_column_content( $column, $post_id );
	abstract public function render_meta_box( $post );

	/* ------------------------------------------------------------------
	 * Config accessors
	 * ---------------------------------------------------------------- */

	public function id()            { return $this->config['id']; }
	public function label()         { return $this->config['label']; }
	public function shortcode()     { return $this->config['shortcode']; }
	public function cpt()           { return $this->config['cpt']; }
	public function settings_slug() { return $this->config['settings_slug']; }
	protected function action()     { return $this->config['action']; }
	protected function option()     { return $this->config['option']; }

	protected function path( $relative ) {
		return plugin_dir_path( $this->config['file'] ) . ltrim( $relative, '/' );
	}

	protected function url( $relative ) {
		$relative = ltrim( $relative, '/' );
		if ( defined( 'LCF_THEME_MODE' ) && LCF_THEME_MODE ) {
			return trailingslashit( get_template_directory_uri() ) . 'companion-plugin/lakecare-forms/forms/' . $this->id() . '/' . $relative;
		}
		return plugins_url( $relative, $this->config['file'] );
	}

	/** Truncate text without requiring the optional mbstring extension. */
	protected function truncate( $text, $length ) {
		$text   = (string) $text;
		$length = max( 0, (int) $length );
		if ( function_exists( 'mb_substr' ) ) {
			return mb_substr( $text, 0, $length, 'UTF-8' );
		}
		if ( false !== preg_match_all( '/./us', $text, $chars ) ) {
			return implode( '', array_slice( $chars[0], 0, $length ) );
		}
		return substr( $text, 0, $length );
	}

	/* ------------------------------------------------------------------
	 * Wiring
	 * ---------------------------------------------------------------- */

	public function boot() {
		add_shortcode( $this->config['shortcode'], array( $this, 'render_shortcode' ) );
		add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );

		add_action( 'wp_ajax_' . $this->action(), array( $this, 'handle_submission' ) );
		add_action( 'wp_ajax_nopriv_' . $this->action(), array( $this, 'handle_submission' ) );

		add_action( 'init', array( $this, 'register_post_type' ) );
		add_action( 'admin_menu', array( $this, 'add_settings_page' ), 20 );
		add_action( 'admin_init', array( $this, 'register_settings' ) );
		add_action( 'add_meta_boxes', array( $this, 'add_meta_box' ) );
		add_filter( 'manage_' . $this->cpt() . '_posts_columns', array( $this, 'admin_columns' ) );
		add_action( 'manage_' . $this->cpt() . '_posts_custom_column', array( $this, 'admin_column_content' ), 10, 2 );
	}

	/* ------------------------------------------------------------------
	 * Settings
	 * ---------------------------------------------------------------- */

	public function get_settings() {
		return wp_parse_args( get_option( $this->option(), array() ), $this->default_settings() );
	}

	public function add_settings_page() {
		add_submenu_page(
			LCF_MENU_SLUG,
			$this->label() . ' Settings',
			$this->label() . ' Settings',
			'manage_options',
			$this->settings_slug(),
			array( $this, 'render_settings_page' )
		);
	}

	public function register_settings() {
		register_setting(
			$this->config['settings_group'],
			$this->option(),
			array( 'sanitize_callback' => array( $this, 'sanitize_settings' ) )
		);
	}

	/* ------------------------------------------------------------------
	 * Front end
	 * ---------------------------------------------------------------- */

	public function register_assets() {
		$handle = $this->config['asset_handle'];

		// Shared by every form; registering the same handle twice is harmless.
		wp_register_style(
			'lcf-fonts',
			'https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Judson:ital,wght@0,400;0,700;1,400&display=swap',
			array(),
			null
		);
		wp_register_style( $handle, $this->url( 'assets/css/form.css' ), array( 'lcf-fonts' ), LCF_VERSION );
		wp_register_script( $handle, $this->url( 'assets/js/form.js' ), array(), LCF_VERSION, true );
		wp_localize_script( $handle, $this->config['js_object'], $this->localize_data() );

		// Enqueue in wp_enqueue_scripts so styles reach the document head even when a theme template renders the shortcode directly.
		global $post;
		$has_shortcode = $post instanceof WP_Post && has_shortcode( $post->post_content, $this->shortcode() );
		$page_slug     = isset( $this->config['page_slug'] ) ? $this->config['page_slug'] : '';
		if ( is_singular() && ( $has_shortcode || ( $page_slug && is_page( $page_slug ) ) ) ) {
			wp_enqueue_style( $handle );
			wp_enqueue_script( $handle );
		}
	}

	public function render_shortcode() {
		wp_enqueue_style( $this->config['asset_handle'] );
		wp_enqueue_script( $this->config['asset_handle'] );

		ob_start();
		$this->render_template();
		return ob_get_clean();
	}

	/* ------------------------------------------------------------------
	 * Shared helpers
	 * ---------------------------------------------------------------- */

	/** Parse a "a@x.com, b@y.com" setting into valid addresses (falls back to admin email). */
	protected function recipients( $raw ) {
		$list = array_filter( array_map( 'sanitize_email', preg_split( '/[\s,;]+/', (string) $raw ) ) );
		return $list ? $list : array( get_option( 'admin_email' ) );
	}

	/* ------------------------------------------------------------------
	 * Rate limiting (per IP, per hour)
	 * ---------------------------------------------------------------- */

	private function rate_key() {
		$ip = isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		return $this->config['rate_prefix'] . md5( $ip );
	}

	protected function is_rate_limited( $limit ) {
		if ( $limit <= 0 ) {
			return false;
		}
		return (int) get_transient( $this->rate_key() ) >= $limit;
	}

	protected function bump_rate_limit() {
		$key = $this->rate_key();
		set_transient( $key, (int) get_transient( $key ) + 1, HOUR_IN_SECONDS );
	}

	/* ------------------------------------------------------------------
	 * Submissions post type (listed under LakeCare Forms)
	 * ---------------------------------------------------------------- */

	public function register_post_type() {
		$l = $this->config['cpt_labels'];
		register_post_type(
			$this->cpt(),
			array(
				'labels'          => array(
					'name'          => $l['name'],
					'singular_name' => $l['singular'],
					'menu_name'     => $l['name'],
					'all_items'     => 'All ' . $l['name'],
					'edit_item'     => 'View ' . $l['singular'],
					'search_items'  => 'Search ' . $l['name'],
					'not_found'     => $l['not_found'],
				),
				'public'          => false,
				'show_ui'         => true,
				'show_in_menu'    => LCF_MENU_SLUG,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				// Inquiry and intake records contain personal information; admins only, including direct edit.php URLs.
				'capabilities'    => array(
					'edit_post'              => 'manage_options',
					'read_post'              => 'manage_options',
					'delete_post'            => 'manage_options',
					'edit_posts'             => 'manage_options',
					'edit_others_posts'      => 'manage_options',
					'publish_posts'           => 'manage_options',
					'read_private_posts'     => 'manage_options',
					'delete_posts'            => 'manage_options',
					'delete_private_posts'   => 'manage_options',
					'delete_published_posts' => 'manage_options',
					'delete_others_posts'    => 'manage_options',
					'edit_private_posts'     => 'manage_options',
					'edit_published_posts'   => 'manage_options',
					'create_posts'           => 'do_not_allow',
				),
				'map_meta_cap'    => true,
			)
		);
	}

	public function add_meta_box() {
		add_meta_box( $this->cpt() . '_details', $this->config['cpt_labels']['singular'] . ' details', array( $this, 'render_meta_box' ), $this->cpt(), 'normal', 'high' );
	}
}
