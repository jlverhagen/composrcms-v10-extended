# GeSHi and Image Slider installed rendering - December 14 Central

Both published alpha.108 packages passed on disposable offline alpha.31 installations. PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each completed two installs and two rendering requests. The release archives matched the signed catalogue digests. All 264 GeSHi and 13 Image Slider payloads matched Core and the installed files in each copy. No production changes or publication needed.

## GeSHi

The CMS Comcode renderer processed PHP, JavaScript, Python, CSS, HTML, XML, SQL, Bash, C++, C#, YAML, plain text and an unknown language, plus a two-line numbered Python case. Checked highlighted spans for eleven languages, Unicode text, escaped fallback and two numbered lines. The SHA-256 of the fourteen-output hash map was identical for all eight render passes, d8a181802375d554ec254ac9ddd1136c236e21f19221420dce517bd5fda825aa. This extends the [earlier library checks](php-w15-slider-geshi-2026-11-28.json) without claiming every language definition.

## Image Slider

Created an empty private gallery through the CMS. Inserted synthetic MariaDB rows for two validated images, one unvalidated image and one video with a local poster. Used copies of a bundled icon. The installed block queried the gallery and rendered the actual template. Both passes verified default ordering, custom ordering with duplicate and absent IDs, exclusion of unvalidated content, guest mode, default and custom intervals, two transitions followed by an empty one, and a blank transition selection. The three populated variants per pass produced 72 image references overall. All resolved to files with PNG signatures in the corresponding private installation. No video playback, browser animation, media upload or transcoding acceptance.

## Reproduction and preservation

Follow the [private clone procedure](php-w15-early-2026-12-14.md#private-installs) with the [PHP fixture](probes/slider-geshi-installed.php) and [FastCGI driver](probes/slider-geshi-installed.py). Use separate copies named render31-82-b through render31-84-b and render31-85-a. Run the [post-check](probes/slider-geshi-verify.py) with all four clone directories as arguments. Keep all fixtures and results private. No new PHP diagnostics, stack traces or stderr. Four clean database shutdowns, no active sockets and four 17-byte CMS logs.

The shared 761-path comparison retained only the 13 documented line-ending differences. Newer block fixtures passed and the seven shared log windows retained prior counts. Both user and group quotas now read 71,680 MiB, with 39,556 and 39,553 MiB used respectively after testing. The next selection remains 101 addons, 4,689 files, 16 exclusions and one deferral. Keep #36 open and NuSearch held. [Installed syndication checks](php-w15-syndication-2026-12-14.md) covered Photobucket and the corrected gallery lookup offline across PHP 8.2–8.5. Queue the gallery fix for combined Hub publication. [Five installed addon checks](php-w15-social-display-2026-12-14.md) passed 36 final requests including the Sortable Tables blank-line fix. Queue both addon fixes together. [Private generator integration](php-w15-native-profile-2026-12-14.md) passed eight downloads and four parse-only checks. Keep #166 open pending #165 and browser acceptance. Next assess the original Newsletter form with JavaScript disabled (#266).
