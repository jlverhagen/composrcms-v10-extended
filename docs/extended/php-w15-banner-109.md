# W15 installed banner workflows - December 14, 2026 Central

Charity Banners and Banner Click Points passed the bounded PHP checks on four isolated Core alpha.31 restores with PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. The two signed alpha.109 archive digests matched the pinned manifest. All 26 installed files matched the archives after testing on each copy.

Each copy ran two installs, a synthetic member and campaign setup, an initial view, two requests to banner.php and a separate verification after each click. The driver maintained the member session and checked the local destination without following it. The 32 requests returned 24 successful 200 responses and eight expected 302 redirects. FastCGI stderr was empty, CMS logs retained their initial bytes, all databases stopped cleanly and no new PHP diagnostics or stack traces appeared.

## Existing functional issues

- #259 remains open. Both clicks logged the guest ID. The authenticated synthetic member gained one point and one gift per click. The campaign recorded one hit and its remaining allowance went from 20 to 19 and stayed there. This confirms the prior observation through the actual endpoint across separate requests. The assertions record current behavior pending a policy decision.
- #262 remains open. Of 17 seeded rows, only the lowercase gnu.gif reference lacked a corresponding file. The package contains GNU.gif. All 17 GIFs decoded through GD. On each of three views per copy, the block rendered ten combinations of layout and limit using three local synthetic banners. The checks covered counts, title escaping and height. They leave #123 separate.

No shared data, external advertising destinations or real member balances were involved. No release or product change was made.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix banner, the [PHP fixture](probes/banner-109-installed.php) and [driver](probes/banner-109-installed.py). Use only fresh isolated copies. Run python3.11 probes/verify-points-109.py "$W" banner on retained results.
