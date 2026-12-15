# Installed syndication checks - December 14 Central

PHP 8.5.13 reproduced a deprecated null array offset at line 172 of the published gallery_syndication source with a synthetic video referencing an absent gallery. The lookup stored the returned parent as both key and value. At 500 or more galleries that could make a parent point to itself indefinitely. Only the missing category was reproduced on old code. The correction caches each lookup by the requested gallery, skips missing and root entries and stops at repeated names.

Four disposable offline alpha.31 copies passed two installations and three fixture requests each under PHP-FPM 8.2 through 8.5. Both original TARs matched their alpha.108 digests. The candidate gallery TAR changed only sources_custom/gallery_syndication.php in the payload. Image Syndication stayed at alpha.108. All 61 installed files per copy matched. No new PHP diagnostics, stderr or stack traces. Four clean MariaDB shutdowns, no remaining sockets and four 17-byte CMS error logs.

- Photobucket passed disabled and dummy-configured checks, unauthorised image/video choices, audio exclusion, unsupported extensions and a synthetic serialized response. The existing empty extension filter was observed. No provider login or upload.
- Vimeo and YouTube passed page-link, inactive provider, URL recognition and empty mapping checks. Nested local video metadata, keyword order, missing category fallback and repeated reads passed. A fresh request added 500 private rows to force lazy loading and checked a two-node cycle. Inactive sync and the gallery hook alone left video and transcoding rows unchanged. No cron bridge or NuSearch.
- Provider transport work remains separate in #92 and #94. Legacy YouTube is documented as nonfunctional. No live OAuth, publishing, playback or provider API claims.

## Reproduction

Use the [private isolation procedure](php-w15-early-2026-12-14.md#private-installs), [PHP fixture](probes/syndication-installed.php) as check.php and [driver](probes/syndication-installed.py). Pass the clone directory, version digits, Core checkout and private work directory to the driver. Use synd31-82-z through synd31-84-z and synd31-85-e as naming examples. Supply both alpha.108 archives in signed/, the reviewed source tree in policy/pinned/ and Hub builder output in policy/tars/. Run only with the corrected gallery candidate. Keep responses and clones private.

The 761-path shared comparison showed only 13 known line-ending differences. Newer fixtures passed and seven log windows retained prior counts. Shared alpha.30 and published alpha.108 are unchanged. Include the fix in the next combined Hub publication. Keep #36 open.
