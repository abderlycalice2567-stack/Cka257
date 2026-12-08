# Public API — `/wp-json/jona/v1/`

Read-only, public and unauthenticated. It returns **published content only**, never
drafts, inquiries, the metadata URL or any secret. Writes go through the
authenticated WordPress admin and core REST API, with capability checks.

## Conventions

Success:

```json
{ "data": <object|array>, "meta": { ... } }
```

Collections add `meta.pagination = { page, per_page, total, total_pages }`, plus the
`X-WP-Total` and `X-WP-TotalPages` headers. `per_page` is 1–50 (default 12). A page
beyond the range returns 400.

Errors use the WordPress format, with the right HTTP status:

```json
{ "code": "jona_invalid_date", "message": "Date invalide.", "data": { "status": 400 } }
```

Invalid parameters (wrong enum, bad date pattern, unknown category format) are rejected
with `rest_invalid_param` (400).

Caching: `Cache-Control: public, max-age=15` for `/live` and `/schedule/current`,
`max-age=120` for the rest. Errors and logged-in responses get `no-store`.

Times: `start`/`end` are ISO-8601 UTC. `start_ts`/`end_ts` are Unix timestamps.
`local.start`/`local.end` are HH:MM in the station timezone (`meta.timezone`).

## Endpoints

| GET | Parameters | Returns |
|---|---|---|
| `/station` | — | Public station settings: name, slogan, genre, logo, artwork, `stream {url, configured}`, timezone, contact, social URLs, main links |
| `/live` | — | `status` (`online`/`offline`/`unknown`/`not_configured`), `stream`, `now_playing {title, artist}` or null, `source` (`stream_metadata`/`none`), `scheduled {current, next, note}`, `last_updated` |
| `/schedule` | `date=YYYY-MM-DD` (default: today) | The Monday–Sunday week containing `date`: `[{date, weekday, label, items: [occurrence]}]` |
| `/schedule/current` | — | `{current, next}` occurrences (or null) |
| `/programs` | `page`, `per_page`, `category` (slug), `search` | Programs with presenters, categories, image, weekly `slots` |
| `/teachings` | `page`, `per_page`, `category`, `search` | Teachings with author, date, categories, image, `audio_url`, `video_url` |
| `/events` | `page`, `per_page`, `category`, `scope=upcoming|past` | Events with dates, location, organizer, `status` (`scheduled`/`postponed`/`cancelled`/`completed`), registration URL |
| `/search` | `q` (2–100 chars, required), `type=all|program|teaching|event|page`, `page`, `per_page` | `{id, type, title, url, excerpt}` |
| `/episodes` | `program`, `page`, `per_page` | Replay archive. **404 `jona_replay_disabled`** while the feature is off |

### Occurrence object

```json
{
  "program": { "id": 12, "title": "…", "slug": "…", "url": "…", "image": null,
               "categories": [{ "name": "…", "slug": "…" }], "presenters": ["…"] },
  "start": "2026-12-08T11:00:00+00:00", "end": "2026-12-08T12:00:00+00:00",
  "start_ts": 1796727600, "end_ts": 1796731200,
  "local": { "date": "2026-12-08", "start": "06:00", "end": "07:00" },
  "is_override": false,
  "source": "schedule"
}
```

`source: "schedule"` means a **planned** programme. It is not confirmed on-air
metadata, and clients must label it accordingly ("Programmé").

### Live status semantics

| status | Meaning | Show to listeners |
|---|---|---|
| `online` | The metadata endpoint reports an active source | Still only claim "live" once the audio actually plays |
| `offline` | The endpoint answered: no active source | "Hors antenne" is acceptable |
| `unknown` | No metadata configured, or the endpoint failed or is unreadable | Do **not** say offline. Offer the player normally |
| `not_configured` | No stream URL | "Direct bientôt disponible" |

## Contact form (not part of the public GET API)

`POST /wp-admin/admin-post.php` with `action=jona_contact`, `jona_token`, `name`,
`email`, `phone`, `subject` (`general|partnership|prayer|suggestion|support`),
`message`, `consent=1`, and an empty `website` (honeypot). With
`Accept: application/json` it answers `{ok, message, errors?}` with status
200/400/422/429/500. Without that header it redirects back to the page (works without
JavaScript).
