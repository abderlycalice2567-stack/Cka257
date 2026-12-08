# Architecture

```
Browser (mobile / tablet / desktop)
   │  HTTPS
   ▼
CDN / WAF (Cloudflare or equivalent) ── page cache (LiteSpeed Cache if the host supports it)
   │
   ▼
WordPress ─ theme "jona-radio" (presentation)
          └ plugin "jona-radio-core" (content model, schedule, API, forms, roles, security)
   │
   ├── MySQL / MariaDB + media library
   ├── Stream provider metadata endpoint  ← server-side, 4 s timeout, 20 s cache
   └── Authenticated SMTP (FluentSMTP or equivalent) for contact notifications

Browser <audio> ──────────────► stream URL (direct to the provider; never proxied)
```

## Content model

All fields are native post meta named `_jona_{key}`. They are registered with types and
an edit-capability check, and validated on save (`class-fields.php`).

| Type (post type) | Fields | Notes |
|---|---|---|
| Program `jona_program` | title, slug, description (content/excerpt), category `jona_program_cat`, image (featured), `presenter_ids[]`, `duration` | Archive at `/programmes` is the weekly grid |
| Presenter `jona_presenter` | name (title), `role`, biography (content), photo (featured), `team_member`, `team_order` | Profiles at `/equipe/{slug}`. Team members are listed on À propos |
| Schedule slot `jona_schedule` | `slot_type` (recurring / override), `program_id`, `weekday` (ISO 1–7), `date` (override), `start`, `end` (HH:MM station time), `from`, `until`, `active` | Not public. The title is generated automatically |
| Teaching `jona_teaching` | title, slug, author (WP author or `presenter_id`), category `jona_teaching_cat`, content, image, `audio_url`, `video_url` (YouTube/Vimeo), `featured`, date, status | The 8 required categories are created on activation |
| Event `jona_event` | title, slug, description, category `jona_event_cat`, `start`, `end` (UTC timestamps), `location`, `organizer`, image (flyer), `gallery_ids[]`, `registration_url`, `event_status` | `_jona_until` (effective end) drives the upcoming/archive split |
| Episode `jona_episode` (optional) | `program_id`, title, description, `audio_url`, `duration`, date, artwork | Registered only when "rediffusions" is enabled |
| Inquiry `jona_inquiry` | name, email, phone, subject, message, consent time | Private. Readable only with `read_jona_inquiries` |
| Station (option `jona_station`) | name, slogan, genre, logo, fallback artwork, hero text and image, stream URL, provider, metadata format and URL, timezone, contact email/phone/address, inbox, social URLs, GA4 ID, replay switch, CSP mode, HSTS | `Jona_Settings::public_data()` is the only subset ever published |

## Schedule rules

- Times are entered in station time (`America/Port-au-Prince` by default, configurable).
  Occurrences are computed as **UTC timestamps**, so DST changes are handled by the
  timezone database.
- `end <= start` means the show ends the next day (overnight).
- **Overrides take precedence.** On the override's date, any recurring occurrence that
  overlaps its window is dropped. An override with no program is a cancellation
  ("nothing scheduled").
- **Conflicts are rejected.** Two active slots of the same kind that overlap (including
  overnight spill-over and Sunday→Monday wrap-around, within intersecting effective
  date ranges) cannot both be published. The newer one goes back to draft with an
  explanation. Overrides may sit on top of recurring slots, which is what they are for.
- Slots linked to an unpublished program are left out of all public output.
- `wp jona check` lists any overlap. For example, slots created by an import could
  bypass the editor checks.

## Player and navigation (theme `assets/js/app.js`)

States: `unavailable` (no stream URL) · `idle` · `connecting` · `live` (only after the
`playing` event) · `buffering` · `paused` · `error` · `offline`. Also `playing` for
on-demand teaching or episode audio.

- Playback starts only after a click, and autoplay is never attempted. A refused
  `play()` goes back to `idle`.
- 15 s connection timeout, then up to 3 automatic retries (2 s, 4 s, 8 s) with a visible
  countdown. After that the player shows **Réessayer**. An `online` event resumes
  automatically unless the listener paused.
- Pausing live audio drops the connection. Resuming reconnects at the live point with
  a cache-busted URL, so the listener never hears a stale buffer.
- Volume and mute are kept in `localStorage`. The Media Session API provides
  lock-screen controls.
- Navigation: same-origin links and GET forms are fetched and `#jona-app` is replaced.
  Title, body class, description, canonical and robots tags are synced. Focus moves to
  `<main>` and the new page title is announced. Admin, login, JSON, feeds, files,
  `target`, `download`, modifier-clicks and `data-no-swap` links are left alone. Any
  failure triggers a full page load.
- Current/next: refreshed from `/schedule/current` every 60 s. `/live` is polled every
  30 s only while live audio is playing. Grid highlighting uses UTC timestamps in
  `data-start`/`data-end`, so cached pages stay correct.

## Roles (handoff section 8)

| Role | Key | Can |
|---|---|---|
| Administrator | `administrator` | Everything, including users and technical settings |
| Station director | `jona_station_director` | Editor rights + all Jona content + station settings + inquiries + launch checklist |
| Content editor | `jona_content_editor` | Teachings (+ categories), blog posts, media |
| Program manager | `jona_program_manager` | Programs, presenters, schedule slots, episodes, media |
| Event manager | `jona_event_manager` | Events (+ categories), media |
| Contributor | `contributor` | Draft teachings and events for approval (cannot publish) |

Each content type has its own capability family (`edit_jona_teachings`,
`publish_jona_events`…), mapped through `map_meta_cap`.

## Security summary

See [DEPLOYMENT.md](DEPLOYMENT.md#security). In short: input is sanitized on save and
output is escaped. Uploads are limited to HTTPS URLs and an allowlist of video hosts.
The metadata fetch uses `wp_safe_remote_get`, which refuses internal addresses. The
contact form has a signed time-stamped token, a honeypot, a minimum fill time,
per-IP and global hourly limits, and an Origin check. Response headers are set, and the
CSP runs in report-only mode first. XML-RPC is off. User enumeration is closed.
Non-production environments send `noindex`.

## Analytics events

`radio_play`, `radio_pause`, `radio_error`, `listening_duration`, `program_view`,
`teaching_view`, `episode_play`, `event_view`, `contact_submit`, `social_click`. They are
sent to GA4 only if an ID is configured, and are always dispatched as a DOM
`jona:track` event, so a privacy-friendly alternative can listen instead. No form
content, contact details or prayer text is ever sent.
