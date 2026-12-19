<?php
/**
 * Email notifications for Session Booking: editable templates, branded HTML layout,
 * placeholders, test/preview tools and automatic reminders.
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

final class SSB_Emails {

	const OPT = 'ssb_emails';

	public static function init() {
		add_action( 'admin_menu', [ __CLASS__, 'admin_menu' ], 12 );
		add_action( 'admin_init', [ __CLASS__, 'register' ] );
		add_action( 'admin_post_ssb_email_preview', [ __CLASS__, 'do_preview' ] );
		add_action( 'admin_post_ssb_email_test', [ __CLASS__, 'do_test' ] );
		add_action( 'admin_post_ssb_email_reset', [ __CLASS__, 'do_reset' ] );
		add_action( 'ssb_send_reminders', [ __CLASS__, 'send_reminders' ] );
		add_action( 'init', [ __CLASS__, 'schedule' ] );
	}

	public static function schedule() {
		if ( ! wp_next_scheduled( 'ssb_send_reminders' ) ) {
			wp_schedule_event( time() + 300, 'hourly', 'ssb_send_reminders' );
		}
	}

	/* ------------------------------------------------------------------ *
	 * Templates and settings
	 * ------------------------------------------------------------------ */

	public static function templates() {
		return [
			'client_pending'   => [ 'label' => 'Booking received', 'to' => 'Client', 'when' => 'Sent right after someone requests a session that still needs your approval.' ],
			'client_confirmed' => [ 'label' => 'Booking confirmed', 'to' => 'Client', 'when' => 'Sent when a booking is confirmed, either automatically or when you confirm it.' ],
			'client_cancelled' => [ 'label' => 'Booking cancelled', 'to' => 'Client', 'when' => 'Sent when you cancel a booking.' ],
			'client_reminder'  => [ 'label' => 'Reminder', 'to' => 'Client', 'when' => 'Sent automatically before a confirmed session starts.' ],
			'admin_new'        => [ 'label' => 'New booking alert', 'to' => 'You', 'when' => 'Sent to your admin email and any extra notification emails (Bookings > Settings) whenever someone books.' ],
		];
	}

	public static function defaults() {
		return [
			'from_name'      => '',
			'from_email'     => '',
			'reply_to'       => '',
			'color'          => '#206d77',
			'logo'           => '',
			'footer'         => "{site_name}\n{site_url}",
			'reminder_hours' => 24,
			'templates'      => [
				'client_pending'   => [
					'enabled' => 1,
					'subject' => 'We received your booking request: {session}',
					'heading' => 'Request received',
					'body'    => "Hi {client_name},\n\nThank you for requesting a session. We will review it and confirm by email shortly.\n\n{details}\n\nIf you need to change anything, just reply to this email.",
				],
				'client_confirmed' => [
					'enabled' => 1,
					'subject' => 'Your booking is confirmed: {session}',
					'heading' => 'Your session is confirmed',
					'body'    => "Hi {client_name},\n\nYour session is confirmed. We look forward to meeting with you.\n\n{details}\n\n{meeting_section}\n\n{calendar_button}\n\nNeed to change your time? Reply to this email and we will help.",
				],
				'client_cancelled' => [
					'enabled' => 1,
					'subject' => 'Your booking was cancelled: {session}',
					'heading' => 'Your session was cancelled',
					'body'    => "Hi {client_name},\n\nYour session has been cancelled.\n\n{details}\n\nIf you would like to book a new time, you can do that here:\n\n{booking_button}",
				],
				'client_reminder'  => [
					'enabled' => 1,
					'subject' => 'Reminder: {session} on {date} at {time}',
					'heading' => 'See you soon',
					'body'    => "Hi {client_name},\n\nThis is a friendly reminder about your upcoming session.\n\n{details}\n\n{meeting_section}\n\n{calendar_button}",
				],
				'admin_new'        => [
					'enabled' => 1,
					'subject' => 'New booking: {client_name}, {session}',
					'heading' => 'New booking ({status})',
					'body'    => "{client_name} booked a session.\n\n{details}\n\n{client_details}\n\n{manage_button}",
				],
			],
		];
	}

	/** Saved settings merged over defaults. */
	public static function get() {
		$d   = self::defaults();
		$s   = get_option( self::OPT, [] );
		$s   = is_array( $s ) ? $s : [];
		$out = array_merge( $d, array_diff_key( $s, [ 'templates' => 1 ] ) );
		foreach ( $d['templates'] as $k => $t ) {
			$saved                  = isset( $s['templates'][ $k ] ) && is_array( $s['templates'][ $k ] ) ? $s['templates'][ $k ] : [];
			$out['templates'][ $k ] = array_merge( $t, $saved );
		}
		return $out;
	}

	public static function register() {
		register_setting( 'ssb_emails_group', self::OPT, [ 'sanitize_callback' => [ __CLASS__, 'sanitize' ] ] );
	}

	/** Each tab saves only its own fields, so the other tabs keep what they had. */
	public static function sanitize( $in ) {
		$cur = get_option( self::OPT, [] );
		$cur = is_array( $cur ) ? $cur : [];
		$in  = is_array( $in ) ? $in : [];
		$tab = sanitize_key( $in['_tab'] ?? '' );
		$tpl = self::templates();

		if ( 'general' === $tab ) {
			$cur['from_name']  = sanitize_text_field( $in['from_name'] ?? '' );
			$cur['from_email'] = sanitize_email( $in['from_email'] ?? '' );
			$cur['reply_to']   = sanitize_email( $in['reply_to'] ?? '' );
			$cur['color']      = sanitize_hex_color( $in['color'] ?? '' ) ?: '#206d77';
			$cur['logo']       = esc_url_raw( $in['logo'] ?? '' );
			$cur['footer']     = sanitize_textarea_field( $in['footer'] ?? '' );
		} elseif ( isset( $tpl[ $tab ] ) ) {
			$t                           = isset( $in['t'] ) && is_array( $in['t'] ) ? $in['t'] : [];
			$cur['templates'][ $tab ]    = [
				'enabled' => ! empty( $t['enabled'] ) ? 1 : 0,
				'subject' => sanitize_text_field( $t['subject'] ?? '' ),
				'heading' => sanitize_text_field( $t['heading'] ?? '' ),
				'body'    => wp_kses_post( $t['body'] ?? '' ),
			];
			if ( 'client_reminder' === $tab ) {
				$cur['reminder_hours'] = max( 1, min( 336, (int) ( $in['reminder_hours'] ?? 24 ) ) );
			}
		}
		return $cur;
	}

	/* ------------------------------------------------------------------ *
	 * Triggers
	 * ------------------------------------------------------------------ */

	public static function on_new_booking( $b ) {
		if ( ! $b ) {
			return;
		}
		self::send( 'confirmed' === $b->status ? 'client_confirmed' : 'client_pending', $b );
		self::send( 'admin_new', $b );
	}

	public static function on_status_change( $b ) {
		if ( ! $b ) {
			return;
		}
		if ( 'confirmed' === $b->status ) {
			self::send( 'client_confirmed', $b );
		} elseif ( 'cancelled' === $b->status ) {
			self::send( 'client_cancelled', $b );
		}
	}

	/** Hourly: remind clients of confirmed sessions starting within the reminder window. */
	public static function send_reminders() {
		$s = self::get();
		if ( empty( $s['templates']['client_reminder']['enabled'] ) ) {
			return;
		}
		global $wpdb;
		$hours = max( 1, (int) $s['reminder_hours'] );
		$now   = time();
		$from  = wp_date( 'Y-m-d H:i:s', $now, $tz );
		$to    = wp_date( 'Y-m-d H:i:s', $now + $hours * HOUR_IN_SECONDS, $tz );
		$rows  = $wpdb->get_results( $wpdb->prepare( 'SELECT * FROM ' . SSB::table() . " WHERE status = 'confirmed' AND start_dt > %s AND start_dt <= %s", $from, $to ) );
		$done  = get_option( 'ssb_reminded', [] );
		$done  = is_array( $done ) ? $done : [];
		$tz    = SSB::timezone();

		foreach ( (array) $rows as $r ) {
			if ( isset( $done[ $r->id ] ) ) {
				continue;
			}
			$start   = ( new DateTimeImmutable( $r->start_dt, $tz ) )->getTimestamp();
			$created = ( new DateTimeImmutable( $r->created, $tz ) )->getTimestamp();
			// Booked inside the reminder window: the confirmation already covers it.
			if ( $created <= $start - $hours * HOUR_IN_SECONDS ) {
				self::send( 'client_reminder', $r );
			}
			$done[ $r->id ] = $start;
		}
		foreach ( $done as $id => $start ) {
			if ( (int) $start < $now - DAY_IN_SECONDS ) {
				unset( $done[ $id ] );
			}
		}
		update_option( 'ssb_reminded', $done, false );
	}

	/* ------------------------------------------------------------------ *
	 * Building and sending
	 * ------------------------------------------------------------------ */

	private static function clean_header( $v ) {
		return trim( preg_replace( '/[\r\n"<>]/', '', (string) $v ) );
	}

	/** Sends one template. $to = null means the normal recipient and respects the on/off switch. */
	public static function send( $key, $b, $to = null ) {
		$s = self::get();
		$t = $s['templates'][ $key ] ?? null;
		if ( ! $t || ! $b || ( null === $to && empty( $t['enabled'] ) ) ) {
			return false;
		}
		$is_admin = 0 === strpos( $key, 'admin_' );
		if ( null === $to && $is_admin ) {
			// Owner alerts go to the admin email and every extra notification email, one message each.
			$sent = false;
			foreach ( SSB::notification_recipients() as $addr ) {
				$sent = self::send( $key, $b, $addr ) || $sent;
			}
			return $sent;
		}
		if ( null === $to ) {
			$to = $b->email;
		}
		if ( ! is_email( $to ) ) {
			return false;
		}
		$m = self::render( $key, $b );

		$headers = [ 'Content-Type: text/html; charset=UTF-8' ];
		if ( is_email( $s['from_email'] ) ) {
			$name      = self::clean_header( $s['from_name'] ) ?: self::clean_header( wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
			$headers[] = 'From: ' . $name . ' <' . $s['from_email'] . '>';
		}
		$reply = $is_admin ? $b->email : ( $s['reply_to'] ?: SSB::settings()['admin_email'] );
		if ( is_email( $reply ) ) {
			$headers[] = 'Reply-To: ' . $reply;
		}

		$alt = $m['text'];
		$cb  = function ( $phpmailer ) use ( $alt ) {
			$phpmailer->AltBody = $alt;
		};
		add_action( 'phpmailer_init', $cb );
		$ok = wp_mail( $to, $m['subject'], $m['html'], $headers );
		remove_action( 'phpmailer_init', $cb );
		return (bool) $ok;
	}

	private static function tint( $hex, $amount ) {
		$hex = ltrim( $hex, '#' );
		if ( 3 === strlen( $hex ) ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}
		$out = '#';
		foreach ( [ 0, 2, 4 ] as $i ) {
			$c    = hexdec( substr( $hex, $i, 2 ) );
			$out .= str_pad( dechex( (int) round( $c + ( 255 - $c ) * $amount ) ), 2, '0', STR_PAD_LEFT );
		}
		return $out;
	}

	private static function values( $b ) {
		$svc  = SSB::services()[ $b->service ] ?? null;
		$tz   = SSB::timezone();
		$ts   = ( new DateTimeImmutable( $b->start_dt, $tz ) )->getTimestamp();
		$te   = ( new DateTimeImmutable( $b->end_dt, $tz ) )->getTimestamp();
		$mins = $svc ? (int) $svc['duration'] : max( 5, (int) round( ( $te - $ts ) / 60 ) );
		return [
			'ts'           => $ts,
			'te'           => $te,
			'client_name'  => (string) $b->name,
			'client_email' => (string) $b->email,
			'client_phone' => (string) $b->phone,
			'session'      => $svc ? $svc['name'] : (string) $b->service,
			'date'         => wp_date( 'l, F j, Y', $ts, $tz ),
			'time'         => wp_date( get_option( 'time_format' ), $ts, $tz ),
			'duration'     => $mins . ' minutes',
			'timezone'     => SSB::timezone_string(),
			'status'       => ucfirst( (string) $b->status ),
			'notes'        => (string) $b->notes,
			'booking_id'   => (string) $b->id,
			'site_name'    => wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ),
			'site_url'     => home_url( '/' ),
			'admin_url'    => admin_url( 'admin.php?page=ssb-bookings' ),
			'prereq'       => ! empty( $b->prereq ),
		];
	}

	private static function rows_block( $rows, $color ) {
		$h = '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="margin:0 0 20px;background:' . esc_attr( self::tint( $color, 0.9 ) ) . ';border-radius:8px;"><tr><td style="padding:16px 20px 6px;">';
		foreach ( $rows as $label => $value ) {
			$h .= '<div style="margin:0 0 12px;"><div style="font-size:13px;color:#526a6e;">' . esc_html( $label ) . '</div><div style="font-weight:600;">' . nl2br( esc_html( $value ) ) . '</div></div>';
		}
		return $h . '</td></tr></table>';
	}

	private static function button( $label, $url, $color ) {
		return '<table role="presentation" cellpadding="0" cellspacing="0" style="margin:0 0 20px;"><tr><td style="background:' . esc_attr( $color ) . ';border-radius:8px;"><a href="' . esc_url( $url ) . '" style="display:inline-block;padding:14px 24px;color:#ffffff;font-weight:600;text-decoration:none;">' . esc_html( $label ) . '</a></td></tr></table>';
	}

	/** Returns [ 'subject' => string, 'html' => string, 'text' => string ]. */
	public static function render( $key, $b, $sample_info = false ) {
		$s     = self::get();
		$t     = $s['templates'][ $key ];
		$v     = self::values( $b );
		$color = sanitize_hex_color( $s['color'] ) ?: '#206d77';
		$info  = trim( (string) SSB::settings()['meeting_info'] );
		if ( '' === $info && $sample_info ) {
			$info = 'Your meeting link, phone number or address appears here. Set it under Bookings > Settings > Meeting details.';
		}

		$text_tokens = [];
		foreach ( [ 'client_name', 'client_email', 'client_phone', 'session', 'date', 'time', 'duration', 'timezone', 'status', 'notes', 'booking_id', 'site_name', 'site_url', 'admin_url' ] as $k ) {
			$text_tokens[ $k ] = $v[ $k ];
		}

		// Subject: plain text.
		$subject = $t['subject'];
		foreach ( $text_tokens as $k => $val ) {
			$subject = str_replace( '{' . $k . '}', wp_strip_all_tags( $val ), $subject );
		}
		$subject = trim( preg_replace( '/\s+/', ' ', $subject ) );

		// Blocks: ready-made HTML pieces.
		$details = self::rows_block( [
			'Session'  => $v['session'],
			'Date'     => $v['date'],
			'Time'     => $v['time'] . ' (' . $v['timezone'] . ')',
			'Duration' => $v['duration'],
		], $color );

		$client_rows = [ 'Name' => $v['client_name'], 'Email' => $v['client_email'] ];
		if ( '' !== $v['client_phone'] ) {
			$client_rows['Phone'] = $v['client_phone'];
		}
		if ( $v['prereq'] ) {
			$client_rows['Prerequisites'] = 'Confirmed by the client';
		}
		if ( '' !== trim( $v['notes'] ) ) {
			$client_rows['Notes'] = $v['notes'];
		}

		$meeting = '';
		if ( '' !== $info ) {
			$meeting = '<h2 style="margin:0 0 8px;font-family:Judson,Georgia,serif;font-size:20px;line-height:1.3;color:#15292d;">How to join</h2><div style="margin:0 0 20px;">' . nl2br( esc_html( $info ) ) . '</div>';
		}

		$cal_url = add_query_arg( [
			'action'  => 'TEMPLATE',
			'text'    => $v['session'],
			'dates'   => gmdate( 'Ymd\THis\Z', $v['ts'] ) . '/' . gmdate( 'Ymd\THis\Z', $v['te'] ),
			'details' => $v['site_name'],
		], 'https://calendar.google.com/calendar/render' );

		$blocks = [
			'details'         => $details,
			'client_details'  => self::rows_block( $client_rows, $color ),
			'meeting_section' => $meeting,
			'calendar_button' => self::button( 'Add to Google Calendar', $cal_url, $color ),
			'booking_button'  => self::button( 'Book a new time', SSB::booking_page_url(), $color ),
			'manage_button'   => self::button( 'Manage this booking', $v['admin_url'], $color ),
		];

		// One pass, so values typed by clients are never re-read as placeholders.
		$map = [];
		foreach ( $blocks as $k => $html ) {
			$map[ '<p>{' . $k . '}</p>' ] = $html;
			$map[ '{' . $k . '}' ]        = $html;
		}
		foreach ( $text_tokens as $k => $val ) {
			$map[ '{' . $k . '}' ] = esc_html( $val );
		}
		$body = strtr( wpautop( $t['body'] ), $map );
		$body = str_replace( '<p>', '<p style="margin:0 0 16px;">', $body );

		$footer = strtr( nl2br( esc_html( $s['footer'] ) ), array_combine(
			array_map( function ( $k ) {
				return '{' . $k . '}';
			}, array_keys( $text_tokens ) ),
			array_map( 'esc_html', array_values( $text_tokens ) )
		) );

		$head = $s['logo']
			? '<img src="' . esc_url( $s['logo'] ) . '" alt="' . esc_attr( $v['site_name'] ) . '" height="40" style="display:block;height:40px;width:auto;border:0;">'
			: '<span style="font-family:Judson,Georgia,serif;font-size:24px;font-weight:bold;color:#ffffff;">' . esc_html( $v['site_name'] ) . '</span>';

		$heading = strtr( esc_html( $t['heading'] ), array_combine(
			array_map( function ( $k ) {
				return '{' . $k . '}';
			}, array_keys( $text_tokens ) ),
			array_map( 'esc_html', array_values( $text_tokens ) )
		) );

		$font = "Inter,Arial,Helvetica,sans-serif";
		$html = '<!DOCTYPE html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>' . esc_html( $subject ) . '</title></head>'
			. '<body style="margin:0;padding:0;background:' . esc_attr( self::tint( $color, 0.94 ) ) . ';">'
			. '<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:' . esc_attr( self::tint( $color, 0.94 ) ) . ';"><tr><td align="center" style="padding:28px 12px;">'
			. '<table role="presentation" width="600" cellpadding="0" cellspacing="0" style="width:100%;max-width:600px;background:#ffffff;border-radius:12px;overflow:hidden;">'
			. '<tr><td style="background:' . esc_attr( $color ) . ';padding:24px 32px;">' . $head . '</td></tr>'
			. '<tr><td style="padding:32px 32px 16px;font-family:' . $font . ';font-size:16px;line-height:1.6;color:#15292d;">'
			. '<h1 style="margin:0 0 20px;font-family:Judson,Georgia,serif;font-size:28px;line-height:1.25;color:#15292d;">' . $heading . '</h1>'
			. $body
			. '</td></tr>'
			. '<tr><td style="padding:20px 32px;background:' . esc_attr( self::tint( $color, 0.94 ) ) . ';font-family:' . $font . ';font-size:13px;line-height:1.5;color:#526a6e;">' . $footer . '</td></tr>'
			. '</table></td></tr></table></body></html>';

		// Plain-text version for mail apps that do not show HTML.
		$text = preg_replace( '/<a\s[^>]*href="([^"]+)"[^>]*>(.*?)<\/a>/is', '$2 ($1)', $html );
		$text = preg_replace( '/<(\/p|\/div|\/h1|\/h2|\/tr|br\s*\/?)>/i', "\n", $text );
		$text = preg_replace( '/<(title|style)[^>]*>.*?<\/\1>/is', '', $text );
		$text = html_entity_decode( wp_strip_all_tags( $text ), ENT_QUOTES, 'UTF-8' );
		$text = trim( preg_replace( "/\n{3,}/", "\n\n", preg_replace( '/[ \t]+/', ' ', $text ) ) );

		return [ 'subject' => $subject, 'html' => $html, 'text' => $text ];
	}

	private static function sample( $key, $email ) {
		$tz    = SSB::timezone();
		$start = ( new DateTimeImmutable( 'now', $tz ) )->modify( '+2 days' )->setTime( 10, 0 );
		$ids   = array_keys( SSB::services() );
		return (object) [
			'id'       => 0,
			'service'  => $ids ? $ids[0] : 'sample',
			'name'     => 'Alex Morgan',
			'email'    => $email,
			'phone'    => '+1 555 010 0199',
			'notes'    => 'Looking forward to it.',
			'start_dt' => $start->format( 'Y-m-d H:i:s' ),
			'end_dt'   => $start->modify( '+60 minutes' )->format( 'Y-m-d H:i:s' ),
			'status'   => 'client_pending' === $key ? 'pending' : ( 'client_cancelled' === $key ? 'cancelled' : 'confirmed' ),
			'prereq'   => 1,
			'created'  => current_time( 'mysql' ),
		];
	}

	/* ------------------------------------------------------------------ *
	 * Admin tools: preview, test, reset
	 * ------------------------------------------------------------------ */

	private static function guard( $key ) {
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_die( 'Not allowed.' );
		}
		check_admin_referer( 'ssb_email_' . $key );
	}

	public static function do_preview() {
		$key = sanitize_key( $_GET['tpl'] ?? '' );
		if ( ! isset( self::templates()[ $key ] ) ) {
			wp_die( 'Unknown template.' );
		}
		self::guard( $key );
		$m = self::render( $key, self::sample( $key, wp_get_current_user()->user_email ), true );
		nocache_headers();
		header( 'Content-Type: text/html; charset=UTF-8' );
		echo $m['html']; // phpcs:ignore WordPress.Security.EscapeOutput -- built and escaped in render().
		exit;
	}

	public static function do_test() {
		$key = sanitize_key( $_GET['tpl'] ?? '' );
		if ( ! isset( self::templates()[ $key ] ) ) {
			wp_die( 'Unknown template.' );
		}
		self::guard( $key );
		$to = wp_get_current_user()->user_email;
		$ok = self::send( $key, self::sample( $key, $to ), $to );
		wp_safe_redirect( add_query_arg( [ 'page' => 'ssb-emails', 'tab' => $key, 'ssb_notice' => $ok ? 'sent' : 'failed' ], admin_url( 'admin.php' ) ) );
		exit;
	}

	public static function do_reset() {
		$key = sanitize_key( $_GET['tpl'] ?? '' );
		if ( ! isset( self::templates()[ $key ] ) ) {
			wp_die( 'Unknown template.' );
		}
		self::guard( $key );
		$o = get_option( self::OPT, [] );
		if ( is_array( $o ) && isset( $o['templates'][ $key ] ) ) {
			unset( $o['templates'][ $key ] );
			update_option( self::OPT, $o );
		}
		wp_safe_redirect( add_query_arg( [ 'page' => 'ssb-emails', 'tab' => $key, 'ssb_notice' => 'reset' ], admin_url( 'admin.php' ) ) );
		exit;
	}

	/* ------------------------------------------------------------------ *
	 * Admin screen
	 * ------------------------------------------------------------------ */

	public static function admin_menu() {
		add_submenu_page( 'ssb-bookings', 'Email notifications', 'Emails', 'manage_options', 'ssb-emails', [ __CLASS__, 'page' ] );
	}

	private static function placeholders() {
		return [
			'{client_name}'     => 'Client name',
			'{client_email}'    => 'Client email',
			'{client_phone}'    => 'Client phone',
			'{session}'         => 'Session name',
			'{date}'            => 'Session date',
			'{time}'            => 'Start time',
			'{duration}'        => 'Length, e.g. 90 minutes',
			'{timezone}'        => 'Your site timezone',
			'{status}'          => 'Pending, Confirmed or Cancelled',
			'{notes}'           => 'Notes the client left',
			'{booking_id}'      => 'Booking number',
			'{site_name}'       => 'Your site name',
			'{site_url}'        => 'Your site address',
			'{details}'         => 'Box with session, date, time and length',
			'{client_details}'  => 'Box with the client\'s name, email, phone and notes',
			'{meeting_section}' => '"How to join" with your Meeting details (blank if empty)',
			'{calendar_button}' => 'Add to Google Calendar button',
			'{booking_button}'  => 'Button to your booking page',
			'{manage_button}'   => 'Button to the bookings list in WordPress',
		];
	}

	public static function page() {
		if ( ! current_user_can( 'manage_options' ) ) {
			return;
		}
		$s    = self::get();
		$tpls = self::templates();
		$tab  = sanitize_key( $_GET['tab'] ?? 'general' );
		if ( 'general' !== $tab && ! isset( $tpls[ $tab ] ) ) {
			$tab = 'general';
		}
		$base   = admin_url( 'admin.php?page=ssb-emails' );
		$notice = sanitize_key( $_GET['ssb_notice'] ?? '' );
		?>
		<div class="wrap">
			<h1>Email notifications</h1>
			<?php if ( 'sent' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p>Test email sent to <?php echo esc_html( wp_get_current_user()->user_email ); ?>. Check your inbox and spam folder.</p></div>
			<?php elseif ( 'failed' === $notice ) : ?>
				<div class="notice notice-error is-dismissible"><p>The test email could not be sent. Your site may need an SMTP plugin to send email reliably.</p></div>
			<?php elseif ( 'reset' === $notice ) : ?>
				<div class="notice notice-success is-dismissible"><p>Template reset to the default wording.</p></div>
			<?php endif; ?>
			<?php settings_errors(); ?>

			<h2 class="nav-tab-wrapper">
				<a class="nav-tab <?php echo 'general' === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( $base ); ?>">Sender and design</a>
				<?php foreach ( $tpls as $k => $info ) : ?>
					<a class="nav-tab <?php echo $k === $tab ? 'nav-tab-active' : ''; ?>" href="<?php echo esc_url( add_query_arg( 'tab', $k, $base ) ); ?>"><?php echo esc_html( $info['label'] ); ?><?php echo empty( $s['templates'][ $k ]['enabled'] ) ? ' (off)' : ''; ?></a>
				<?php endforeach; ?>
			</h2>

			<form method="post" action="options.php">
				<?php settings_fields( 'ssb_emails_group' ); ?>
				<input type="hidden" name="<?php echo esc_attr( self::OPT ); ?>[_tab]" value="<?php echo esc_attr( $tab ); ?>">

				<?php if ( 'general' === $tab ) : ?>
					<table class="form-table" role="presentation">
						<tr><th><label for="ssb_from_name">From name</label></th><td><input type="text" class="regular-text" id="ssb_from_name" name="<?php echo esc_attr( self::OPT ); ?>[from_name]" value="<?php echo esc_attr( $s['from_name'] ); ?>" placeholder="<?php echo esc_attr( get_bloginfo( 'name' ) ); ?>"></td></tr>
						<tr><th><label for="ssb_from_email">From email</label></th><td><input type="email" class="regular-text" id="ssb_from_email" name="<?php echo esc_attr( self::OPT ); ?>[from_email]" value="<?php echo esc_attr( $s['from_email'] ); ?>" placeholder="Leave empty to use your site default"><p class="description">Use an address on your own domain, such as hello@yourdomain.com, so messages are less likely to land in spam.</p></td></tr>
						<tr><th><label for="ssb_reply_to">Reply-to email</label></th><td><input type="email" class="regular-text" id="ssb_reply_to" name="<?php echo esc_attr( self::OPT ); ?>[reply_to]" value="<?php echo esc_attr( $s['reply_to'] ); ?>" placeholder="<?php echo esc_attr( SSB::settings()['admin_email'] ); ?>"><p class="description">Where client replies go. Defaults to your admin email under Bookings &rarr; Settings.</p></td></tr>
						<tr><th><label for="ssb_color">Brand color</label></th><td><input type="color" id="ssb_color" name="<?php echo esc_attr( self::OPT ); ?>[color]" value="<?php echo esc_attr( sanitize_hex_color( $s['color'] ) ?: '#206d77' ); ?>"></td></tr>
						<tr><th><label for="ssb_logo">Logo URL</label></th><td><input type="url" class="regular-text" id="ssb_logo" name="<?php echo esc_attr( self::OPT ); ?>[logo]" value="<?php echo esc_attr( $s['logo'] ); ?>" placeholder="https://"><p class="description">Optional. Shown in the colored header, about 40px tall. Without it, your site name is shown.</p></td></tr>
						<tr><th><label for="ssb_footer">Footer text</label></th><td><textarea id="ssb_footer" rows="3" class="large-text" name="<?php echo esc_attr( self::OPT ); ?>[footer]"><?php echo esc_textarea( $s['footer'] ); ?></textarea><p class="description">Shown at the bottom of every email. You can use {site_name} and {site_url}.</p></td></tr>
					</table>
					<p class="description">Meeting details (Zoom link, phone or address) and your admin email are set under <a href="<?php echo esc_url( admin_url( 'admin.php?page=ssb-settings' ) ); ?>">Bookings &rarr; Settings</a>.</p>
					<?php submit_button( 'Save changes' ); ?>
				<?php else : ?>
					<?php
					$t    = $s['templates'][ $tab ];
					$info = $tpls[ $tab ];
					$n    = esc_attr( self::OPT );
					$act  = function ( $action ) use ( $tab ) {
						return wp_nonce_url( admin_url( 'admin-post.php?action=' . $action . '&tpl=' . $tab ), 'ssb_email_' . $tab );
					};
					?>
					<p><strong>To:</strong> <?php echo esc_html( $info['to'] ); ?>. <?php echo esc_html( $info['when'] ); ?></p>
					<table class="form-table" role="presentation">
						<tr><th>Send this email</th><td>
							<input type="hidden" name="<?php echo $n; // phpcs:ignore WordPress.Security.EscapeOutput ?>[t][enabled]" value="0">
							<label><input type="checkbox" name="<?php echo $n; // phpcs:ignore WordPress.Security.EscapeOutput ?>[t][enabled]" value="1" <?php checked( ! empty( $t['enabled'] ) ); ?>> Turn this email on</label>
						</td></tr>
						<?php if ( 'client_reminder' === $tab ) : ?>
							<tr><th><label for="ssb_rh">Send reminder</label></th><td><input type="number" min="1" max="336" id="ssb_rh" name="<?php echo $n; // phpcs:ignore WordPress.Security.EscapeOutput ?>[reminder_hours]" value="<?php echo (int) $s['reminder_hours']; ?>"> hours before the session<p class="description">Checked every hour. Bookings made inside this window do not get a reminder, because the confirmation already covers it.</p></td></tr>
						<?php endif; ?>
						<tr><th><label for="ssb_subject">Subject</label></th><td><input type="text" class="large-text" id="ssb_subject" name="<?php echo $n; // phpcs:ignore WordPress.Security.EscapeOutput ?>[t][subject]" value="<?php echo esc_attr( $t['subject'] ); ?>"></td></tr>
						<tr><th><label for="ssb_heading">Heading</label></th><td><input type="text" class="large-text" id="ssb_heading" name="<?php echo $n; // phpcs:ignore WordPress.Security.EscapeOutput ?>[t][heading]" value="<?php echo esc_attr( $t['heading'] ); ?>"><p class="description">The large title at the top of the email.</p></td></tr>
						<tr><th><label for="ssb_body">Message</label></th><td><textarea id="ssb_body" rows="14" class="large-text code" name="<?php echo $n; // phpcs:ignore WordPress.Security.EscapeOutput ?>[t][body]"><?php echo esc_textarea( $t['body'] ); ?></textarea><p class="description">Blank lines start a new paragraph. Basic HTML such as &lt;strong&gt; and &lt;a href&gt; is allowed.</p></td></tr>
					</table>

					<details style="margin:0 0 16px;">
						<summary><strong>Placeholders you can use</strong></summary>
						<table class="widefat striped" style="max-width:640px;margin-top:8px;">
							<?php foreach ( self::placeholders() as $code => $desc ) : ?>
								<tr><td style="width:200px;"><code><?php echo esc_html( $code ); ?></code></td><td><?php echo esc_html( $desc ); ?></td></tr>
							<?php endforeach; ?>
						</table>
						<p class="description">The subject and heading can use the text placeholders (name, session, date, time and so on).</p>
					</details>

					<p class="submit">
						<?php submit_button( 'Save changes', 'primary', 'submit', false ); ?>
						<a class="button" href="<?php echo esc_url( $act( 'ssb_email_preview' ) ); ?>" target="_blank" rel="noopener">Preview</a>
						<a class="button" href="<?php echo esc_url( $act( 'ssb_email_test' ) ); ?>">Send test to me</a>
						<a class="button-link-delete" style="margin-left:12px;" href="<?php echo esc_url( $act( 'ssb_email_reset' ) ); ?>" onclick="return confirm('Reset this email to the default wording?');">Reset to default</a>
					</p>
					<p class="description">Preview and test emails use sample booking details and your last saved wording, so save first.</p>
				<?php endif; ?>
			</form>
		</div>
		<?php
	}
}
