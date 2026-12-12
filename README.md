# LakeCare WordPress Theme

LakeCare is the parent organization for four divisions: CareFirst Academy, CARE Advocacy, CARE Next, and CARE Media. The theme provides responsive templates, shared LakeCare styling, navigation, theme-integrated contact/intake forms, and bundled companion plugins.

## Public pages

- Home — `/`
- About Us — `/about-us/` (the single central About page)
- Our Team — `/our-team/`
- CareFirst Academy — `/carefirst-academy/` (informational landing page)
- Academy Courses — `/academy-courses/` (course platform catalogue, enrollment, and current prices)
- CARE Advocacy — `/care-advocacy/`
  - Matters of the Heart — `/matters-of-the-heart/`
- CARE Next — `/care-next/`
  - CARE Faith Youth — `/care-next/care-faith/`
  - CARE Community Youth — `/care-next/care-community/`
- CARE Media — `/care-media/`
- Partnerships — `/partnership/`
- Contact — `/contact-us/`
- Privacy Policy — `/privacy-policy/`

Legacy About LakeCare URLs redirect to About Us. The CARE Project and Sustainability in Life pages are moved to draft during the theme structure migration, retaining their saved content for internal review.

## Setup

1. Upload this folder as a theme under `wp-content/themes/lakecare` and activate **LakeCare**.
2. Contact and CARE Advocacy Intake forms load from the active theme; no separate LakeCare Forms plugin is required. If the standalone LakeCare Forms plugin is active, use the theme’s admin notice to switch to the integrated module. This deactivates the plugin without deleting saved submissions or settings.
3. Review LakeCare Forms recipient and retention settings. The Contact form supports individual, partnership, workshop, media, production, and story inquiries; it captures organization, program interest, workshop topic, estimated participant count, timeline, partnership goals, and message, and can email the visitor a receipt.
4. Use the one-click setup notice in WordPress Admin to install and activate the bundled Session Booking and CareFirst Courses plugins. The setup runs WordPress activation hooks so each plugin can initialize its tables and settings.
5. Review CareFirst Academy course titles, descriptions, curriculum, enrollment, and prices before publishing. A published zero price course can enroll students only after an administrator explicitly marks it complimentary. Add and approve the complimentary course content before promoting registration. Configure and test Stripe before accepting paid enrollments.
6. Legacy Session Booking offerings are retained as drafts pending service approval. Add or update approved session names, descriptions, durations, and prerequisites before publishing them. Availability is restricted to Monday through Friday. Configure the site timezone, notification recipients, meeting details, and email delivery before accepting bookings.
7. The organizational resource portal is not implemented or advertised as available. Do not publish or share licensed curriculum until an authorized access workflow and agreements are in place.

## Verification limits

Static checks can verify source syntax, bundled archive integrity, and source/archive synchronization. Live account creation, password recovery email, Stripe transactions, form delivery, appointment notifications, role permissions, and responsive rendering require a configured WordPress environment and must be tested there. See [FUNCTIONAL-STATUS.md](FUNCTIONAL-STATUS.md) for implementation state and client inputs still needed.

The theme-integrated LakeCare Forms module stores form submissions in WordPress when saving is enabled and emails configured recipients. The CARE Advocacy intake form also accepts a signature file; manage it as sensitive information. The Privacy Policy and any legal, confidentiality, or retention language require client and legal review before final approval.
