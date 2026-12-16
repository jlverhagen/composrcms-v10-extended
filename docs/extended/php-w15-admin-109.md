# W15 installed admin workflows - December 15, 2026 Central

Four private Core alpha.31 restores ran PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each passed 12 requests with HTTP 200 including four signed alpha.109 installations and synthetic session setup. Mentorr supplied the members_mentors table for the metadata check and was already counted. All 95 package files per copy matched afterward. The verifier confirmed clean stderr, no new PHP diagnostics or stack traces and private database shutdown.

- Health Check discovered 22 categories, 80 sections and 31 configuration hooks. Empty selections were checked in three contexts. Four read-only sections ran for PCRE, database Unicode, disk and RAM, with results and admin selection forms rendered. This checks PHP behavior only. No remote probes, repairs or notifications ran. Modernization remains under #161.
- Install Profile Generator returned eight TAR attachments. Both exports on each copy had identical member contents. Each contained addon.inf and one hook that passed PHP lint. Parse-only inspection found all six methods, the configured main_news block and the synthetic forum option. No generated code was executed or applied. Shared and browser export acceptance remains pending under #166 after #165.
- Meta Toolkit passed two rounds of metadata grouping, relation mapping, schema text generation, lexical scanning, English string classification and menu checks on each copy. The SQL was never executed. The fixture checked the database snapshot and points balances before and after each round.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `admind`, the [fixture](probes/admin-109-installed.php) and [driver](probes/admin-109-installed.py). The driver copies the [metadata probe](probes/meta-toolkit-installed.php) from the checkout. Use synthetic sites only. Keep all archives, generated code, schema text and outputs private. After shutdown run `python3.11 probes/verify-points-109.py "$W" admin`.

Earlier pilots with a missing fixture directory variable and a root-owned scanner directory are excluded. The final run used four fresh copies. No shared site changes.
