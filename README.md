# LakeCare WordPress Theme

LakeCare is the parent organization for four divisions: CareFirst Academy, CARE Advocacy, CARE Next, and CARE Media. The theme provides responsive templates, shared LakeCare styling, navigation, contact/intake forms, session booking, and CareFirst Academy course features without requiring separate companion plugins.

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
2. Contact, CARE Advocacy Intake, Session Booking, and CareFirst Academy course features load from the theme; no separate LakeCare companion plugins are required. If standalone companion plugins are active, use the theme’s admin notice to switch to integrated modules. This deactivates them without deleting saved data or settings.
3. Review form recipient and retention settings. The Contact form supports individual, partnership, workshop, media, production, and story inquiries; it captures organization, program interest, workshop topic, estimated participant count, timeline, partnership goals, and message, and can email the visitor a receipt.
4. Review CareFirst Academy course titles, descriptions, curriculum, enrollment, and prices before publishing. A published zero price course can enroll students only after an administrator explicitly marks it complimentary. Add and approve the complimentary course content before promoting registration. Configure and test Stripe before accepting paid enrollments.
5. Legacy Session Booking offerings are retained as drafts pending service approval. Add or update approved session names, descriptions, durations, and prerequisites before publishing them. Availability is restricted to Monday through Friday. Configure the site timezone, notification recipients, meeting details, and email delivery before accepting bookings.
6. The organizational resource portal is not implemented or advertised as available. Do not publish or share licensed curriculum until an authorized access workflow and agreements are in place.

## Verification limits

Static checks can verify source syntax, bundled archive integrity, and source/archive synchronization. Live account creation, password recovery email, Stripe transactions, form delivery, appointment notifications, role permissions, and responsive rendering require a configured WordPress environment and must be tested there. See [FUNCTIONAL-STATUS.md](FUNCTIONAL-STATUS.md) for implementation state and client inputs still needed.

The theme-integrated form module stores submissions in WordPress when saving is enabled and emails configured recipients. The CARE Advocacy intake form also accepts a signature file; manage it as sensitive information. Session bookings and course progress are stored using the existing WordPress tables and options. The Privacy Policy and any legal, confidentiality, or retention language require client and legal review before final approval.
