# W15 installed usergroups and avatars

December 14 Central. Four disposable Core alpha.31 copies passed 11 FastCGI requests each on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All 44 returned 200 with empty stderr, no new PHP diagnostics or traces, header-only CMS logs and clean database shutdowns. Exclude the preliminary PHP 8.5 pilot. No shared changes.

## Installed workflows

Each copy installed Usergroup Field Match, Usergroup Intersection and Show Group Avatars from Hub alpha.109. The driver checked each digest against the pinned manifest and all six installed files against the TARs. Setup created a real list field, an open group and three synthetic members in the private database. The first member used primary group 5, approved secondary group 7 and a changing secondary group 8. The intersection example targets group 11.

| Read phase | Matches open group by field | Matches intersection | Third member appears in avatars |
| --- | --- | --- | --- |
| absent | No | No | No |
| fieldonly | Yes | No | No |
| matched | Yes | Yes | No |
| crossonly | No | Yes | No |
| partial | No | No | Yes |
| restored and repeat | Yes | Yes | Yes |

Each row used a fresh request. Core membership with implicit groups enabled, hook checks and member lists agreed for the first member. Counts matched list sizes. Disabling implicit groups excluded both derived memberships. The fixture used CMS field writes and group additions, then directly toggled approval flags in private rows.

The avatar block showed the primary member and added the pending secondary member only after approval. It omitted the field-only member throughout, including when the field matched. Group name and ID agreed. Username ordering with limit one retained the primary member. These are rendered URL checks. No image fetch, browser interaction or approval UI.

Keep #206 open for directory policy and performance, #235 for cache and configuration behavior and #237 for intersection configuration and probation. This run covers ordinary other-member lookups across requests. It does not resolve the earlier same-request and probation differences.

## Reproduction

Use the [private W16 copy setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix groups. Keep mail and networking disabled. Use the [fixture](probes/groups-109-installed.php) as site/check.php and the [driver](probes/groups-109-installed.py) in a private output directory with the same four arguments. After shutdown run `python3.11 probes/verify-points-109.py "$W" groups`. Keep raw responses private.
