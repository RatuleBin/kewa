<?php
/**
 * Plugin Name: Session Booking
 * Description: Appointment booking for LakeCare approved sessions. Add it to any page with the shortcode [session_booking].
 * Version: 1.5.7
 * Requires PHP: 7.4
 * License: GPL-2.0-or-later
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! defined( 'SSB_VERSION' ) ) {
	define( 'SSB_VERSION', '1.5.7' );
}
if ( ! defined( 'SSB_URL' ) ) {
	$ssb_url = defined( 'SSB_THEME_MODE' ) && SSB_THEME_MODE
		? trailingslashit( get_template_directory_uri() ) . 'companion-plugin/lakecare-session-booking/'
		: plugin_dir_url( __FILE__ );
	define( 'SSB_URL', $ssb_url );
}

require_once plugin_dir_path( __FILE__ ) . 'includes/class-ssb-emails.php';

if ( ! ( defined( 'SSB_THEME_MODE' ) && SSB_THEME_MODE ) ) {
	register_activation_hook( __FILE__, [ 'SSB', 'activate' ] );
	register_deactivation_hook( __FILE__, function () {
		wp_clear_scheduled_hook( 'ssb_send_reminders' );
	} );
}

final class SSB {

	private static $assets_localized = false;

	/* ------------------------------------------------------------------ *
	 * Setup
	 * ------------------------------------------------------------------ */

	public static function init() {
		add_action( 'init', [ __CLASS__, 'register_cpt' ], 10 );
		add_action( 'init', [ __CLASS__, 'maybe_seed' ], 20 );
		add_action( 'add_meta_boxes', [ __CLASS__, 'add_meta_box' ] );
		add_action( 'save_post_ssb_session', [ __CLASS__, 'save_meta' ] );
		add_filter( 'manage_ssb_session_posts_columns', [ __CLASS__, 'cols' ] );
		add_action( 'manage_ssb_session_posts_custom_column', [ __CLASS__, 'col_val' ], 10, 2 );
		add_shortcode( 'session_booking', [ __CLASS__, 'shortcode' ] );
		add_action( 'wp_enqueue_scripts', [ __CLASS__, 'enqueue_frontend_assets' ], 5 );
		add_action( 'wp_ajax_ssb_slots', [ __CLASS__, 'ajax_slots' ] );
		add_action( 'wp_ajax_nopriv_ssb_slots', [ __CLASS__, 'ajax_slots' ] );
		add_action( 'wp_ajax_ssb_book', [ __CLASS__, 'ajax_book' ] );
		add_action( 'wp_ajax_nopriv_ssb_book', [ __CLASS__, 'ajax_book' ] );
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ], 9 );
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu_settings' ], 11 );
		if ( ! ( defined( 'SSB_THEME_MODE' ) && SSB_THEME_MODE ) ) {
			add_filter( 'plugin_action_links_' . plugin_basename( __FILE__ ), [ __CLASS__, 'action_links' ] );
		}
		add_action( 'admin_init', [ __CLASS__, 'register_settings' ] );
		add_action( 'admin_post_ssb_status', [ __CLASS__, 'admin_status' ] );
		SSB_Emails::init();
	}

	public static function table() {
		global $wpdb;
		return $wpdb->prefix . 'ssb_bookings';
	}

	public static function activate() {
		global $wpdb;
		require_once ABSPATH . 'wp-admin/includes/upgrade.php';
		$t = self::table();
		$c = $wpdb->get_charset_collate();
		dbDelta( "CREATE TABLE $t (
			id bigint(20) unsigned NOT NULL AUTO_INCREMENT,
			service varchar(40) NOT NULL,
			name varchar(120) NOT NULL,
			email varchar(190) NOT NULL,
			phone varchar(40) NOT NULL DEFAULT '',
			notes text NULL,
			start_dt datetime NOT NULL,
			end_dt datetime NOT NULL,
			status varchar(20) NOT NULL DEFAULT 'pending',
			prereq tinyint(1) NOT NULL DEFAULT 0,
			created datetime NOT NULL,
			PRIMARY KEY  (id),
			KEY start_dt (start_dt)
		) $c;" );
	}

	/* ------------------------------------------------------------------ *
	 * Services and settings
	 * ------------------------------------------------------------------ */

	public static function legacy_services() {
		return [
			'discovery'   => [
				'name'     => '30-Minute Discovery Call',
				'subtitle' => '',
				'tag'      => 'Complimentary',
				'duration' => 30,
				'prereq'   => [],
				'summary'  => 'A short, one-on-one call designed to understand where you are and determine alignment for the process. This is not a full session and not a space for deep exploration or inner healing.',
				'points'   => [ 'Identify where you currently are', 'Provide clarity on the process and structure', 'Walk through the timeline and expectations', 'Determine next steps moving forward' ],
			],
			'guidance'    => [
				'name'     => 'Guidance Session',
				'subtitle' => 'One-on-One Life Session',
				'tag'      => '',
				'duration' => 90,
				'prereq'   => [],
				'summary'  => 'Personalized guidance and support tailored to your unique journey. Grounded in the core principles of identity, awareness, forgiveness, and critical thinking, you will work with a facilitator to unpack challenges, set actionable goals, and develop sustainable strategies for personal and professional growth.',
				'points'   => [],
			],
			'sozo'        => [
				'name'     => 'Sozo Inner Healing Session',
				'subtitle' => '',
				'tag'      => '',
				'duration' => 150,
				'prereq'   => [ 'I have completed Matters of the Heart', 'I commit to following through with the Next Step Session' ],
				'summary'  => 'A guided, prayer-based session focused on:',
				'points'   => [ 'Healing emotional wounds', 'Breaking false beliefs', 'Restoring identity' ],
			],
			'forgiveness' => [
				'name'     => 'Forgiveness Session',
				'subtitle' => '',
				'tag'      => '',
				'duration' => 90,
				'prereq'   => [ 'I have completed Matters of the Heart', 'I commit to following through with the Next Step Session' ],
				'summary'  => 'A guided session focused on:',
				'points'   => [ 'Releasing hurt', 'Processing pain', 'Walking through biblical forgiveness' ],
			],
			'nextstep'    => [
				'name'     => 'Next Step Session',
				'subtitle' => '',
				'tag'      => '',
				'duration' => 90,
				'prereq'   => [],
				'summary'  => 'A personalized session to help you move forward with clarity, direction, and grounded identity after your foundational and inner healing work. Focus areas:',
				'points'   => [ 'Processing what was revealed during Sozo / Forgiveness', 'Solidifying identity and truth', 'Breaking lingering patterns or confusion', 'Establishing clear, practical next steps' ],
			],
		];
	}

	public static function default_settings() {
		return [
			'days'         => [ 1, 2, 3, 4, 5 ],
			'start'        => '09:00',
			'end'          => '17:00',
			'interval'     => 30,
			'buffer'       => 15,
			'min_notice'   => 24,
			'max_days'     => 60,
			'blocked'      => '',
			'auto_confirm' => 0,
			'admin_email'  => get_option( 'admin_email' ),
			'notify_emails' => '',
			'meeting_info' => '',
			'page_id'      => 0,
		];
	}

	public static function settings() {
		return wp_parse_args( get_option( 'ssb_settings', [] ), self::default_settings() );
	}

	/* ------------------------------------------------------------------ *
	 * Sessions (custom post type, shown as Bookings > Sessions)
	 * ------------------------------------------------------------------ */

	public static function register_cpt() {
		register_post_type( 'ssb_session', [
			'labels'          => [
				'name'               => 'Sessions',
				'singular_name'      => 'Session',
				'add_new'            => 'Add New Session',
				'add_new_item'       => 'Add New Session',
				'edit_item'          => 'Edit Session',
				'all_items'          => 'Sessions',
				'search_items'       => 'Search Sessions',
				'not_found'          => 'No sessions yet.',
				'not_found_in_trash' => 'No sessions in the trash.',
			],
			'public'          => false,
			'show_ui'         => true,
			'show_in_menu'    => 'ssb-bookings', // appears as a submenu under Bookings.
			'show_in_rest'    => false, // classic editor: simple title + description box.
			'supports'        => [ 'title', 'editor', 'page-attributes' ],
			'capability_type' => 'post',
			'capabilities'    => [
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
			],
			'map_meta_cap'    => true,
			'has_archive'     => false,
			'rewrite'         => false,
		] );
	}

	/** First run (or upgrade from 1.0.0): retain legacy sessions as drafts pending approval. */
	public static function maybe_seed() {
		// The legacy default catalog has not been approved for the current website revision.
		// Keep all existing records, but take the old seeded services out of public availability.
		if ( '2' !== get_option( 'ssb_catalog_review_version' ) ) {
			$legacy_slugs = array_keys( self::legacy_services() );
			$legacy_posts = get_posts( [
				'post_type'   => 'ssb_session',
				'post_status' => [ 'publish', 'draft', 'pending', 'private' ],
				'numberposts' => -1,
			] );
			foreach ( $legacy_posts as $legacy_post ) {
				$legacy_slug = get_post_meta( $legacy_post->ID, '_ssb_slug', true );
				if ( in_array( $legacy_slug, $legacy_slugs, true ) && 'publish' === $legacy_post->post_status ) {
					wp_update_post( [ 'ID' => $legacy_post->ID, 'post_status' => 'draft' ] );
				}
			}
			update_option( 'ssb_catalog_review_version', '2' );
		}

		if ( get_option( 'ssb_seeded' ) ) {
			return;
		}
		update_option( 'ssb_seeded', 1 );

		$old   = get_option( 'ssb_settings', [] );
		$saved = is_array( $old ) && isset( $old['services'] ) && is_array( $old['services'] ) ? $old['services'] : [];
		$order = 0;
		foreach ( self::legacy_services() as $slug => $svc ) {
			$dur     = isset( $saved[ $slug ]['duration'] ) ? max( 5, (int) $saved[ $slug ]['duration'] ) : $svc['duration'];
			$pid     = wp_insert_post( [
				'post_type'    => 'ssb_session',
				'post_title'   => $svc['name'],
				'post_content' => $svc['summary'],
				'post_status'  => 'draft',
				'menu_order'   => $order++,
			] );
			if ( $pid && ! is_wp_error( $pid ) ) {
				update_post_meta( $pid, '_ssb_slug', $slug ); // keeps old bookings linked.
				update_post_meta( $pid, '_ssb_duration', $dur );
				update_post_meta( $pid, '_ssb_subtitle', $svc['subtitle'] );
				update_post_meta( $pid, '_ssb_tag', $svc['tag'] );
				update_post_meta( $pid, '_ssb_points', implode( "\n", $svc['points'] ) );
				update_post_meta( $pid, '_ssb_prereq', implode( "\n", $svc['prereq'] ) );
			}
		}
	}

	private static function lines( $text ) {
		return array_values( array_filter( array_map( 'trim', preg_split( '/\r\n|\r|\n/', (string) $text ) ), 'strlen' ) );
	}

	/** All sessions, keyed by session id. 'enabled' is true when the session is Published (Draft = hidden). */
	public static function services() {
		$posts = get_posts( [
			'post_type'   => 'ssb_session',
			'post_status' => [ 'publish', 'draft', 'pending', 'private' ],
			'numberposts' => -1,
			'orderby'     => [ 'menu_order' => 'ASC', 'date' => 'ASC' ],
		] );
		$out = [];
		foreach ( $posts as $p ) {
			$id         = get_post_meta( $p->ID, '_ssb_slug', true ) ?: 'p' . $p->ID;
			$out[ $id ] = [
				'name'     => $p->post_title,
				'slug'     => $p->post_name,
				'subtitle' => (string) get_post_meta( $p->ID, '_ssb_subtitle', true ),
				'tag'      => (string) get_post_meta( $p->ID, '_ssb_tag', true ),
				'duration' => max( 5, (int) get_post_meta( $p->ID, '_ssb_duration', true ) ?: 60 ),
				'prereq'   => self::lines( get_post_meta( $p->ID, '_ssb_prereq', true ) ),
				'summary'  => wpautop( wp_kses_post( $p->post_content ) ),
				'points'   => self::lines( get_post_meta( $p->ID, '_ssb_points', true ) ),
				'enabled'  => 'publish' === $p->post_status,
			];
		}
		return $out;
	}

	/** The page that holds the booking form: the one chosen in Settings, else the first page using the shortcode, else the home page. */
	public static function booking_page_url() {
		static $url = null;
		if ( null !== $url ) {
			return $url;
		}
		$pid = (int) self::settings()['page_id'];
		if ( $pid && 'publish' === get_post_status( $pid ) ) {
			return $url = get_permalink( $pid );
		}
		global $wpdb;
		$found = (int) $wpdb->get_var( "SELECT ID FROM {$wpdb->posts} WHERE post_status = 'publish' AND post_type IN ('page','post') AND post_content LIKE '%[session_booking%' ORDER BY post_type = 'page' DESC, ID ASC LIMIT 1" );
		return $url = $found ? get_permalink( $found ) : home_url( '/' );
	}

	/** Link that opens the booking page with this session already chosen. */
	public static function booking_link( $post_id ) {
		$id = get_post_meta( $post_id, '_ssb_slug', true ) ?: 'p' . $post_id;
		return add_query_arg( 'service', $id, self::booking_page_url() );
	}

	private static function link_field( $post_id ) {
		return '<input type="text" readonly class="large-text" style="max-width:420px" value="' . esc_attr( self::booking_link( $post_id ) ) . '" onfocus="this.select()"> '
			. '<button type="button" class="button" onclick="var i=this.previousElementSibling;i.select();if(navigator.clipboard){navigator.clipboard.writeText(i.value);}this.textContent=\'Copied\';">Copy</button>';
	}

	public static function add_meta_box() {
		add_meta_box( 'ssb_details', 'Session details', [ __CLASS__, 'meta_box' ], 'ssb_session', 'normal', 'high' );
	}

	public static function meta_box( $post ) {
		wp_nonce_field( 'ssb_save_session', 'ssb_session_nonce' );
		$g = function ( $k ) use ( $post ) {
			return get_post_meta( $post->ID, $k, true );
		};
		$dur = (int) $g( '_ssb_duration' ) ?: 60;
		?>
		<p class="description">Use the title above as the session name and the big box above as its description. <strong>Publish</strong> shows it on the booking form; <strong>Draft</strong> hides it. Drag order = "Order" field (right side).</p>
		<table class="form-table" role="presentation">
			<tr><th>Booking link</th><td><?php echo self::link_field( $post->ID ); // phpcs:ignore WordPress.Security.EscapeOutput ?><p class="description">Use this as the "Book now" button link on this session's page. It opens your booking page with this session already selected.</p></td></tr>
			<tr><th><label for="ssb_duration">Duration (minutes)</label></th><td><input type="number" min="5" step="5" id="ssb_duration" name="ssb_duration" value="<?php echo (int) $dur; ?>"></td></tr>
			<tr><th><label for="ssb_subtitle">Subtitle</label></th><td><input type="text" class="regular-text" id="ssb_subtitle" name="ssb_subtitle" value="<?php echo esc_attr( $g( '_ssb_subtitle' ) ); ?>"><p class="description">Optional, shown under the title.</p></td></tr>
			<tr><th><label for="ssb_tag">Label</label></th><td><input type="text" class="regular-text" id="ssb_tag" name="ssb_tag" value="<?php echo esc_attr( $g( '_ssb_tag' ) ); ?>" placeholder="Complimentary"><p class="description">Optional, shown next to the duration (e.g. price or "Complimentary").</p></td></tr>
			<tr><th><label for="ssb_points">Bullet points</label></th><td><textarea id="ssb_points" name="ssb_points" rows="4" class="large-text"><?php echo esc_textarea( $g( '_ssb_points' ) ); ?></textarea><p class="description">Optional. One per line.</p></td></tr>
			<tr><th><label for="ssb_prereq">Prerequisites</label></th><td><textarea id="ssb_prereq" name="ssb_prereq" rows="3" class="large-text"><?php echo esc_textarea( $g( '_ssb_prereq' ) ); ?></textarea><p class="description">Optional. One per line, written as a statement the client agrees to (e.g. "I have completed Matters of the Heart"). Each line becomes a required checkbox. Leave empty for none.</p></td></tr>
		</table>
		<?php
	}

	public static function save_meta( $post_id ) {
		if ( defined( 'DOING_AUTOSAVE' ) && DOING_AUTOSAVE ) {
			return;
		}
		$nonce = isset( $_POST['ssb_session_nonce'] ) && is_scalar( $_POST['ssb_session_nonce'] ) ? sanitize_text_field( wp_unslash( (string) $_POST['ssb_session_nonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'ssb_save_session' ) ) {
			return;
		}
		if ( ! current_user_can( 'edit_post', $post_id ) ) {
			return;
		}
		$posted = static function ( $key, $multiline = false ) {
			if ( ! isset( $_POST[ $key ] ) || ! is_scalar( $_POST[ $key ] ) ) {
				return '';
			}
			$value = wp_unslash( (string) $_POST[ $key ] );
			return $multiline ? sanitize_textarea_field( $value ) : sanitize_text_field( $value );
		};
		$duration = isset( $_POST['ssb_duration'] ) && is_scalar( $_POST['ssb_duration'] ) ? (int) wp_unslash( (string) $_POST['ssb_duration'] ) : 60;
		update_post_meta( $post_id, '_ssb_duration', max( 5, min( 1440, $duration ) ) );
		update_post_meta( $post_id, '_ssb_subtitle', $posted( 'ssb_subtitle' ) );
		update_post_meta( $post_id, '_ssb_tag', $posted( 'ssb_tag' ) );
		update_post_meta( $post_id, '_ssb_points', $posted( 'ssb_points', true ) );
		update_post_meta( $post_id, '_ssb_prereq', $posted( 'ssb_prereq', true ) );
	}

	public static function cols( $cols ) {
		return [ 'cb' => $cols['cb'], 'title' => 'Session', 'ssb_dur' => 'Duration', 'ssb_link' => 'Booking link', 'ssb_id' => 'Session ID', 'date' => 'Date' ];
	}

	public static function col_val( $col, $post_id ) {
		if ( 'ssb_dur' === $col ) {
			echo (int) get_post_meta( $post_id, '_ssb_duration', true ) . ' min';
		} elseif ( 'ssb_link' === $col ) {
			echo self::link_field( $post_id ); // phpcs:ignore WordPress.Security.EscapeOutput
		} elseif ( 'ssb_id' === $col ) {
			echo '<code>' . esc_html( get_post_meta( $post_id, '_ssb_slug', true ) ?: 'p' . $post_id ) . '</code>';
		}
	}

	public static function blocked_dates() {
		$lines = preg_split( '/[\s,]+/', (string) self::settings()['blocked'], -1, PREG_SPLIT_NO_EMPTY );
		return array_values( array_filter( $lines, function ( $d ) {
			return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $d );
		} ) );
	}

	public static function register_settings() {
		register_setting( 'ssb', 'ssb_settings', [ 'sanitize_callback' => [ __CLASS__, 'sanitize' ] ] );
	}

	public static function sanitize( $in ) {
		$d   = self::default_settings();
		$in  = is_array( $in ) ? $in : [];
		$out = [];
		$text_value = static function ( $key, $default = '' ) use ( $in ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? wp_unslash( (string) $in[ $key ] ) : $default;
		};
		$number_value = static function ( $key, $default ) use ( $in ) {
			return isset( $in[ $key ] ) && is_scalar( $in[ $key ] ) ? (int) wp_unslash( (string) $in[ $key ] ) : $default;
		};

		$days = isset( $in['days'] ) && is_array( $in['days'] ) ? array_filter( $in['days'], 'is_scalar' ) : [];
		// LakeCare appointments are weekdays only; ignore legacy or crafted weekend settings.
		$out['days'] = array_values( array_unique( array_intersect( [ 1, 2, 3, 4, 5 ], array_map( 'intval', $days ) ) ) );
		$valid_time = static function ( $value ) {
			return is_string( $value ) && preg_match( '/^(?:[01]\d|2[0-3]):[0-5]\d$/', $value );
		};
		$start = isset( $in['start'] ) && is_scalar( $in['start'] ) ? (string) $in['start'] : null;
		$end   = isset( $in['end'] ) && is_scalar( $in['end'] ) ? (string) $in['end'] : null;
		$out['start'] = $valid_time( $start ) ? $start : $d['start'];
		$out['end']   = $valid_time( $end ) ? $end : $d['end'];
		if ( $out['end'] <= $out['start'] ) {
			$out['start'] = $d['start'];
			$out['end']   = $d['end'];
		}
		$out['interval']     = max( 5, min( 240, $number_value( 'interval', 30 ) ) );
		$out['buffer']       = max( 0, min( 120, $number_value( 'buffer', 0 ) ) );
		$out['min_notice']   = max( 0, min( 720, $number_value( 'min_notice', 0 ) ) );
		$out['max_days']     = max( 1, min( 365, $number_value( 'max_days', 60 ) ) );
		$out['blocked']      = sanitize_textarea_field( $text_value( 'blocked' ) );
		$out['auto_confirm'] = ! empty( $in['auto_confirm'] ) ? 1 : 0;
		$out['admin_email']  = sanitize_email( $text_value( 'admin_email' ) ) ?: $d['admin_email'];
		$out['notify_emails'] = self::sanitize_notify_emails( $text_value( 'notify_emails' ) );
		$out['meeting_info'] = sanitize_textarea_field( $text_value( 'meeting_info' ) );
		$out['page_id']      = absint( $number_value( 'page_id', 0 ) );

		return $out;
	}

	/** Cleans the "extra notification emails" box: one valid, unique address per line. Warns about anything rejected. */
	private static function sanitize_notify_emails( $raw ) {
		$parts   = preg_split( '/[\s,;]+/', (string) $raw, -1, PREG_SPLIT_NO_EMPTY );
		$valid   = [];
		$invalid = [];
		foreach ( $parts as $p ) {
			$e = sanitize_email( $p );
			if ( $e && is_email( $e ) ) {
				$valid[ strtolower( $e ) ] = $e;
			} else {
				$invalid[] = $p;
			}
		}
		if ( $invalid ) {
			add_settings_error( 'ssb_settings', 'ssb_bad_notify', 'These notification emails were not saved because they are not valid: ' . implode( ', ', array_map( 'sanitize_text_field', $invalid ) ), 'warning' );
		}
		return implode( "\n", array_values( $valid ) );
	}

	/** Everyone who receives the owner alerts: the admin email plus any extra notification emails. */
	public static function notification_recipients() {
		$s   = self::settings();
		$all = array_merge( [ (string) $s['admin_email'] ], preg_split( '/[\s,;]+/', (string) $s['notify_emails'], -1, PREG_SPLIT_NO_EMPTY ) );
		$out = [];
		foreach ( $all as $e ) {
			if ( is_email( $e ) ) {
				$out[ strtolower( $e ) ] = $e;
			}
		}
		return array_values( $out );
	}

	/* ------------------------------------------------------------------ *
	 * Availability
	 * ------------------------------------------------------------------ */

	/** Returns [ ['value' => 'HH:MM', 'label' => '9:00 am'], ... ] */
	public static function get_slots( $service_id, $date ) {
		global $wpdb;
		$s   = self::settings();
		$svc = self::services()[ $service_id ] ?? null;
		if ( ! $svc || ! $svc['enabled'] ) {
			return [];
		}

		$tz = wp_timezone();
		$d  = DateTimeImmutable::createFromFormat( '!Y-m-d', $date, $tz );
		if ( ! $d || $d->format( 'Y-m-d' ) !== $date ) {
			return [];
		}

		$now = new DateTimeImmutable( 'now', $tz );
		$weekday = (int) $d->format( 'w' );
		if ( $weekday < 1 || $weekday > 5 || ! in_array( $weekday, array_map( 'intval', $s['days'] ), true ) ) {
			return [];
		}
		if ( in_array( $date, self::blocked_dates(), true ) ) {
			return [];
		}
		if ( $d > $now->modify( '+' . (int) $s['max_days'] . ' days' ) ) {
			return [];
		}

		list( $sh, $sm ) = array_map( 'intval', explode( ':', $s['start'] ) );
		list( $eh, $em ) = array_map( 'intval', explode( ':', $s['end'] ) );
		$open     = $d->setTime( $sh, $sm );
		$close    = $d->setTime( $eh, $em );
		$earliest = $now->modify( '+' . (int) $s['min_notice'] . ' hours' );
		$dur      = (int) $svc['duration'];
		$buf      = (int) $s['buffer'];
		$step     = max( 5, (int) $s['interval'] );

		$booked = $wpdb->get_results( $wpdb->prepare(
			'SELECT start_dt, end_dt FROM ' . self::table() . " WHERE status <> 'cancelled' AND start_dt < %s AND end_dt > %s",
			$d->setTime( 23, 59, 59 )->format( 'Y-m-d H:i:s' ),
			$d->setTime( 0, 0, 0 )->format( 'Y-m-d H:i:s' )
		) );

		$slots = [];
		for ( $t = $open; $t->modify( "+$dur minutes" ) <= $close; $t = $t->modify( "+$step minutes" ) ) {
			if ( $t < $earliest ) {
				continue;
			}
			$end      = $t->modify( "+$dur minutes" );
			$conflict = false;
			foreach ( $booked as $b ) {
				$bs = new DateTimeImmutable( $b->start_dt, $tz );
				$be = new DateTimeImmutable( $b->end_dt, $tz );
				if ( $t < $be->modify( "+$buf minutes" ) && $end->modify( "+$buf minutes" ) > $bs ) {
					$conflict = true;
					break;
				}
			}
			if ( ! $conflict ) {
				$slots[] = [ 'value' => $t->format( 'H:i' ), 'label' => wp_date( get_option( 'time_format' ), $t->getTimestamp() ) ];
			}
		}
		return $slots;
	}

	/* ------------------------------------------------------------------ *
	 * Front end
	 * ------------------------------------------------------------------ */

	/** Enqueue the widget before wp_head on normal shortcode pages and the dedicated booking page. */
	public static function enqueue_frontend_assets() {
		if ( is_admin() || ! is_singular() ) {
			return;
		}
		global $post;
		$has_shortcode = $post instanceof WP_Post && has_shortcode( $post->post_content, 'session_booking' );
		if ( ! is_page( 'booking-now' ) && ! $has_shortcode ) {
			return;
		}
		self::enqueue_assets();
	}

	private static function enqueue_assets() {
		if ( apply_filters( 'ssb_load_google_fonts', true ) ) {
			wp_enqueue_style( 'ssb-fonts', 'https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Judson:wght@400;700&display=swap', [], null ); // phpcs:ignore WordPress.WP.EnqueuedResourceParameters
		}
		wp_enqueue_style( 'ssb', SSB_URL . 'assets/booking.css', [], SSB_VERSION );
		wp_enqueue_script( 'ssb', SSB_URL . 'assets/booking.js', [], SSB_VERSION, true );

		if ( self::$assets_localized ) {
			return;
		}
		self::$assets_localized = true;
		$s         = self::settings();
		$tz        = wp_timezone();
		$now       = new DateTimeImmutable( 'now', $tz );
		$services  = [];
		foreach ( self::services() as $id => $svc ) {
			if ( $svc['enabled'] ) {
				$services[] = [
					'id'       => $id,
					'slug'     => $svc['slug'],
					'name'     => $svc['name'],
					'subtitle' => $svc['subtitle'],
					'tag'      => $svc['tag'],
					'duration' => $svc['duration'],
					'prereq'   => $svc['prereq'],
					'summary'  => $svc['summary'],
					'points'   => $svc['points'],
				];
			}
		}
		wp_localize_script( 'ssb', 'SSBData', [
			'ajaxUrl'   => admin_url( 'admin-ajax.php' ),
			'privacyUrl' => home_url( '/privacy-policy/' ),
			'contactUrl' => home_url( '/contact-us/' ),
			'nonce'    => wp_create_nonce( 'ssb_nonce' ),
			'services'  => $services,
			'days'      => array_values( array_intersect( [ 1, 2, 3, 4, 5 ], array_map( 'intval', $s['days'] ) ) ),
			'blocked'   => self::blocked_dates(),
			'today'     => $now->format( 'Y-m-d' ),
			'maxDate'   => $now->modify( '+' . (int) $s['max_days'] . ' days' )->format( 'Y-m-d' ),
			'tzLabel'   => $tz->getName(),
		] );
	}

	public static function shortcode( $atts ) {
		$a = shortcode_atts( [ 'service' => '' ], $atts );
		self::enqueue_assets();
		return '<div class="ssb-app" data-service="' . esc_attr( sanitize_key( $a['service'] ) ) . '"></div><noscript><p class="ssb-noscript">Online booking needs JavaScript. <a href="' . esc_url( home_url( '/contact-us/' ) ) . '">Contact LakeCare</a> to ask about scheduling.</p></noscript>';
	}

	private static function posted_text( $key ) {
		$value = $_POST[ $key ] ?? '';
		return is_string( $value ) ? wp_unslash( $value ) : '';
	}

	public static function ajax_slots() {
		check_ajax_referer( 'ssb_nonce', 'nonce' );
		$service = sanitize_key( self::posted_text( 'service' ) );
		$date    = sanitize_text_field( self::posted_text( 'date' ) );
		wp_send_json_success( [ 'slots' => self::get_slots( $service, $date ) ] );
	}

	public static function ajax_book() {
		global $wpdb;
		check_ajax_referer( 'ssb_nonce', 'nonce' );

		// Honeypot: bots fill this in, people never see it.
		if ( isset( $_POST['website'] ) && is_scalar( $_POST['website'] ) && '' !== (string) wp_unslash( (string) $_POST['website'] ) ) {
			wp_send_json_success( [ 'message' => 'Thank you.' ] );
		}

		$service = sanitize_key( self::posted_text( 'service' ) );
		$date    = sanitize_text_field( self::posted_text( 'date' ) );
		$time    = sanitize_text_field( self::posted_text( 'time' ) );
		$name    = sanitize_text_field( self::posted_text( 'name' ) );
		$email   = sanitize_email( self::posted_text( 'email' ) );
		$phone   = sanitize_text_field( self::posted_text( 'phone' ) );
		$notes   = sanitize_textarea_field( self::posted_text( 'notes' ) );

		$svc = self::services()[ $service ] ?? null;
		if ( ! $svc || ! $svc['enabled'] ) {
			wp_send_json_error( [ 'message' => 'Please choose a valid session.' ] );
		}
		$name_length = function_exists( 'mb_strlen' ) ? mb_strlen( $name, 'UTF-8' ) : strlen( $name );
		if ( $name_length < 2 || $name_length > 120 || strlen( $email ) > 190 || ! is_email( $email ) ) {
			wp_send_json_error( [ 'message' => 'Please enter a name (up to 120 characters) and a valid email address.' ] );
		}
		if ( strlen( $phone ) > 40 || ( function_exists( 'mb_strlen' ) ? mb_strlen( $notes, 'UTF-8' ) : strlen( $notes ) ) > 1000 ) {
			wp_send_json_error( [ 'message' => 'Please shorten your phone number or booking note and try again.' ] );
		}
		if ( $svc['prereq'] ) {
			$ticked = isset( $_POST['prereq'] ) && is_array( $_POST['prereq'] ) ? $_POST['prereq'] : []; // phpcs:ignore WordPress.Security
			foreach ( array_keys( $svc['prereq'] ) as $i ) {
				$accepted = isset( $ticked[ $i ] ) && is_scalar( $ticked[ $i ] ) && '1' === (string) wp_unslash( $ticked[ $i ] );
				if ( ! $accepted ) {
					wp_send_json_error( [ 'message' => 'Please confirm all prerequisites to book this session.' ] );
				}
			}
		}

		$rate_limit = max( 1, (int) apply_filters( 'ssb_booking_rate_limit', 5 ) );
		$remote_ip  = isset( $_SERVER['REMOTE_ADDR'] ) && is_scalar( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( (string) $_SERVER['REMOTE_ADDR'] ) ) : 'unknown';
		$remote_ip  = apply_filters( 'ssb_booking_client_ip', $remote_ip );
		$remote_ip  = is_scalar( $remote_ip ) ? sanitize_text_field( (string) $remote_ip ) : 'unknown';
		$remote_ip  = '' !== $remote_ip ? $remote_ip : 'unknown';
		$rate_key   = 'ssb_booking_rl_' . md5( $remote_ip );

		$lock_name = 'ssb_' . substr( md5( $wpdb->prefix . 'ssb_bookings' ), 0, 48 );
		$locked    = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT GET_LOCK(%s, 5)', $lock_name ) );
		if ( 1 !== $locked ) {
			wp_send_json_error( [ 'message' => 'Booking is temporarily busy. Please try again.' ] );
		}

		$error        = '';
		$rate_limited = false;
		$booking_id   = 0;
		$auto         = ! empty( self::settings()['auto_confirm'] );
		try {
			// Count valid booking attempts while holding the same lock used for slot creation.
			$attempts = (int) get_transient( $rate_key );
			if ( $attempts >= $rate_limit ) {
				$error        = 'You have made several booking requests. Please try again later.';
				$rate_limited = true;
			} else {
				set_transient( $rate_key, $attempts + 1, HOUR_IN_SECONDS );
			}

			$valid = $error ? [] : wp_list_pluck( self::get_slots( $service, $date ), 'value' );
			if ( ! $error && ( ! preg_match( '/^\d{2}:\d{2}$/', $time ) || ! in_array( $time, $valid, true ) ) ) {
				$error = 'Sorry, that time is no longer available. Please pick another.';
			} elseif ( ! $error ) {
				$tz    = wp_timezone();
				$start = new DateTimeImmutable( "$date $time:00", $tz );
				$end   = $start->modify( '+' . (int) $svc['duration'] . ' minutes' );
				$ok    = $wpdb->insert( self::table(), [
					'service'  => $service,
					'name'     => $name,
					'email'    => $email,
					'phone'    => $phone,
					'notes'    => $notes,
					'start_dt' => $start->format( 'Y-m-d H:i:s' ),
					'end_dt'   => $end->format( 'Y-m-d H:i:s' ),
					'status'   => $auto ? 'confirmed' : 'pending',
					'prereq'   => $svc['prereq'] ? 1 : 0,
					'created'  => current_time( 'mysql' ),
				] );
				if ( $ok ) {
					$booking_id = (int) $wpdb->insert_id;
				} else {
					$error = 'Something went wrong. Please try again.';
				}
			}
		} finally {
			$wpdb->get_var( $wpdb->prepare( 'SELECT RELEASE_LOCK(%s)', $lock_name ) );
		}

		if ( $error || ! $booking_id ) {
			wp_send_json_error( [ 'message' => $error ?: 'Something went wrong. Please try again.' ], $rate_limited ? 429 : 400 );
		}

		$booking     = self::get( $booking_id );
		$emails_sent = SSB_Emails::on_new_booking( $booking );
		if ( ! $emails_sent ) {
			$message = $auto
				? 'Your session is confirmed, but we could not confirm email delivery. Please contact LakeCare if you do not receive a confirmation.'
				: 'Your request was recorded, but we could not confirm email delivery. Please contact LakeCare if you do not receive an update.';
		} else {
			$message = $auto
				? 'Your session is confirmed. A confirmation email is on its way.'
				: 'Your request has been received. You will get an email once it is confirmed.';
		}
		wp_send_json_success( [ 'message' => $message ] );
	}

	/* ------------------------------------------------------------------ *
	 * Email
	 * ------------------------------------------------------------------ */

	public static function get( $id ) {
		global $wpdb;
		return $wpdb->get_row( $wpdb->prepare( 'SELECT * FROM ' . self::table() . ' WHERE id = %d', $id ) );
	}

	/* ------------------------------------------------------------------ *
	 * Admin
	 * ------------------------------------------------------------------ */

	public static function admin_menu() {
		add_menu_page( 'Bookings', 'Bookings', 'manage_options', 'ssb-bookings', [ __CLASS__, 'page_bookings' ], 'dashicons-calendar-alt', 26 );
		add_submenu_page( 'ssb-bookings', 'Bookings', 'All Bookings', 'manage_options', 'ssb-bookings', [ __CLASS__, 'page_bookings' ] );
	}

	public static function action_links( $links ) {
		array_unshift( $links, '<a href="' . esc_url( admin_url( 'edit.php?post_type=ssb_session' ) ) . '">Sessions</a>' );
		return $links;
	}

	public static function admin_menu_settings() {
		add_submenu_page( 'ssb-bookings', 'Booking Settings', 'Settings', 'manage_options', 'ssb-settings', [ __CLASS__, 'page_settings' ] );
	}

	public static function admin_status() {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		global $wpdb;
		$id = isset( $_POST['id'] ) && is_scalar( $_POST['id'] ) ? absint( wp_unslash( (string) $_POST['id'] ) ) : 0;
		check_admin_referer( 'ssb_status_' . $id );
		$to_value = $_POST['to'] ?? '';
		$to       = is_string( $to_value ) ? sanitize_key( wp_unslash( $to_value ) ) : '';

		if ( 'delete' === $to ) {
			$wpdb->delete( self::table(), [ 'id' => $id ] );
		} elseif ( in_array( $to, [ 'pending', 'confirmed', 'cancelled' ], true ) ) {
			$wpdb->update( self::table(), [ 'status' => $to ], [ 'id' => $id ] );
			if ( 'pending' !== $to ) {
				SSB_Emails::on_status_change( self::get( $id ) );
			}
		}
		wp_safe_redirect( admin_url( 'admin.php?page=ssb-bookings' ) );
		exit;
	}

	public static function page_bookings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		global $wpdb;
		$status_value = isset( $_GET['status'] ) && is_scalar( $_GET['status'] ) ? wp_unslash( (string) $_GET['status'] ) : '';
		$filter = sanitize_key( $status_value );
		$where  = in_array( $filter, [ 'pending', 'confirmed', 'cancelled' ], true ) ? $wpdb->prepare( 'WHERE status = %s', $filter ) : '';
		$rows   = $wpdb->get_results( 'SELECT * FROM ' . self::table() . " $where ORDER BY start_dt DESC LIMIT 500" );
		$svcs   = self::services();
		$base   = admin_url( 'admin.php?page=ssb-bookings' );
		?>
		<div class="wrap">
			<h1>Bookings <a href="<?php echo esc_url( admin_url( 'post-new.php?post_type=ssb_session' ) ); ?>" class="page-title-action">Add New Session</a> <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ssb_session' ) ); ?>" class="page-title-action">Manage Sessions</a></h1>
			<p>
				<a href="<?php echo esc_url( $base ); ?>">All</a> |
				<a href="<?php echo esc_url( add_query_arg( 'status', 'pending', $base ) ); ?>">Pending</a> |
				<a href="<?php echo esc_url( add_query_arg( 'status', 'confirmed', $base ) ); ?>">Confirmed</a> |
				<a href="<?php echo esc_url( add_query_arg( 'status', 'cancelled', $base ) ); ?>">Cancelled</a>
			</p>
			<table class="widefat striped">
				<thead><tr><th>When</th><th>Session</th><th>Client</th><th>Notes</th><th>Status</th><th>Actions</th></tr></thead>
				<tbody>
				<?php if ( ! $rows ) : ?>
					<tr><td colspan="6">No bookings yet.</td></tr>
				<?php endif; ?>
				<?php foreach ( $rows as $r ) :
					$ts = ( new DateTimeImmutable( $r->start_dt, wp_timezone() ) )->getTimestamp();
					$act = function ( $to, $label ) use ( $r ) {
						$action  = admin_url( 'admin-post.php' );
						$nonce   = wp_nonce_field( 'ssb_status_' . $r->id, '_wpnonce', true, false );
						$confirm = 'delete' === $to ? ' onsubmit="return confirm(&quot;Delete this booking?&quot;)"' : '';
						return '<form method="post" action="' . esc_url( $action ) . '" style="display:inline"' . $confirm . '>'
							. '<input type="hidden" name="action" value="ssb_status">'
							. '<input type="hidden" name="id" value="' . esc_attr( $r->id ) . '">'
							. '<input type="hidden" name="to" value="' . esc_attr( $to ) . '">' . $nonce
							. '<button type="submit" class="button-link">' . esc_html( $label ) . '</button></form>';
					};
					?>
					<tr>
						<td><?php echo esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $ts ) ); ?></td>
						<td><?php echo esc_html( $svcs[ $r->service ]['name'] ?? $r->service ); ?><?php echo $r->prereq ? '<br><small>Prerequisites confirmed</small>' : ''; ?></td>
						<td><?php echo esc_html( $r->name ); ?><br><a href="mailto:<?php echo esc_attr( $r->email ); ?>"><?php echo esc_html( $r->email ); ?></a><br><?php echo esc_html( $r->phone ); ?></td>
						<td><?php echo esc_html( $r->notes ); ?></td>
						<td><strong><?php echo esc_html( ucfirst( $r->status ) ); ?></strong></td>
						<td>
							<?php
							if ( 'confirmed' !== $r->status ) {
								echo $act( 'confirmed', 'Confirm' ) . ' | '; // phpcs:ignore WordPress.Security.EscapeOutput
							}
							if ( 'cancelled' !== $r->status ) {
								echo $act( 'cancelled', 'Cancel' ) . ' | '; // phpcs:ignore WordPress.Security.EscapeOutput
							}
							echo $act( 'delete', 'Delete' ); // phpcs:ignore WordPress.Security.EscapeOutput
							?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
		<?php
	}

	public static function page_settings() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s     = self::settings();
		$names = [ 1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday' ];
		?>
		<div class="wrap">
			<h1>Booking Settings</h1>
			<?php settings_errors(); ?>
			<div class="notice notice-warning inline"><p>Review legacy session entries against LakeCare’s approved names, descriptions, durations, and prerequisites. Publish only services that have been confirmed.</p></div>
			<p>Add the booking form to any page with <code>[session_booking]</code>. To open one session directly, use <code>[session_booking service="SESSION_ID"]</code> or link to your booking page with <code>?service=SESSION_ID</code>. Every session has a ready-made <strong>Booking link</strong> in the Sessions list. Manage your sessions (titles, descriptions, durations) under <a href="<?php echo esc_url( admin_url( 'edit.php?post_type=ssb_session' ) ); ?>">Bookings &rarr; Sessions</a> in the left menu, where each session's ID is listed.</p>
			<form method="post" action="options.php">
				<?php settings_fields( 'ssb' ); ?>
				<h2>Booking page</h2>
				<table class="form-table" role="presentation">
					<tr><th><label for="ssb_page_id">Page with the booking form</label></th><td>
						<?php wp_dropdown_pages( [ 'name' => 'ssb_settings[page_id]', 'id' => 'ssb_page_id', 'selected' => (int) $s['page_id'], 'show_option_none' => 'Detect automatically', 'option_none_value' => '0' ] ); ?>
						<p class="description">Used to build each session's "Booking link" under Bookings &rarr; Sessions. Choose it here if your form is built with a page builder and the link shows the wrong page.</p>
					</td></tr>
				</table>

				<h2>Availability</h2>
				<table class="form-table" role="presentation">
					<tr><th>Working days</th><td>
						<?php foreach ( $names as $i => $n ) : ?>
							<label style="margin-right:12px"><input type="checkbox" name="ssb_settings[days][]" value="<?php echo (int) $i; ?>" <?php checked( in_array( $i, array_map( 'intval', $s['days'] ), true ) ); ?>> <?php echo esc_html( $n ); ?></label>
						<?php endforeach; ?>
						<p class="description">Appointments are available Monday through Friday only.</p>
					</td></tr>
					<tr><th>Hours</th><td>
						<input type="time" name="ssb_settings[start]" value="<?php echo esc_attr( $s['start'] ); ?>"> to
						<input type="time" name="ssb_settings[end]" value="<?php echo esc_attr( $s['end'] ); ?>">
						<p class="description">Times are in your site timezone: <?php echo esc_html( wp_timezone_string() ); ?> (change under Settings, General).</p>
					</td></tr>
					<tr><th>Start-time interval (minutes)</th><td><input type="number" min="5" max="240" name="ssb_settings[interval]" value="<?php echo (int) $s['interval']; ?>"></td></tr>
					<tr><th>Buffer between sessions (minutes)</th><td><input type="number" min="0" max="120" name="ssb_settings[buffer]" value="<?php echo (int) $s['buffer']; ?>"></td></tr>
					<tr><th>Minimum notice (hours)</th><td><input type="number" min="0" max="720" name="ssb_settings[min_notice]" value="<?php echo (int) $s['min_notice']; ?>"></td></tr>
					<tr><th>Bookable up to (days ahead)</th><td><input type="number" min="1" max="365" name="ssb_settings[max_days]" value="<?php echo (int) $s['max_days']; ?>"></td></tr>
					<tr><th>Blocked dates</th><td>
						<textarea name="ssb_settings[blocked]" rows="3" cols="40" placeholder="2026-12-25"><?php echo esc_textarea( $s['blocked'] ); ?></textarea>
						<p class="description">One date per line, format YYYY-MM-DD (holidays, time off).</p>
					</td></tr>
				</table>

				<h2>Notifications</h2>
				<p class="description">Edit the wording, design and timing of every email under <a href="<?php echo esc_url( admin_url( 'admin.php?page=ssb-emails' ) ); ?>">Bookings &rarr; Emails</a>.</p>
				<table class="form-table" role="presentation">
					<tr><th>Auto-confirm bookings</th><td><label><input type="checkbox" name="ssb_settings[auto_confirm]" value="1" <?php checked( $s['auto_confirm'] ); ?>> Confirm instantly (otherwise bookings wait for your approval)</label></td></tr>
					<tr><th>Admin email</th><td><input type="email" class="regular-text" name="ssb_settings[admin_email]" value="<?php echo esc_attr( $s['admin_email'] ); ?>"></td></tr>
					<tr><th><label for="ssb_notify_emails">Extra notification emails</label></th><td>
						<textarea id="ssb_notify_emails" name="ssb_settings[notify_emails]" rows="3" cols="50" placeholder="assistant@yourdomain.com"><?php echo esc_textarea( $s['notify_emails'] ); ?></textarea>
						<p class="description">One email per line. Everyone listed here gets the same "New booking alert" as the admin email, as a site owner would. Each person receives their own copy.</p>
					</td></tr>
					<tr><th>Meeting details</th><td>
						<textarea name="ssb_settings[meeting_info]" rows="4" cols="50" placeholder="Zoom link, phone number, or address"><?php echo esc_textarea( $s['meeting_info'] ); ?></textarea>
						<p class="description">Shown in confirmation and reminder emails as "How to join".</p>
					</td></tr>
				</table>
				<?php submit_button(); ?>
			</form>
		</div>
		<?php
	}
}

if ( defined( 'SSB_THEME_MODE' ) && SSB_THEME_MODE ) {
	if ( get_option( 'lakecare_theme_ssb_version' ) !== SSB_VERSION ) {
		SSB::activate();
		update_option( 'lakecare_theme_ssb_version', SSB_VERSION, false );
	}
	SSB::init();
} else {
	add_action( 'plugins_loaded', [ 'SSB', 'init' ] );
}
