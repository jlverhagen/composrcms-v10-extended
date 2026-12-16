# Related Members profile visibility and caching

## Decision

The Related Members candidate passed the W15 PHP checks on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Keep #81 open for replacement package verification and performance with large groups. The shared installation, its retained fixtures and the published package were unchanged.

## Reproduction and correction

In a PHP 8.2 pilot on a fresh Core alpha.31 copy, the signed Hub alpha.109 addon still showed the former peer immediately after the peer changed groups. The first failed assertion was step 6. This reproduces the stale result. The pilot did not establish a privacy failure on a live site.

The corrected CNS hook uses the About tab's visibility rules for the viewed member and each potential peer. It passes only matching visible IDs to the member block and disables that block's shared output cache for this tab. Empty selections explicitly request no results. This adds work per matching peer. The test used a short text field and small synthetic groups. Other field storage types, multilingual content, non-CNS forums and large-group performance remain outside the result.

## Final run

Each disposable installation made 52 requests. The four copies produced 208 HTTP 200 responses with empty stderr, clean PHP logs and clean database shutdown. Pilots are excluded.

| Requests per runtime | Scope |
| ---: | --- |
| 2 | Verify all three installed files against the pinned package, substitute the candidate hook, and set up synthetic members |
| 45 | Change values and permissions, check direct and deferred tabs and invoke the profile snippet under synthetic viewer IDs |
| 5 | Call the actual profile tab AJAX endpoint with the private administrator session before and after changes |

The test covered repeated reads, matching and unrelated values, changes and removals on both sides, immediate results without a purge, and a repeat after explicit block invalidation. It exercised the guest, owner, matching peer, other member and administrator. Member-specific restrictions, friend-only access, a group grant and revocation followed the expected visibility. The endpoint checks did not execute browser JavaScript or sign in interactively as each role.

Use [the isolated restore setup](php-w15-points-comments-109.md#reproduction-and-limits) and run `sh related-109-fixture.sh NEW_PRIVATE_DIRECTORY` from the probes directory. Use suffix `rel5`, the signed Related Members archive, and the audit checkout. The generator reuses the seed fixture's isolation checks and driver. Verify after shutdown with `python3.11 verify-points-109.py "$W" related`. The tested hook SHA-256 is `3a138eb867711ad59629faaee9509e74f400e1be5a2ba8cd2c7298c0434577df`.
