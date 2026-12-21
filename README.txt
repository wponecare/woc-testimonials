=== WOC Testimonials ===
Tags: testimonials, reviews, testimonial slider, testimonial grid, testimonial directory
Requires PHP: 7.4
Tested up to: 7.2
Stable tag: 1.0.1
License: GPL-2.0-or-later
License URI: https://www.gnu.org/licenses/gpl-2.0.html

Manage testimonials, design reusable displays with live previews, and collect moderated customer reviews.

== Description ==

WOC Testimonials is a standalone, shortcode-based testimonial management plugin by WPOneCare. Build independently styled carousel, grid, single review and searchable directory displays from one testimonial library. No specific page builder is required.

* Testimonial management dashboard and moderation queue.
* Visual Design Studio with ten color presets, seven structural layouts and desktop, tablet and mobile previews.
* Per-display appearance, selection, sorting, limits and responsive columns.
* Searchable directory with service filters and Load More.
* Optional public submission form, publication consent, photo upload, ratings and notification emails.
* Optional Cloudflare Turnstile protection.
* CSV import and export of testimonial records, excluding pending photos, private submission data and display configuration.

== Installation ==

1. Install and activate WOC Testimonials.
2. Add testimonial service terms under Testimonials > Testimonial Services.
3. Add reviews or import CSV under Testimonials > Import & Export.
4. Create and publish a display in Testimonials > Design Studio.
5. Insert its shortcode in a shortcode-aware editor or page builder.
6. Configure public submissions and optional Turnstile in Submission Settings.

Do not activate alongside the private Electric Testimonials plugin or its legacy Directory add-on. If migrating from that edition, deactivate both first; do not delete existing testimonials. This edition reuses the existing review post type, taxonomy, review metadata and submission settings. Legacy Elementor widgets are not supplied.

== Frequently Asked Questions ==

= How do I display testimonials? =
Create a published display and copy its shortcode, for example [woc_testimonials id="123"]. Configure different displays independently.

= Can I publish a full testimonials page? =
Use the searchable directory display with service filters, search and Load More. Enable its submission button if desired. Filtering applies to the loaded review set, with a maximum of 500 reviews per display.

= Can visitors submit testimonials? =
Yes, when enabled and at least one service term exists. Submitted testimonials await moderation. Review publication consent before approving.

= What other shortcodes are available? =
[woc_testimonials_directory], [woct_average_rating], [woct_verified_count], [woct_leave_testimonial]. Add id="123" to the standalone submission shortcode to match a saved published display. Legacy directory and utility aliases are supported.

= What can I import and export? =
CSV imports accept up to 1,000 rows and 2 MB. Exact matching name and review duplicates are skipped. Reviews are imported as drafts by default; verification is not granted on import. Export includes published unprotected testimonial text and public metadata, not pending photos, private consent records or display configurations.

== External services ==

Cloudflare Turnstile is optional. The plugin does not connect to Cloudflare Turnstile unless the site operator configures both a site key and secret key in Submission Settings.

When configured, opening the public submission form loads the official Turnstile widget from challenges.cloudflare.com. The widget processes browser/security signals to distinguish automated traffic from legitimate visitors. On submission, the plugin sends the configured secret and challenge response token to Cloudflare's Siteverify endpoint to validate the challenge. Testimonial text, name, uploaded photo and other form fields are not included in this server-side request. The challenge is not loaded inside Design Studio previews.

Service documentation: https://developers.cloudflare.com/turnstile/
Terms: https://www.cloudflare.com/terms/
Privacy: https://developers.cloudflare.com/turnstile/reference/turnstile-privacy-addendum/

== Privacy ==

When public submissions are enabled, the plugin stores the submitted name, optional position/business name, review, rating, service, publication consent timestamp and optional photo in WordPress. Pending photos are stored separately from the Media Library until publication without password protection. A verification label is not granted automatically. Administrators receive a moderation notification through the site's configured mail system.

The submission endpoint uses a salted hash of the request IP for a short-lived rate-limiting transient. Site operators should review their privacy notice, hosting logs, backups, email delivery, retention and deletion procedures. Turnstile, if enabled, has separate data processing described above. The plugin does not send analytics to WPOneCare.

== Changelog ==

= 1.0.1 =
* Exclude password-protected testimonials from public review statistics.
* Strengthen password checks for display and submission shortcodes.
* Keep pending photos private until unprotected publication.

= 1.0.0 =
* Initial public release of WOC Testimonials.
* Standalone testimonial management, moderation and visual Design Studio.
* Independently configurable carousel, grid, single review and searchable directory displays.
* Public submission form with appearance inheritance, ratings, consent, optional photo upload and Turnstile protection.
* CSV import/export, review statistics and reusable shortcodes.
* Includes all fixes and refinements from the pre-release builds below.

= 0.2.8 =
* Moved the Turnstile privacy documentation reference to the plugin readme to avoid a false-positive offloading warning in Plugin Check. The optional Turnstile integration is unchanged.

= 0.2.7 =
* Hardened input validation, nonce handling and image-upload validation.
* Added GPL license declaration and documented optional external service.
* Reviewed Plugin Check output escaping and CSV stream handling.
* New displays are saved before publication.

= 0.2.6 =
* Exact manually entered display and directory batch counts.

= 0.2.5 =
* Carousel first-paint safeguards.

= 0.2.4 =
* Neutral submission modal with per-display themes and preview.

= 0.2.3 =
* Direct visual editor workflow.

= 0.2.2 =
* Live Design Studio with responsive previews and customizable appearance.

= 0.2.1 =
* CSV import and export.

= 0.2.0 =
* Standalone shortcode display foundation.
