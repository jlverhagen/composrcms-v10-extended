# Core alpha.39 and Hub alpha.136 private acceptance

2026-12-19 Central | #9, #65, #140 and #161

[Core 2026.12.1-alpha.39](https://github.com/jlverhagen/composrcms-v10-extended/actions/runs/50494400130) targets cc1ad99111c25632727f5a743eed9e271ba4c4f6 on release via PR #287. All five downloaded checksums matched the independent build using the workflow's pinned builder. PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 verified 6,266 full files, 6,265 upgrade files and 6,265 integrity entries. Core verification used checksums and archive consistency. The signed catalogues cover Hub addons.

[Hub addons-2026.12.1-alpha.136](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50494441634) targets 5bd6cf55c33ff49da01e4f0aa5c6d8ef4a45fdf5. All 104 checksum entries passed. The 101 mirrored archives matched GitHub byte for byte. All member names and payloads matched the prepublication candidate. File mode differences explain the different TAR hashes. GitHub used 0644 for 4,560 files and 0755 for 127 where the private checkout used 0600 and 0700 respectively.

The released Core verifier accepted the GitHub and mirror pilots and the [published canonical catalogue](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50494972025) on all four PHP versions with the existing Ed25519 key. All 101 URLs and hashes matched each time. The canonical manifest matched the renewed snapshot. Hub main and audit reached 247ed555733b2a4c6a6c538426ecaecf524450a1.

## Installed acceptance

Unserved synthetic #193 copies received the released manual installer payload excluding install.php and the runtime error log. The databases used private sockets without networking. These were CGI replays on installed fixtures, not a fresh interactive installation or a shared upgrade.

- [#9](upgrade-9.md) passed 24 upgrade cases with the synthetic CMS package including rejected closure, dry runs and both extraction stages.
- [#65](search-65.md) passed 6,480 cases across standard, capped and translated queries, 48 role-specific pages and four combined news and member pages.
- [#140](custom-ratings-140.md) passed stock and installed tests on each runtime. Both native installation files matched. No synthetic rating rows remained. Released TAR SHA-256 `191acd3b1986e9356723bd0361ca94fe80b71be0ff65e3e526ac37d7184ef3c3`.
- [#161](health-check-161.md) matched all 72 installed files. Guest denial, administrator discovery, offline reports and six synthetic signed catalogue cases passed per runtime. The probe used the release digest and version in its private copy. An initial private script ownership error was corrected before the successful replay. Released TAR SHA-256 `02d82c5cad7ff6b595d52cd6a9ed21b16b536da466fe7381d834b47f7ad0d902`.

All private database processes shut down. The shared site remained closed and the NuSearch hook held. Shared upgrade and browser acceptance remain separate. Retain the individual limitations including full multilingual controller and other driver testing, actual upgrade from alpha.38, interactive review submission and external provider checks.
