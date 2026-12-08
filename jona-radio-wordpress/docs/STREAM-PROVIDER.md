# Stream provider integration

The provider has **not been confirmed**. The handoff names Zeno.fm only as a
candidate, and the existing stream has not been tested.

## What the site needs from the provider

1. A **stream URL over HTTPS**, for example `https://…/live.mp3` or an AAC mount.
   An HTTP-only stream would be blocked as mixed content.
2. The format (MP3 or AAC/AAC+). Both play natively in iOS Safari and Android Chrome.
   An HLS (`.m3u8`) URL plays natively on iOS but needs extra code on Android Chrome,
   so ask for MP3 or AAC.
3. CORS is **not** required for playback. The browser plays the URL directly in an
   `<audio>` element.
4. Optional **metadata endpoint over HTTPS**, read server-side by WordPress:

| Setting | Endpoint example | Parsed fields |
|---|---|---|
| Icecast | `https://host/status-json.xsl` | `icestats.source[].listenurl/title/artist`. The mount matching the stream path is chosen |
| SHOUTcast v2 | `https://host/stats?sid=1&json=1` | `streamstatus`, `songtitle` (“Artist - Title” is split) |
| AzuraCast | `https://host/api/nowplaying/{station}` | `is_online`, `now_playing.song.title/artist` |

Zeno.fm publishes now-playing data as a Server-Sent Events stream rather than a
JSON document. That format is not polled server-side. With Zeno.fm, leave metadata
on **Aucune**: the site then shows the scheduled programme, labelled "Programmé".

## Verification steps (before launch)

- [ ] Open the stream URL in iOS Safari and Android Chrome (4G and Wi-Fi). Playback
      should start in under 5 s.
- [ ] Enter it in **Réglages › URL du flux**. Press play on `/direct`, then navigate
      across five pages: audio must not stop.
- [ ] Cut the network for 20 s. The player should show "Reconnexion…" with a
      countdown, then recover or offer **Réessayer**.
- [ ] Stop the encoder. The player must end in "Flux indisponible" and must never keep
      showing "En direct".
- [ ] If metadata is configured, run `wp jona live`. Expect `status` online/offline
      with a title, and `unknown` (not offline) if the endpoint is unreachable.
- [ ] Record the provider's credentials in the client's password manager, not in Git.
