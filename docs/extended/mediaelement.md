# MediaElement 8.0.2 for Extended

The optional mediaelement addon overrides MEDIA_AUDIO_WEBSAFE and MEDIA_VIDEO_WEBSAFE. Keep the existing Comcode, source URLs and media hooks. Only the HTML5 renderer is enabled. Provider-specific embeds stay with their existing renderers. The raw video branch uses native controls.

## Updating the vendor copy

Use the [upstream release](https://github.com/mediaelement/mediaelement/releases/tag/8.0.2) and the matching [npm archive](https://registry.npmjs.org/mediaelement/-/mediaelement-8.0.2.tgz). Compare the downloaded archive with the registry dist.integrity before extracting. The 8.0.2 archive SHA-256 is `0c50f8a6b979642e050230ab5832aef404d18145dfb74d2031a5d8c59a1ce463`. Retain LICENSE and the John Dyer notices in the distribution.

Copy build/mediaelement.js, build/mediaelementplayer.css, build/mejs-controls.svg, build/lang/es.js and LICENSE unchanged into data_custom/mediaelement/8.0.2/ using their basenames. Update both templates, the registry and the probe when changing the version. Serve assets locally with their correct MIME types. Tempcode compiles only the initializer. A missing script or stylesheet leaves native controls. Spanish uses upstream labels. No Tamil locale ships in this distribution.

## Rollout and rollback

Back up the installed addon, file inventory, modified templates, theme overrides and database before updating. Compare overrides against the new templates. Do not overwrite local edits. Clear compiled template, JavaScript, block and browser caches. Confirm the new assets load on the same origin, including the control sprite. Check previously cached gallery and standalone pages.

A fresh package registers nine files. In an isolated upgrade from the 15-file legacy package Core retained 21 registered paths, including twelve legacy files. No new template invokes those assets. Do not blindly delete old files. Check site-specific templates and compare contents against the old package before any separate retirement. No automatic removal from existing installations is included. Existing Flash-only formats such as FLV require a browser-compatible additional source for playback. Preserve the original file.

For rollback use the saved package and matching database/file snapshot, preserve subsequent content and clear caches again. The disposable rehearsal removed the candidate, reinstalled the old archive, verified its files, then removed it and installed the new archive. This does not establish a safe in-place downgrade on customized sites.

## Checks

Run `php docs/extended/probes/mediaelement-isolated.php` under PHP 8.2 through 8.5. Test the Hub-built archive in a private Core installation. Check the actual compiled initializer and native dispatcher with normal and raw video, framed and unframed sources, posters and query parameters. Verify the stylesheet loads as CSS, then check keyboard playback, play statistics, restricted autoplay, fullscreen exit and narrow layouts.

The December 22 private rehearsal used a socket-only MyISAM fixture and PHP built-in servers. Chrome played synthetic MP3, WebM VP8 and MP4 H.264 using installed output. Event counters stood in for analytics and slideshow callbacks. Test full gallery navigation, custom themes and physical mobile browsers independently. No third-party playback, plugin execution, accessibility certification or shared rollout was performed.
