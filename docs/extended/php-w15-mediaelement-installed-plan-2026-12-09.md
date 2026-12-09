# MediaElement installed acceptance preparation - 2026-12-09

**Prepared only. No installed acceptance result is claimed.** The connected Chrome Browser tool is unavailable in this session; the existing root Webmin Terminal cannot currently be reached. Local PHP and Docker executables are also absent. Do not advance the installed cursor beyond `mediaelement`.

Core source reviewed at `748e33087542bfa8ce623703ef55181a5af779ae`. Compatibility #172 is closed for its earlier bounded source pass; frontend/plugin follow-up #173 remains open. The published audio template already declares jQuery before MediaElement. No production source fix or individual prerelease is needed from this preparation.

## Work completed locally

- Reviewed current issues #172/#173 and all 15 declared payload paths. Expected SHA-256 values are in `php-w15-mediaelement-preparation-2026-12-09.json`; these are source expectations, not installed-file observations.
- Node syntax check of `themes/default/javascript_custom/mediaelement-and-player.js` passed. This is not browser/player or PHP acceptance.
- Generated synthetic silent MP3 (8 kHz), blue VP8 WebM (32x32), and a blue PNG poster (32x32). `ffprobe` identified the intended audio/video codecs. No user media was read.
- `probes/mediaelement-owned-fixtures.py` embeds these three tiny assets and verifies their byte lengths/hashes. Its local fresh-directory write passed; the deliberate second write raised `FileExistsError` and preserved the original files. It needs only Python's standard library on the VPS.

## Resume in the existing root Terminal

1. Confirm current repository HEADs and working trees, actual installed release, site-closed flag, PHP version, all four PHP binaries/FPM services, and the three future cron watermarks. Recheck issue #36 for newer work. Do not assume the site's current state from this checkpoint.
2. Create a new private root evidence directory and a private composr-owned probe directory. Capture inode/offset baselines for the CMS, site PHP, Apache and four FPM logs before the installation. Back up all existing declared payload paths and take a readable Virtualmin database backup. Preserve the ten protected alpha.27 catalogue/cache paths, whitelist, earlier addons and fixtures.
3. Review and install `extended-github-pilot:mediaelement` through the signed catalogue. Compare the review's 15 files with the expected list. Investigate any conflicts before proceeding; preserve existing files. Verify each installed payload against the pinned source hash, including the audio template's jQuery dependency.
4. Write the owned media into a NEW dedicated directory only, after confirming it does not exist:

   ```sh
   python3 /path/to/mediaelement-owned-fixtures.py \
     --destination /home/composr/public_html/uploads/website_specific/w15_mediaelement_1209 \
     --owner composr
   ```

   Ensure its parent is the actual site's existing upload directory. The writer will refuse an existing destination; do not delete or overwrite retained fixtures to retry it. No global settings are changed by the writer.

5. Prepare the native installed probe using the existing `extended-media-installed.php` and Commandr wrapper as transport patterns. Its early XML/CSP behavior is a #261 test workaround, not a production fix. Do not submit a new probe before PHP lint succeeds. Snapshot real point balances, ledgers, groups/memberships, full custom fields, member validation/identity and previous fixture tables before creating any owned Comcode page.
6. Batch both audio/video through PHP 8.2, 8.3, 8.4 and 8.5. Use actual Core hooks/dispatcher/Tempcode and installed custom templates. Supply explicit trusted MIME, dimensions, thumbnail URL, `thumb=0`, file size and description to avoid remote metadata/thumbnail requests. Cover framed/unframed output, default/null/zero dimensions, Tempcode URL inputs, special characters in an owned local URL, multiple player IDs, template dependencies and the `raw_video` branch. Capture full native reports and private rendered HTML, and clearly separate fixture settings from live configuration.
7. Use owned local Comcode pages for normal audio/video browser observations. Check the jQuery/player script order, local source/poster references and multiple players without fetching third-party media. If testing playback, verify actual duration/play/error events; rendered HTML alone is not codec or playback acceptance. Do not execute the bundled Flash/Silverlight binaries. Keep their retirement/migration, accessibility/mobile/fullscreen/autoplay/slideshow and comprehensive browser/security work under #173 unless directly verified.
8. Replay the existing isolated PHP probe on all four runtimes from a complete staged payload tree. Include `sources/media_renderer.php` and both Core audio/video hook files. Run appropriate PHP and vendored JS syntax checks; these do not replace the installed matrix.
9. Restore PHP 8.2, stop the fallback restoration timer, verify site closed and the three paused watermarks, and recheck every preservation snapshot and installed payload hash. Read and retain all seven complete log windows, including switch-related Apache errors and any harness failures. Do not call partial/rotated log windows clean.
10. Commit measured results, probe code and limitations; update #172/#173/#36 and the ledger, then push and synchronize the VPS checkouts. No Hub metadata-only push or per-addon release. Move to `member_comments` only after a bounded installed result or an explicitly recorded blocker.

The last verified live resting state is from the preceding Spanish/Tamil batch, not this preparation: alpha.27, PHP 8.2.36 FPM, site closed, default language EN, multilingual content disabled, three cron watermarks at 2147483647. It has **not** been reverified during this blocked turn.
