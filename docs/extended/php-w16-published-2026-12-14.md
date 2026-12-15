# W16 published package acceptance - December 14 Central

[Core alpha.31](https://github.com/jlverhagen/composrcms-v10-extended/releases/tag/2026.12.1-alpha.31) and [Hub alpha.109](https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/tag/addons-2026.12.1-alpha.109) passed W16 on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. These are prereleases. The closed shared installation remains on alpha.30 with the approved review fix. W15 and the final installed inventory remain separate under #36.

## Core

[PR #276](https://github.com/jlverhagen/composrcms-v10-extended/pull/276) produced release and tag a596b3cd828b84804aa5f8706d5853b2ed0c2bee. Its tree matched audit 6188254499ead00cf14a7a28d9cc25d6eb518b68. Only documentation changed after the [offline build](php-w16-offline-2026-12-14.md) at 070461be. [Run 49440779470](https://github.com/jlverhagen/composrcms-v10-extended/actions/runs/49440779470) passed both jobs.

Downloaded all six assets from GitHub and again from the [mirror](https://composr.duckdns.org/extended-mirror/github-releases.html). Both sets matched the frozen files byte for byte, including [SHA256SUMS](php-w16-070461be.sha256) with digest f75eb969e869a46d24bca17501a1a87c86a02a2568b2c1ad395e30d9e1dd1ba8. The eight fresh installations and four restored upgrades therefore tested the exact published binaries. No PHP diagnostics in those runs. The published upgrader contains sources/addons2.php with SHA-256 ab59aa94429f45a9ead65b8fdc56575d49cfba61f2b78e6fa6f1de3e8e22372f, matching [authenticated #274 acceptance](php-alpha30-acceptance-2026-12-14.md).

## Hub

[Run 49440622029](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/49440622029) passed all four matrix jobs and publication. Tag 60654b455f592624964a41030970ec11eda9968c built from the reviewed addon pin 0a6a5c7d34ea62aadc9ba8e8247d53734c8c2d5a. The only subsequent non-documentation Core change was sources/upgrade.php, outside the addon payloads. Downloaded all 105 assets and checked names, sizes, GitHub digests and the [104-entry checksum file](php-w16-alpha109.sha256), SHA-256 bdfc449c32d9cbb46a77a289170072f452053ff9da28f2bd81865b1c3d1e2ba3.

The published TAR hashes differ from the private build. Comparing all 4,790 entries after normalizing only mode, UID/GID, mtime and TAR header checksums yielded byte-identical archives. JSON differences were the Core pin, issuance and expiry times and resulting TAR hashes. The [stock reader](probes/w16-addon-reader.php) ran on the actual public archives on every runtime and matched all 101 identities, registries and 4,689 payloads to Core. All 118 registry decisions stand, with 16 exclusions and #129 deferred. #152 remains selected. No indexer ran.

## Signed catalogues

The earlier timer failure rejected the prior selection under the new exclusion rules. After publication, the locked renewal service succeeded with the updated selection and verified every advertised package before approval. Both public pilot pairs matched their local approved snapshots. [Canonical run 49441380651](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/49441380651) passed validation and published [120fdeff](https://github.com/jlverhagen/composrcms-v10-extended-hub/commit/120fdefffdd36eb8e8fba8bd207acca5f89cd43f) on main and audit. Only the manifest and detached signature changed. Public raw GitHub bytes matched the checkout and the signed mirror envelope.

| Source | Entries | Manifest SHA-256 at publication |
| --- | ---: | --- |
| extended-github-pilot | 101 | 787fb9ef0e2c36acf69cb84c8d0d8644bb74b4ded54620bf9042c3a9ffea59df |
| extended-mirror-pilot | 101 | dd7a3b9b56fb02a77caa38ea492b1974848de231bfae308ff1b2c813da75b797 |
| extended-hub | 101 | 3324479ba4aec40f133d4e8b0f4689674f9584d8a8229b778b116c8324280e4f |

For reproduction, check both release directories with sha256sum -c SHA256SUMS. Put the Hub downloads under hub in a private directory. For each pilot fetch catalogue.json and catalogue.sig.json under https://composr.duckdns.org/extended-mirror/addons/reviewed/addons-2026.12.1-alpha.109/SOURCE-DIGEST/ into a directory named for that source. For extended-hub use the canonical hub/manifests/addons.json and addons.sig.json renamed to the same local filenames. Append one newline to each manifest copy as changed.json. Run [the PHP probe](probes/w16-published-feeds.php) with the Core root and private directory as arguments. Use renewed signed pairs after expiry.

All 12 native loads verified the existing key, source, release URLs and package digests. All 48 altered-byte, disallowed-key, wrong-source and expiration-boundary controls failed closed. No PHP diagnostics. The release catalogue.json remains unsigned input only.

## Recovery and scope

Revalidated the prior Core alpha.30 sums and 104 cached Hub alpha.108 TAR hashes. The four verified alpha.30 restores and old signed evidence remain available. Preserve the high-water records. Recovery does not authorize replaying stale signatures. Protect all 33 pending uploads before further shared testing. No shared upgrade, addon removal or trust change occurred.
