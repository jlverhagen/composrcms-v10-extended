# Shared acceptance for Top Posters and Related Members

December 17, 2026 | Core issues [#80](https://github.com/jlverhagen/composrcms-v10-extended/issues/80) and [#81](https://github.com/jlverhagen/composrcms-v10-extended/issues/81)

The closed test site was replayed under an authenticated administrator session using the existing fixtures. The two installed PHP files that differed from Hub alpha.117 were byte-identical to their alpha.111 payloads. Both original files were backed up outside the web root and verified. Only these files changed, with their ownership and mode preserved.

| File | Source archive SHA-256 |
| --- | --- |
| `sources_custom/miniblocks/main_best_posters.php` | `5c705f293211bb232bf58fae88b212538df92e70578cc6ec1919945e5e0843f5` |
| `sources_custom/hooks/systems/profiles_tabs/related.php` | `a0362052799f9067ed6d234a0015e9f0bc34a4dea1acc6d7038d41d3659d3601` |

Both archive hashes matched the Hub catalogue. After replay, all five installed payloads matched their alpha.117 archives, including the Related Members language file. The two replacements also matched Core source. No staged TAR was installed.

## Top Posters

The existing max-10 page went from four data rows before the update to two after it. The first member averaged 101 letters over two posts and the second averaged 57 letters over one post. The max-1 page returned only the first member. Both pages repeated those results on reload. A read-only aggregate of validated forum posts in validated topics, excluding guests and individually addressed posts, agreed with the administrator's results. This aggregate does not establish restricted-viewer behavior.

## Related Members

The retained grouping field had two populated rows with one distinct value. Opening the Related tab on each profile returned exactly the other profile and excluded the current profile. Both tabs repeated the same result after a fresh page load. No field values, friendships or permissions were changed.

## Scope and remaining work

Nine monitored web server, PHP, FPM and CMS log files retained their sizes and inodes across the replay. The site remained closed. No PHP version switch or fresh four-version shared test was performed. Earlier [private signed-package acceptance](https://github.com/jlverhagen/composrcms-v10-extended-hub/pull/123#issuecomment-7788763482) covers additional permission and mutation cases.

Keep the two test pages, both registrations, both staged archives, the temporary field and its two values pending fixture disposition. The staged archives are older than the installed payloads and should not be used for reinstallation. No release was published.
