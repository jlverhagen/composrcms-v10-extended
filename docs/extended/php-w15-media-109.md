# W15 installed gallery media - December 14, 2026 Central

Eight isolated Core alpha.31 copies passed with the signed Hub alpha.109 packages for getID3, MediaElement, PDF Viewer and Extended Media Rendering. Each run checked the four TAR digests against the pinned manifest and compared all 508 installed files with their archive bytes after the requests.

| Route | PHP 8.2.36 | 8.3.37 | 8.4.28 | 8.5.13 | Requests |
| --- | ---: | ---: | ---: | ---: | ---: |
| Numeric IDs with keep_urlmonikers=0 | 13 | 13 | 13 | 13 | 52 |
| Canonical redirects and repeat visits | 15 | 15 | 15 | 15 | 60 |

Each copy installed four packages, opened a synthetic admin session, extracted metadata from local WebM and MP3 files and saved two unvalidated gallery records. Two subsequent requests checked stored dimensions, duration, URL and validation state, player markup, a local PDF iframe and the offline CNN low-fidelity thumbnail fallback. The gallery pages rendered each player twice. Fixture hashes stayed intact.

The first pilot expected 200 at the numeric address and received 301. Guessing the destination on a separate fresh copy gave 404. Both pilots are outside the totals. In the canonical run, each numeric request generated the expected redirect before the two visits to its destination on that same copy. All eight redirects and 104 successful responses passed. FastCGI stderr was empty, CMS error logs retained their initial bytes, and the log checks found no new PHP diagnostics or stack traces. Private databases shut down cleanly.

## Reproduction and limits

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) and [fixture](probes/media-109-installed.php) with separate fresh restores for [mediac](probes/media-109-installed.py) and [mediad](probes/media-109-canonical.py). The drivers use the repository's mediaelement-owned-fixtures.py and pdf-viewer-owned-assets.json. Run python3.11 probes/verify-points-109.py "$W" media against retained results.

These checks cover server output. Client playback, PDF JavaScript and live provider behavior remain outside this run. Keep CNN modernization in #150. No shared files, registrations, data or settings changed.
