# QA and production acceptance

## Verified so far (offline, in the build environment)

| Check | Result |
|---|---|
| PHP syntax, all plugin and theme files (`php -l`, PHP 8.3) | Passed |
| JavaScript syntax (`node --check app.js`) | Passed |
| Schedule engine unit tests (`tests/schedule-engine-test.php`) | 31/31 passed |
| Metadata parser unit tests (`tests/live-parse-test.php`) | 12/12 passed |
| Colour contrast of every text/background pair in the palette | All ≥ 4.5:1 (WCAG AA) |

**Not yet done:** running the plugin and theme on a real WordPress install. In the build
environment, attempts to install and serve WordPress locally were blocked, so templates,
hooks, admin screens and the REST API have **not** been exercised at runtime. Do this
first, on the local Docker setup or on staging, before anything else on this list.

## Smoke test (first run)

- [ ] Activate the plugin, then the theme. No PHP notices in `wp-content/debug.log`.
- [ ] Pages created: Contact (published), À propos and the legal pages (drafts). The 8 teaching categories exist.
- [ ] `/`, `/direct`, `/programmes`, `/enseignements`, `/evenements`, `/evenements/archives`, `/recherche?q=foi`, `/contact` return 200. A bad URL returns 404.
- [ ] `/wp-json/jona/v1/station`, `/live`, `/schedule`, `/schedule/current`, `/programs`, `/teachings`, `/events`, `/search?q=ab` return `{data, meta}`. `/episodes` returns 404 while replays are off.
- [ ] Create two programs and overlapping slots. The second slot goes back to draft with a conflict notice. An exception on a date replaces the weekly slot on the grid and in `/schedule`.
- [ ] Log in as each custom role and check the admin menus match docs/ARCHITECTURE.md › Roles.
- [ ] Contact: an empty submission shows field errors. A valid one shows the confirmation, appears in Messages reçus, and the email arrives through SMTP. A prayer email contains no prayer text. A sixth submission within the hour is refused.
- [ ] With CSP in report-only mode, the browser console shows no violations on all pages (logged out).

## Production acceptance (handoff section 13)

- [ ] All seven modules work. Mobile, tablet and desktop designs approved.
- [ ] Live stream works on iOS Safari and Android Chrome. Internal navigation keeps audio playing (see STREAM-PROVIDER.md).
- [ ] Offline, connecting and retry states tested. Current/next schedule matches the real grid.
- [ ] Staff can edit programming, teachings, events and archives without code (training session held with GUIDE-ADMINISTRATEUR.md).
- [ ] Contact delivery, validation and spam controls tested.
- [ ] Social links, search, filters, SEO plugin, sitemap (`/wp-sitemap.xml`) verified.
- [ ] Accessibility: keyboard-only pass (menu, tabs, player, form), screen reader pass (VoiceOver iOS + NVDA), axe scan with no serious issues. Target WCAG 2.2 AA.
- [ ] Security: CSP enforced, HSTS on after validation, 2FA on, SPF/DKIM/DMARC pass.
- [ ] Performance: Lighthouse mobile ≥ 90 on home, `/direct`, `/programmes`. Core Web Vitals within targets.
- [ ] Backup restoration tested (DEPLOYMENT.md › Backups).
- [ ] No demo content, broken links or fabricated information.
- [ ] Admin accounts, source code, documentation and training delivered. Credentials transferred securely.
- [ ] Allan Altero approves launch.

## Client dependencies (handoff section 14), still pending

High-resolution official logo · confirmed colour codes · domain and hosting access ·
verified stream URL and provider credentials · real weekly schedule · presenter
biographies and photos · telephone · Facebook/Instagram/YouTube URLs · initial
teachings and events · approved privacy and legal copy · recording rights for replays.
