# Jona Radio — WordPress platform

Implementation of *Jona Radio — Website architecture & developer handoff* (December 2026):
a custom WordPress theme plus a separate functionality plugin, in French, using the
navy/gold identity and a persistent audio player.

> **Status: built, not yet launch-ready.** The code covers the seven modules and the
> platform features in the handoff. It has only been checked offline here (PHP lint,
> JS syntax and 43 unit checks). It has not yet run on a real WordPress install, and
> the client's assets and approvals are still missing. See
> [docs/QA-CHECKLIST.md](docs/QA-CHECKLIST.md) for the acceptance list and what each
> item still needs.

## What is in this folder

```
wp-content/plugins/jona-radio-core/   Business logic (works with any theme)
  includes/class-schedule-engine.php  Pure-PHP schedule engine (recurring slots, overnight, overrides, DST)
  includes/class-schedule.php         Slot loading, overlap rejection, current/next
  includes/class-post-types.php       Programs, presenters, schedule slots, teachings, events, episodes (optional)
  includes/class-fields.php           Native meta fields (no ACF), validation
  includes/class-rest.php             Public read-only API  /wp-json/jona/v1/
  includes/class-live.php             Stream metadata (Icecast / SHOUTcast / AzuraCast), cached, short timeout
  includes/class-contact.php          Contact form, private inbox, retention, GDPR export/erase
  includes/class-roles.php            Station director, content editor, program manager, event manager
  includes/class-security.php         Headers, CSP with nonces, HSTS switch, XML-RPC off, staging noindex
  includes/class-seo.php              Fallback meta/OG/schema when no SEO plugin; Event schema always
  includes/class-routes.php           /direct, /recherche, /evenements/archives
  includes/class-admin.php            "Jona Radio" dashboard + launch-readiness checklist
  includes/class-cli.php              wp jona now | week | check | live | purge-inquiries | repair
wp-content/themes/jona-radio/         Presentation only
  assets/js/app.js                    Player state machine + navigation that keeps audio playing
  assets/css/main.css                 Design tokens, responsive layout
  assets/fonts/                       Self-hosted Playfair Display + Inter (OFL)
tests/                                Standalone PHP tests (no WordPress needed)
docs/                                 Architecture, API, deployment, admin guide (FR), QA
docker-compose.yml, bin/setup-local.sh  Local development
```

## Quick start (local)

```bash
cp .env.example .env            # set DB_PASSWORD
docker compose up -d
ADMIN_PASSWORD='choose-one' ./bin/setup-local.sh
open http://localhost:8080
```

Then go to **Jona Radio › Réglages de la station** and enter the verified stream URL.
Nothing else is needed for the site to work. Empty sections show clear "à venir"
states instead of placeholder content.

## Tests

```bash
php tests/schedule-engine-test.php   # 31 checks: overnight shows, overrides, cancellations, effective dates, conflicts, DST
php tests/live-parse-test.php        # 12 checks: provider metadata parsing, unknown vs offline
```

## Deliberate choices

- **No fabricated content.** The illustrative schedule and example teaching titles in
  the handoff are *not* seeded. Pages whose copy still needs approval (À propos and
  the legal pages) are created as **drafts**. Only Contact is published, because it
  uses the address and email the handoff lists as verified.
- **The "live" label is earned.** The player only shows "En direct" after the browser's
  `<audio>` element reports it is playing. Server metadata reports
  `online / offline / unknown / not_configured`, and "unknown" is never shown as
  offline. Schedule-derived titles are always labelled **Programmé**.
- **One audio element.** Internal links load the next page with `fetch` and swap
  `#jona-app`, so playback is never interrupted. If anything fails, the browser does
  a normal page load instead.
- **Logic is in the plugin.** The theme only presents content and degrades if the
  plugin is off (`function_exists` guards).
- **Contact form without third-party form plugins.** The handoff allows Fluent Forms
  "or equivalent". The built-in form gives tighter control over prayer-request
  privacy: the email notification leaves out the content by default, access is
  restricted, and messages are deleted automatically. Use FluentSMTP (or equivalent)
  for authenticated sending.
- **SEO plugin optional.** If Rank Math or Yoast is active, it handles meta tags. The
  plugin still adds Event structured data.

See [docs/ARCHITECTURE.md](docs/ARCHITECTURE.md) for the full design.
