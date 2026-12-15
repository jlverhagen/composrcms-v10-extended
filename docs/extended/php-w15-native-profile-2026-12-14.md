# Install Profile Generator #166 - private integration, December 14 Central

The [earlier streaming tests](php-w15-profile-stream-2026-12-14.md) substituted fixture services. This pass ran the unmodified installed minimodule against the disposable CMS database, native addon enumeration, Setup Wizard hooks, configuration and Comcode page. The three installed payloads matched Core 0a6a5c7d and the package matched the signed alpha.108 digest.

Each offline alpha.31 clone ran four PHP-FPM requests. PHP 8.2 through 8.5 passed all 16 requests. The four installations produced eight attachment responses and four parse-only checks. Each response contained exactly two regular TAR members. The two runs on each version agreed byte for byte on the members. The generated PHP passed the corresponding PHP syntax check.

The Setup Wizard function extractor read all six methods as source strings. Checks covered the profile title, generator addon, guest zone access setting, main_news block with max 7, and the non-default forum_posts_per_page value 37. The generated install code omitted site_closed. This single exclusion does not establish export safety. No generated code was executed, no profile was applied and no shared data was exported. Keep #166 open for browser and hardened export acceptance after #165.

## Reproduction

Use the [private setup](php-w15-early-2026-12-14.md#private-installs) with the [fixture](probes/native-profile-installed.php) as check.php and the [driver](probes/native-profile-installed.py). Use only disposable fresh sites with synthetic settings. Supply the clone directory, version digits, Core checkout and work directory with the original TAR under signed/. Keep the archives and generated PHP private, outside the web root. The fixture backs up any existing private custom start page before writing test content. The parser refuses direct-call mode.

Final copies were nativeprofile31-85-c and nativeprofile31-82-d through nativeprofile31-84-d. Exclude the earlier pilot and a malformed test wrapper that returned HTTP 500 before installation. Final runs had no new PHP diagnostics or FastCGI stderr, four clean database shutdowns, no remaining sockets and four 17-byte CMS logs. The shared comparison retained the 13 known line-ending differences across 761 paths. Newer fixtures passed and the seven shared log windows retained prior counts.
