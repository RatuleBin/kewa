# LakeCare Client Revision — Status and Dependencies

This is a code-side status snapshot. Anything requiring live WordPress, email, payment, or client-provided approval is not marked complete until it has been tested in the actual environment.

| # | Area | Status | Notes / remaining acceptance work |
|---|---|---|---|
| 1 | Homepage messaging | **Implemented in code; preview verification pending** | The first slide now introduces LakeCare, the approved primary tagline is used consistently, and the What We Do / belief / approach copy uses the supplied organizational language. Existing visual section structure is retained. |
| 2 | Header, navigation, branding | **Implemented in code; responsive walkthrough pending** | Header CTA copy is “Book a Session,” a Partnerships route is added to the main navigation, and logo/header spacing is reduced. Dropdown behavior still needs desktop, tablet, and mobile checks in the deployed preview. |
| 3 | About LakeCare, About Us, Our Team | **Partially implemented; approval needed** | Removed the retired CARE Project listing and changed About Us to focus on organizational work. Unconfirmed team profiles have been removed from the public snapshot pending approval. Client must approve bios, roles, photos, and the final distinction/copy between the two About pages. |
| 4 | Matters of the Heart / curriculum protection | **In progress** | Removed the public CARE Law School course breakdown; the public overview is high-level. Course seed outlines are no longer shipped in the bundled Academy plugin, public cards no longer display lesson breakdowns, and direct file URLs are withheld from the student API. Student course payload/progress routes are enrollment-gated. Direct-download protection for any files already uploaded to WordPress media is not yet independently verified. A separate organizational licensing/permissions portal is not operational. |
| 5 | Complimentary course / CareFirst Academy | **Registration workflow implemented in code; setup and live verification pending** | Prospective visitors can browse public course descriptions and use a dedicated complimentary-course registration block on the catalog; the Matter at Hand buttons route there. An administrator must designate the published, zero-price, open introductory course in its course settings. Registration creates or reuses a least-privilege account, grants access only to that selected course, and sends password setup or login instructions; paid or administrator-authorized enrollment remains necessary for other courses. The public catalog clearly labels unavailable courses as coming soon. SMTP delivery, password-reset completion, successful dashboard access, saved progress, and admin enrollment/revocation still require a staging walkthrough. |
| 6 | CARE Advocacy | **Existing public overview retained; approval check pending** | Matters of the Heart remains the flagship spiritual/character formation program, and individual inner-healing services remain distinct. Client should confirm current availability and approved program language before launch. |
| 7 | CARE Next | **Partially implemented** | Public naming is standardized to CARE Faith Youth and CARE Community Youth. Specific workshop inquiry routing still needs the approved workshop names/list and designated recipients. |
| 8 | CARE Media | **Existing statuses retained; delivery test pending** | “How I Got Here” remains first priority; “Hear Us Out — CARE Talks: Youth Edition” remains future/in development. Actual recipient routing and approved categories require a live submission test and recipient confirmation. |
| 9 | Partnerships/licensing | **Partially implemented** | Four capability areas and six tracks remain listed; the partner portal is described as in setup, not operational. Partner authentication, licensing entitlements, restricted file delivery, and Partner Login remain unimplemented/unverified. |
| 10 | Booking/contact credibility | **Partially implemented; client confirmation required** | Public `$125` badges for Clarity Session and Spiritual Growth Assessment are suppressed while disputed. Booking schedule is configured Monday–Friday in the current plugin. Approved price list, Sozo/Forgiveness intake and price rules, phone/email confirmation, approved testimonials, affiliate authorization, and the approved LinkedIn profile are still needed. The unlinked LinkedIn footer item was removed. |
| 11 | Privacy/forms/technical | **Partially implemented; live checks pending** | Privacy Policy snapshot and route exist in the theme. Form links support preselected inquiry/program parameters; booking/course/contact handlers exist. The 404 report, policy accuracy, recipient routing, SMTP delivery, payment behavior, and access controls must be verified on the deployed site. |
| 12 | Final walkthrough | **Not yet demonstrated** | Requires staging/admin access and test accounts for a visitor, student, licensed partner, and administrator, plus test mailbox/payment configuration. No credentials should be shared in chat; have an authorized administrator configure these in the private site settings. |

## Inputs needed from LakeCare

1. Approved team roster, current roles, biographies, and photo permissions.
2. List of approved authentic testimonials and authorized affiliate logos, with the relationship description to publish; approved LinkedIn profile URL or instruction to omit it.
3. Approved price/service sheet, appointment durations, Sozo/Forgiveness intake rules, payment policy, and confirmed phone/email.
4. Complimentary course record/availability, public description, authorized course material location, registration confirmation wording, and who should receive enrollment notifications.
5. Approved names for each workshop and the recipient for each inquiry category.
6. Partner portal licensing matrix: approved partner roles, course/resource entitlements, file inventory, and access/revocation policy.
7. Confirmation that the current Privacy Policy matches actual data collection, retention, processors, and handling; legal review if required.
8. Authorized test environment, administrator-led test mailbox/payment settings, and test accounts for the final walkthrough.

## Timing

No completion timeline is stated here. Remaining scope depends on client approvals, configuration decisions, authorized live-environment access, and successful end-to-end testing; a schedule should be agreed after those dependencies are resolved.
