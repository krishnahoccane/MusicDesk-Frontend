# Changelog

Changes to MusicDesk.tech (sales site, customer portal, site admin and LabelDesk license server).
The format follows [Keep a Changelog](https://keepachangelog.com/en/1.1.0/).

## [2.3.0] — 2026-12-23

### Added
- **Support site** at support.musicdesk.tech (served by this app; set `SUPPORT_DOMAIN` in production, or it
  mounts under `/support` for local development):
  - **Knowledge base** about LabelDesk and its add-ons — installation, updates, licensing, backups,
    add-ons and troubleshooting — seeded from the LabelDesk docs, searchable, with per-article structured
    data for SEO. Managed in **Admin → Knowledge base** (categories + Markdown articles).
    **Import** articles from Markdown files, a ZIP of them, or a JSON export, and **Export** the whole KB to JSON.
  - **Ticket submission** for anyone. A ticket raised with an email that matches a MusicDesk account is
    linked to it (so it also shows in that customer's dashboard); guests track their ticket through a
    signed email link and can reply. Every ticket appears in the existing **Admin → Tickets** inbox.
  - Support-site robots.txt and sitemap.xml (knowledge-base articles), and the KB in the local sitemap.
  - A **Log in** button in the support-site header so customers can sign in and see their tickets in their dashboard.

### Changed
- Support tickets can now be raised without a MusicDesk account (guest tickets); the admin inbox and ticket
  emails handle guests. For a signed-in musicdesk.tech session to carry to the subdomain, set
  `SESSION_DOMAIN=.musicdesk.tech` in production.

## [2.2.0] — 2026-12-12

### Added
- **SEO**: every page now has a proper `<title>`, meta description, canonical URL, Open Graph and
  Twitter-card tags. Marketing pages carry schema.org structured data (Organization, WebSite,
  SoftwareApplication; Product offers and a breadcrumb on Pricing).
- Dynamic **`/robots.txt`** (allows public pages, blocks the portal, admin, checkout, auth and API, links
  the sitemap) and **`/sitemap.xml`** (home, pricing, contact, published legal pages and trial pages).
- Private and transactional pages (portal, admin, auth, checkout, order) are marked `noindex, nofollow`.
- Branding settings: **SEO meta description**, **X/Twitter handle** and **Google verification code**
  (Admin → Branding).

## [2.1.1] — 2026-12-10

### Fixed
- Uploading a LabelDesk release package no longer returns a bare **500** when the server can't sign it
  (missing `sodium`/`zip` PHP extension, or a memory/time limit). The upload now shows a readable reason,
  logs the detail, and points to `php artisan releases:check`.

### Added
- `php artisan releases:check` — reports whether the server can accept and sign release uploads: PHP
  extensions (sodium, zip, fileinfo), upload/post/memory/time limits, writable `storage/app/private`,
  and the signing key. Run it on the server (e.g. over SSH) when an upload fails.
- `public/.user.ini` with larger upload, memory and execution limits for PHP-FPM shared hosting
  (e.g. Hostinger), since LabelDesk packages are 30–60 MB.

## [2.1.0] — 2026-12-03

### Added
- **Enterprise Connect** portal support (for the LabelDesk Enterprise Connect add-on). An enterprise is a
  main license carrying the `enterprise_connect` add-on; its uuid is the enterprise id and its domains are
  the member installations.
  - License server (add-on-token auth): `POST /enterprise/root-host` (resolve or first-time-claim the root
    host), `GET /enterprise/membership` (confirm a domain is in the same enterprise), `POST/GET
    /enterprise/domains` (the root records, and members read, authorized white-label domains).
  - Host migration: moving the root domain re-points the enterprise root atomically; deactivating it clears
    the root so a new install can claim it. Membership follows the license, so it is preserved on a move.
  - Admin: the license page shows an **Enterprise Connect** panel — set or clear the root host (any live
    production domain) and see the authorized white-label domains. New activity events for root and domain
    changes.
  - Seeded `enterprise_connect` add-on (included with the Enterprise plan) and a demo enterprise license.
  - See `docs/licensing.md` (Enterprise Connect API) and the add-on's `MUSICDESK_LICENSING_PORTAL_UPDATES.md`.

## [2.0.4] — 2026-12-02

### Added
- **Users** page (Admin → Licensing → Users): every login — customer team members (owner, admin, billing,
  member) and the MusicDesk team — with their organisation, role, last sign-in and a *Sign in as customer*
  icon. Filter by customer users / MusicDesk team / all, and search by name, email or organisation.

### Fixed
- **Sign in as customer** no longer depends on a native confirm() dialog, which some browsers suppress and
  which cancelled the sign-in. The control now submits directly; the amber banner and *Return to admin*
  keep it safe. Available on Customers, each customer page, and the Users page (where it signs in as the
  chosen user, not only the owner).

### Changed
- **Register domains before install** (Localisation settings, on by default): a production domain must be
  added to its license — here or by the customer in the portal — before LabelDesk can activate it. Unknown
  domains are refused with `domain_not_registered`. Staging and dev domains still activate freely.

## [2.0.3] — 2026-11-27

### Changed
- Issue license (Admin → Licenses → Create license), *Record a sale*: choose **List price (with the
  customer's tax)** or **Custom total**, like Create order, instead of typing the amount. List price uses
  the plan, billing and extra domains with the customer's country tax.
- Admin → Orders: only one row "⋯" menu is open at a time; opening another closes the first.

## [2.0.2] — 2026-11-27

### Added
- **Create order** in Admin → Orders: for phone or email sales of any kind (new license, renewal, updates
  renewal, extra domains, upgrade, switch to lifetime, add-on). Priced at list price with the customer's tax,
  or a custom total. *Paid already* applies it at once (license created or changed, invoice paid); otherwise
  it waits for payment like a bank transfer.
- **Sign in as customer** (icon on Admin → Customers): opens the customer portal as the organisation's owner,
  with a *Return to admin* banner. New team permission *Sign in as customers*.
- **Sign in to a customer's LabelDesk as Super Admin** (Licenses › Status, for every live or failing domain,
  and each domain on a license or add-on page). Opens the site in a new tab with a signed, single-use token
  valid 2 minutes; recorded in the license history. Needs LabelDesk 4.3.4 (see
  `docs/labeldesk-changes-2.0.2.md`). New team permission *Sign in to customer sites*.
- Licenses › Status: add-on licenses show an *Add-on* badge and the add-on's name.

### Changed
- Payment gateways page is a single list: one line per gateway with its status, mode and currencies, an
  on/off switch that saves at once, and the keys, mode and currencies when you click it.
- The "⋯" menu on Admin → Orders opens on top of the page instead of inside the table, so it is never cut off.

### Removed
- "Local test accounts are listed in the README." from the sign-in page.

## [2.0.1] — 2026-11-26

### Added
- **Free trials** on pricing plans (Admin → Pricing plans → *Offer a free trial of this plan*). Set the trial
  length in days and its limits: production domains, maximum users, artists, releases and tracks, whether
  the plan's add-ons are included, and a note shown to customers ("Other limitations").
- Pricing page: *Start N-day free trial* under each plan that offers one, with the limits. `/trial/{plan}`
  creates the account (or uses the signed-in one) and a trial license straight away, no payment.
  One free trial per customer account, and a domain can run only one trial (`trial_used`).
- Trial licenses (`billing_type: "trial"`) carry `trial: true` and `limits` in the license token and the
  activate / check-in response, for LabelDesk to enforce (see `docs/labeldesk-changes-2.0.1.md`).
- Buying the plan turns the trial into the paid license: same key, same domains, limits lifted. This also
  works after the trial ended or was suspended.
- When a trial ends it follows the same steps as an expired annual license: LabelDesk is read-only for
  10 days, then locked, and the trial license is suspended ("Free trial ended"). Emails 3 days before the
  end, at the end and at suspension (`licenses:end-trials`, hourly).
- Customer portal: trial banner with days left, limits and *Buy*; renew / upgrade / extra domains / add-on
  purchases are replaced by *Buy the plan* on a trial.
- **Delete orders, licenses and customers** (Admin → Orders / license page / customer page). Each needs
  the order number, license number or customer name typed to confirm, and the new team permission
  *Delete records* (Owner has it; give it to other roles under Team & roles).
  - Order: optionally with its invoices; a license it created is kept.
  - License: with its add-on keys, domains and history; installs using it lock at their next check-in.
  - Customer: organisation, user accounts, licenses, orders, invoices and support tickets. Refused while a
    team member belongs to the organisation.
- Admin sidebar shows the MusicDesk.tech version.

### Changed
- Release changelog has no length limit, shows a live character and entry count, and is read from the
  `CHANGELOG.md` in the uploaded package when left empty.

## [2.0.0] — 2026-11-24

### Added
- Licensing, billing and invoices in the application (billing.twsd.me no longer used), customer portal,
  site admin, web installer.
- License server for LabelDesk: activation, check-in, deactivation with emailed codes (4.3.2), security
  reports and Licenses › Status, licensed add-ons with their own keys, over-the-air updates with signed
  packages (4.3.3).
- Support tickets, admin team roles and permissions.
