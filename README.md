# WOC Testimonials

**Testimonial management and reusable, customizable displays for WordPress.**

Developed and maintained by [WPOneCare](https://www.wponecare.com/).

WOC Testimonials is a free, standalone WordPress plugin for collecting and moderating customer reviews and displaying them through independent carousel, grid, single-review and searchable directory layouts. No specific page builder is required.

## Features

- Central testimonial library, management dashboard and moderation queue.
- Visual Design Studio with ten color presets, seven structural layouts and desktop, tablet and mobile previews.
- Per-display appearance, selection, sorting, limits and responsive columns.
- Searchable directory with service filters and Load More.
- Optional public submission form with ratings, publication consent, photo upload and email notifications.
- Optional Cloudflare Turnstile protection.
- CSV import and export of testimonial records.
- Reusable review statistics and shortcodes.

## Installation

Requires PHP 7.4 or later.

1. Download the installable ZIP from [Releases](https://github.com/wponecare/woc-testimonials/releases) when available.
2. In WordPress, navigate to **Plugins → Add New → Upload Plugin**.
3. Install and activate WOC Testimonials.
4. Add testimonial service terms under **Testimonials → Testimonial Services**.
5. Add reviews or import CSV under **Testimonials → Import & Export**.
6. Create and publish a display in **Testimonials → Design Studio**, then copy its shortcode.
7. Configure public submissions and optional Turnstile in Submission Settings.

Developers can also clone this repository into `wp-content/plugins/woc-testimonials` in a local WordPress installation.

**Migration:** Do not activate alongside the private Electric Testimonials plugin or its legacy Directory add-on. Deactivate both before migrating, and do not delete existing testimonials. This edition reuses existing records and settings but does not include the legacy Elementor widgets.

## Shortcodes

Create and publish a display in Design Studio, then use its generated shortcode (replace 123 with your display ID):

```text
[woc_testimonials id="123"]
```

Other available shortcodes:

| Shortcode | Purpose |
| --- | --- |
| `[woc_testimonials_directory]` | Searchable testimonial directory |
| `[woct_average_rating]` | Average review rating |
| `[woct_verified_count]` | Verified review count |
| `[woct_leave_testimonial]` | Public submission button |

The submission button also accepts a published display ID to inherit its appearance.

## Privacy and external services

Public submissions await moderation. Publication consent is recorded, and pending photos are stored separately from the Media Library until publication without password protection. Review verification is not automatically granted.

Cloudflare Turnstile is optional and requires site-operator configuration. See [README.txt](README.txt) for the full external service, privacy and CSV import/export details.

## Documentation and support

- [WPOneCare website](https://www.wponecare.com/)
- [WPOneCare Resource Center](https://www.wponecare.com/resource-center/)
- [Bug reports and feature requests](https://github.com/wponecare/woc-testimonials/issues)
- [Release history](CHANGELOG.md)

Please do not include customer data, credentials or confidential details in public issues. Report security concerns privately as described in [SECURITY.md](SECURITY.md).

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md) for information about proposing changes.

## License

WOC Testimonials is licensed under the GNU General Public License, version 2 or later (GPL-2.0-or-later). See [LICENSE.txt](LICENSE.txt).

---

**WPOneCare** — Powered by AI. Guided by Expertise.
