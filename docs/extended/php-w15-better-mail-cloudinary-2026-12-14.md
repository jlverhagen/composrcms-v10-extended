# Better Mail and Cloudinary - December 14 Central

## Cloudinary #90

Owner decision applied. Exclude cloudinary from future Extended catalogues and retain its source. The [CDN hook](../../sources_custom/hooks/systems/cdn_transfer/cloudinary.php) requires a cloud name, key and secret even in test mode. The [upload helper](../../sources_custom/Cloudinary/Cloudinary.php) uses the authenticated upload response URL. No account is available. Installation and the disabled state passed on four private PHP versions. No provider request or live transfer acceptance. The earlier intercepted SDK checks remain historical.

The offline candidate removes only addon_publish and cloudinary from the published alpha.108 membership. All 118 hooks remain accounted for. 102 selected, 4,752 payload files, 15 exclusions and the #129 deferral. All candidate TAR payloads matched source on the PHP 8.5 build. Published alpha.108 remains at 104 and 4,772. Verify both pilot feeds and the canonical feed when the next consolidated release is published. No existing installations or user data removed.

## Better Mail #91

Two reproducible PHP 8.5.13 diagnostics using the published package and strict error handling in an isolated installed CMS:

- The SwiftMailer Base64 encoder called strlen on null at EOF when no remainder was pending. A 15-byte attachment stopped mid-transfer under the strict handler. Initialise and reset the remainder to an empty string.
- The SMTP override passed an unresolved recipient ID to the CNS ban check, resulting in a deprecated null array offset at sources/forum/cns.php line 1859. Mirror the W09 Core fix and check bans only for resolved members.

The candidate TAR differed from alpha.108 in exactly those two payload files. No shared override installed. Package the changes with the next Hub batch. The earlier isolated [SwiftMailer tests](php-w15-better-mail-2026-11-28.json) did not establish these installed paths.

## Replay

Use fresh offline alpha.31 W13 quick-install clones named mail31-82-j through mail31-84-j and mail31-85-i. Follow the [early procedure](php-w15-early-2026-12-14.md#private-installs) with [fixture](probes/better-mail-installed.php) as site/check.php and [driver](probes/better-mail-installed.py) in a private working directory. Keep the published alpha.108 TARs for both IDs in signed. Stage corrected Core under policy/pinned and build better_mail with Hub's offline builder into policy/tars. Start each driver and its matching FPM service together in a fresh network namespace with only loopback up. Use socket-only private MariaDB and disabled sendmail. Never point the fixture at shared data. The receiver binds only 127.0.0.1 port 25252. The synthetic private account's email and ban flag are temporarily changed and restored in the banned case.

All four PHP versions (8.2.36, 8.3.37, 8.4.28, 8.5.13) passed seven FastCGI requests each, 243 payload comparisons per copy and six SMTP transactions per copy. HTML, multipart with attachments and normal-priority nonmember mail each generated a regular and blind copy. Checked recipients, CC/BCC separation, Unicode subjects, Require-Recipient-Valid-Since, message markers and attachment bytes at lengths 0, 15, 8192, 8193 and 8194. Disabled mail and banned recipients produced no SMTP transactions. No external mail, production SMTP authentication, TLS or delivery testing.

Exclude earlier setup attempts with a subject-prefix assumption, receiver timeout and incorrect fixture account assumptions. Retain the original failing runs as diagnostic evidence. All four final copies shut down cleanly, with 17-byte CMS logs and no new PHP diagnostics or traces. The 761-path comparison retained only the 13 known line-ending differences. Newer fixtures passed and shared log windows retained prior counts. Keep #36 open. [Homesite and Free Article Import](php-w15-homesite-articles-2026-12-14.md) records the owner exclusion of composr_homesite and the corrected importer. Next selection has 101 addons, 4,689 payloads, 16 exclusions and one deferral. Next review GeSHi and Image Slider privately.
