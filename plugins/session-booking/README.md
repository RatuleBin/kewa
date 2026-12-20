# Session Booking 1.6.2

This is the Session Booking plugin shared for the LakeCare site, updated to provide a date-and-time selection workflow and the approved individual-service catalog.

## What the update does

- Creates or updates six published individual services, with the approved durations, descriptions, public price labels, and Sozo intake attestation.
- Moves retired legacy `Guidance` and `Next Step` sessions to Draft without deleting their records or booking history.
- Sets booking availability to Monday–Friday, 9:00 a.m.–5:00 p.m. US Eastern, 30 days ahead, with 24 hours’ notice and 30-minute start intervals.
- Enforces weekdays server-side, so weekends cannot be booked even if a client alters the calendar UI.
- Discards stale overlapping slot-load responses and locks each booking date during final availability checks to prevent duplicate/overlapping concurrent reservations.
- Adds a booking-specific timezone setting and keeps slot lookup, booking records, emails, and reminders in that timezone.
- Auto-confirms explicitly complimentary bookings only; unpriced sessions stay pending. Paid and unpriced services stay pending because this plugin contains no payment-gateway integration.
- Retains the plugin’s booking database, confirmation email templates, Google Calendar links, and reminder workflow.

The catalog and availability are migrated once when the updated plugin first runs. Back up the site database and current plugin directory before replacing the installed plugin, then confirm the six sessions under **Bookings → Sessions** and the schedule under **Bookings → Settings**.

## Payment limitation

This plugin source does not contain Stripe, PayPal, WooCommerce, or another payment integration. Paid sessions are therefore kept pending and are not auto-confirmed by this update. Connect and test the site’s actual payment provider before enabling instant confirmation for paid sessions. No payment credentials are included in this package.

## Package

Installable archive: `session-booking-1.6.2.zip`. The archive keeps the installed plugin folder name `session-booking-1-FJQCW9NF2vYM29c4` for a replacement install.
