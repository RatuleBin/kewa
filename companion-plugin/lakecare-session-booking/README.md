# Session Booking (LakeCare companion plugin)

This is a standalone WordPress plugin bundled alongside the LakeCare theme source. It powers the `[session_booking]` shortcode used by the theme's Booking Now page.

## Install

Upload `lakecare-session-booking.zip` from the parent `companion-plugin` directory in **Plugins → Add New Plugin → Upload Plugin**, then activate **Session Booking**. Theme activation alone does not activate this plugin.

After activation, open **Bookings → Settings** to set working hours, the WordPress site timezone, admin notification email, and meeting details. Availability is restricted to Monday through Friday. Public booking submissions are limited to five attempts per source IP per hour; adjust the limit with the `ssb_booking_rate_limit` filter. Sites behind a trusted proxy can provide the client IP with the `ssb_booking_client_ip` filter. Legacy sample sessions are preserved as drafts; verify their names, descriptions, durations, and prerequisites against LakeCare approval before publishing any session. Configure and test outgoing WordPress email before accepting live bookings. New sites have no bookable sessions until an administrator publishes an approved service.

The plugin stores booking personal information in the site's WordPress database and sends booking details through the configured email provider. Do not request sensitive medical, crisis, or payment details in booking notes. Deleting the plugin permanently removes its booking table, saved settings, and seeded session entries.

## Source

Based on the Session Booking 1.5.0 package supplied for LakeCare; updated to 1.5.7 for LakeCare styling, stricter field validation, weekday-only availability, review-pending legacy sessions, availability locking against simultaneous duplicate bookings, retryable reminder email delivery, early asset loading on booking pages, and public booking rate limiting. Licensed GPL-2.0-or-later.
