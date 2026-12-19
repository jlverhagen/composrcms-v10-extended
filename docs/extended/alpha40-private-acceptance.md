# Core alpha.40 private acceptance

19 December 2026 Central | #60, #108, #289 | Shared upgrade pending

[Core 2026.12.1-alpha.40](https://github.com/jlverhagen/composrcms-v10-extended/releases/tag/2026.12.1-alpha.40) is a test prerelease. [PR #290](https://github.com/jlverhagen/composrcms-v10-extended/pull/290) merged at 84b95574adfee36ba7747039c510a3d99a7ff1b7. The tag targets that commit. The merge tree matched 1f93e7b6 exactly. The previous release branch tree matched the alpha.39 tag. Both jobs in [run 50524553001](https://github.com/jlverhagen/composrcms-v10-extended/actions/runs/50524553001) passed. Hub remained at addons-2026.12.1-alpha.136.

## Distribution

All five downloaded asset hashes matched the published SHA256SUMS and the independent build using builder a7735fe5ecfaa81ffbca7da12e44bce8f4afbee3. Core uses checksum and archive consistency checks. Hub uses signed catalogues.

Changed PHP lint and both package verifications passed on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. The full payload contained 6,266 files. The upgrader and integrity inventory each contained 6,265. The verifier checked the log exception, quick installer offsets, exclusions, CRCs, version and seven enforcement hashes. The packaged verifier accepted both signed pilots and the canonical catalogue against the existing trusted key and 101 retained Hub archives per runtime.

## Installation and upgrade

Each PHP version completed ten installer steps using both the published alpha.40 quick installer and the retained checksum-verified alpha.39 quick installer. PHP-FPM and MariaDB used private sockets. Cold and warm home requests passed. The manual package supplied the separate regression fixtures.

Each stopped alpha.39 installation was cloned. The harness assigned a private URL and temporary master password before taking the comparison baseline. The native upgrader received the actual published CMS archive locally, closed the copy, ran both extraction stages including 63 continuation pages per runtime, performed the database upgrade and cleared caches. All four upgrades preserved configuration bytes, News rows, group page grants and usernames. An existing mixed-entity article migrated to decoded search text without changing the original. The four fresh and four upgraded sites all returned News v8, four FULLTEXT indexes, the alpha.40 authenticated dashboard with Check for Update, and a working front page. CMS logs remained at their initial headers.

## Functional coverage

- [Search](search-60.md) passed plain and multilingual MariaDB probes, original-byte comparisons, add/edit/delete, cached and file-backed pages, editor conversions and native RSS and WordPress tasks. Chrome on a private PHP 8.2 copy saved and reloaded the same article in CKEditor and plain Comcode. The translation form saved an FR string containing a named entity. The derived text decoded it, FR search returned the article and EN returned none. FR used English interface files with synthetic translated content. The empty FR directory initially triggered the expected missing-pack error. The inherited fixture log was byte-identical after testing.
- [#65](search-65.md) passed standard and capped matrices, role pagination and combined results on plain and multilingual copies plus 72 bilingual checks. The legacy SQL-only conversion wrote translation IDs without updating the derived index. The first run missed one result. [Probe fix 63b6d154](https://github.com/jlverhagen/composrcms-v10-extended/commit/63b6d1546885900c3564a0e01a736aa3f2258a3d) rebuilds it once before translated queries. All 2,160 translated cases passed. No packaged code changed.
- [Commandr](commandr-108.md) passed the four CGI boundary and recovery suites. Chrome AJAX restored a scalar after reload. A 6,000-character variable cleared the whole snapshot on the next request. The dashboard remained accessible. No server header settings changed.
- #289 passed all four runtimes using a counted simulated release feed. Current, newer and malformed responses, button order, timestamp, manual refresh after 90 seconds, immediate cache reuse and decoded upgrader URL passed. The installed Health Check hook calls the cache-only API. Direct calls returned recent update information and rejected stale data without increasing the fetch count. Chrome also showed the unavailable state after manual refresh with outbound connections disabled.

The disposable copies were recopied with forced file replacement after a timestamp-based overlay retained an older same-size version stamp. The final results use the published stamp. Browser tests used an isolated loopback server. Package acceptance used MariaDB with MySQLi. The earlier MySQL 8.4 and PDO development matrix was not repeated here. No full rollback, interactive importer upload or shared upgrade was performed.

## Shared upgrade gate

[Recovery procedure](adminzone-catalogue-recovery.md) passed stale, absent, malformed and valid manifests plus a physically absent and changed browser helper on PHP 8.2 through 8.5. The authenticated dashboard stayed available, invalid conditions blocked catalogue GET, POST and internal loads, and restored files allowed access.

The active host prepend already implements recovery. The shared loader, all seven guarded files and host manifest matched alpha.40. No prepend or manifest change is indicated. Preserve keys, configuration, high-water state, whitelist, Data Mappr and custom addons. Recheck hashes after extraction. Retain a matching pre-upgrade database and file backup for rollback, including the existing recovery loader and guard. Follow the News rebuild guidance if migration is interrupted.

Temporary databases and loopback servers stopped. The shared site remained closed with NuSearch held. Leave all three issues open for shared acceptance after the operator upgrades and clears caches.
