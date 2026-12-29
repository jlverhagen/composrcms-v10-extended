# Core #225 | Offline X feed contract

This CLI-only probe is outside addon registration. It has no provider transport, credentials, CMS cache, browser script, renderer or installation step. Do not package it as an addon. The exclusion in #226, historical Twitter block, shared twitter_support (#87), existing configuration and alpha.26 archives remain unchanged.

## Reproduce

From the repository root run `php -n -d allow_url_fopen=0 -d disable_functions=mail docs/extended/probes/x-feed-225/test.php`. Run in a private network namespace with no CMS database or secrets. Warnings fail the test.

Private run at 991dbb1df641a285ee571a881efe3f2d4e3e5267 used synthetic JSON as an unprivileged user with networking isolated.

| PHP | Checks passed |
| --- | ---: |
| 8.2.37 | 57 |
| 8.3.38 | 57 |
| 8.4.29 | 57 |
| 8.5.14 | 57 |

## Candidate policy

- Disabled returns no plan. Proposed administrator-only named sources select a numeric public account ID or a fixed recent query. Use [application-only OAuth 2.0](https://docs.x.com/fundamentals/authentication/guides/v2-authentication-mapping) for read-only access. Store the bearer token outside pages, examples, templates, exports and cache keys. Treat the complete request URL as private because it contains query text.
- One page of ten for [user posts](https://docs.x.com/x-api/users/get-posts) or [recent search](https://docs.x.com/x-api/posts/search-posts-recent), retain at most 1–10. No pagination or automatic backfill. The query cap of 512 bytes is a local conservative limit. Query syntax, tier and entitlement remain unverified.
- The caller must supply a site-specific opaque generation that changes on account, settings or token replacement. Include source, limit, template and language in cache identity. Actual storage, generation rotation, template invalidation and cross-site isolation still require CMS tests.
- Reject partial errors, malformed envelopes and count mismatches. Ignore ambiguous or protected authors, missing public or sensitivity flags, referenced posts, numeric JSON IDs and incomplete rows. Bind each post to its own expanded user. Require the configured author on timelines. Preserve text as untrusted data. Accept UTC Z timestamps at second resolution including the current second. Skip missing, malformed and future seconds. Never carry labels between rows.
- Emit only local reason codes. Before enabling transport, implement localized errors, protected settings, verified HTTPS without redirects, bounded reads, timeouts, shared refresh locking, rate reset handling and [spending controls](https://docs.x.com/x-api/getting-started/pricing). Do not retry on reader requests. Suspend refresh on access or billing errors. No live calls without separate authorization.

## Migration and acceptance gates

Keep existing calls and historical settings intact. Inventory references privately without copying inline credentials to logs. Offer a separate replacement block with an administrator-approved source name. Resolve each screen name to a confirmed numeric account, review queries and custom templates manually, and never infer a fallback account. Preview on a disposable copy, change only explicitly selected calls after approval and retain original content for rollback. Never silently reuse legacy keys.

The rows are intermediate fixtures only. Before display, implement the [X display requirements](https://docs.x.com/developer-terms/display-requirements), including linked profile image, name, handle and timestamp, branding, actions and full text. Review media, long posts, edits, removals, protected content and privacy before serving cached data. Validate entity ranges and HTTPS targets, escape all provider text in context, and test Unicode, overlapping entities, RTL, accessibility and third-party requests. No widget or image requests are made here.

Separate acceptance is required for CMS startup, actual block parameters and cache lifecycle, Tempcode, PHP-FPM, authenticated and guest browsers, install/upgrade/removal and rollback. A separately authorized live test should use a budgeted app and public test account, verify both modes and access limits, and retain redacted evidence only. Synthetic responses do not establish provider acceptance or resolve #87.
