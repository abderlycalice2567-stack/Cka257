# Hosting, deployment, security, backups

## Environments

| | Development | Staging | Production |
|---|---|---|---|
| Where | `docker compose` (this folder) | Managed host, password-protected | Managed host |
| `WP_ENVIRONMENT_TYPE` | `development` | `staging` | `production` |
| Indexing | blocked | blocked (`noindex` header + meta, robots `Disallow: /`) | allowed once approved |
| Content | test data only | approved real content | approved real content |

Non-production environments automatically send `X-Robots-Tag: noindex`, show an
environment banner and serve a blocking `robots.txt`. Also protect staging with HTTP
Basic Auth or the host's password protection.

## Requirements

WordPress ≥ 6.4 (tested target 6.9), PHP ≥ 8.1, MySQL 8 / MariaDB ≥ 10.6, HTTPS. Pretty
permalinks (`/%postname%/`). French core language pack (`fr_FR`). Site timezone
America/Port-au-Prince. The station timezone is set separately in the Jona settings.

Plugins (one of each, no duplicates):

| Need | Recommended |
|---|---|
| Authenticated email | FluentSMTP (with the domain's SMTP / transactional provider) |
| SEO | Rank Math **or** Yoast |
| Admin 2FA | Two Factor (or the host's / WAF's 2FA) |
| Cache | LiteSpeed Cache if the host is LiteSpeed. Otherwise the host's cache |
| Backups | The host's daily off-site backups, or UpdraftPlus to off-site storage |

## Deploying

The repository holds only `wp-content/plugins/jona-radio-core` and
`wp-content/themes/jona-radio`. WordPress core and third-party plugins are managed on
the host and updated there.

1. Deploy both folders to staging (Git deploy, SFTP or the host's Git integration).
2. In wp-config.php: `WP_ENVIRONMENT_TYPE`, `DISALLOW_FILE_EDIT` = true, fresh salts.
   Keep secrets outside the repository. Behind Cloudflare, also set
   `JONA_TRUSTED_IP_HEADER` = `'HTTP_CF_CONNECTING_IP'`, but only if the origin
   accepts traffic exclusively from Cloudflare.
3. Activate the plugin, then the theme. Run `wp jona repair` (or re-save permalinks).
4. Configure **Jona Radio › Réglages de la station** and FluentSMTP.
5. Check the **Préparation du lancement** checklist on the Jona Radio dashboard.
6. Promote to production: deploy the same commit and migrate the database with
   search-replace of the domain. Set `WP_ENVIRONMENT_TYPE` = `production`, turn on
   "Allow search engines" and submit `/wp-sitemap.xml`.

### Cache rules

- Do **not** cache: `/wp-admin/*`, `/wp-login.php`, `admin-post.php`, logged-in users.
- `/wp-json/jona/v1/*` sends its own `Cache-Control` (15–120 s). Let the CDN respect it.
- Pages may be fully cached. The contact form uses a signed timestamp token (2 h
  validity), not a nonce, so cached pages keep working. If page TTL exceeds 2 hours,
  exclude `/contact/` from cache.
- Never cache or proxy the audio stream itself.

## Security

Already enforced by the plugin:

- `X-Content-Type-Options`, `Referrer-Policy`, `X-Frame-Options`, `Permissions-Policy`.
- **CSP** with per-request nonces (`'strict-dynamic'`) built from the configured
  stream and analytics hosts. It starts in **report-only** mode. Watch the browser
  console on staging, then switch to **Appliquer** in the settings. Extend it with the
  `jona_csp_directives` filter if a plugin needs another host.
- **HSTS**: a setting that stays off until HTTPS is validated on the domain and every
  subdomain.
- XML-RPC disabled. `/wp/v2/users` hidden from anonymous visitors, `?author=` blocked.
  Generator tag removed. User sitemap removed.
- Inputs sanitized on save, output escaped. Stream, metadata and social URLs must be
  HTTPS. The metadata request uses `wp_safe_remote_get`, which refuses private and
  loopback IPs (SSRF protection), with a 4 s timeout and a 512 KB cap.
- Contact form: signed token, honeypot, 3 s minimum, 5 per IP per hour, 60 per hour
  globally, Origin check, length limits, server-side validation. Inquiries are private
  (not public, not in REST or search). Retention purge runs daily (default 180 days).
  WordPress privacy export/erase tools include inquiries.

To do on the host and DNS (checklist):

- [ ] 2FA for every administrator and station director.
- [ ] SPF, DKIM and DMARC for the sending domain (start DMARC at `p=none`, move to `quarantine`).
- [ ] WAF / rate limiting on `wp-login.php` (Cloudflare or the host).
- [ ] Automatic minor core updates on. Plugin updates reviewed weekly.
- [ ] Security logging (host logs or an activity-log plugin).

## Backups and recovery

- **Daily** off-site backup of the database and `wp-content/uploads`, kept for 30 days.
  Weekly copies kept for 3 months.
- The code is in Git, so it does not need to be in the backup.
- **Restore test before launch and every quarter:** restore the latest backup onto
  staging and check the home page, `/direct`, the grid, a teaching, an event, the admin
  login and a contact submission. Record the date and the result.
- Recovery order: (1) put the host in maintenance mode, (2) restore the database and
  uploads, (3) redeploy the tagged commit, (4) run `wp jona repair`, (5) flush the
  caches (host, CDN), (6) run the smoke test above.

## Performance targets

LCP ≤ 2.5 s, INP ≤ 200 ms, CLS ≤ 0.1, Lighthouse mobile 90+. What already helps:

- One CSS file (~40 KB, ~8 KB gzipped) and one deferred JS file (~27 KB, ~8 KB gzipped), no framework, no jQuery on
  the front end.
- Fonts are self-hosted variable WOFF2 files with Latin preload and `font-display: swap`.
- Responsive images come from core `srcset`. Cards lazy-load, and the hero image uses
  `fetchpriority=high`.
- Serve WebP/AVIF through the host or cache plugin's image optimisation.
