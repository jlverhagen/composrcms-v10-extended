# Deferred avatar cards (#206)

December 17, 2026. This candidate supersedes the inline tooltip design in [the first review](group-avatars-visibility-206.md). The directory selects the username alongside the member ID and avatar URL and passes it to the profile URL builder. The usual member link remains usable without JavaScript. After 180 ms of hover or keyboard focus, the username requests the existing member_tooltip snippet. Escape, blur and mouse departure cancel pending display. The snippet rechecks profile access in the requesting session before invoking the existing member box and topicview hooks. This Core check also affects other callers of that snippet. Deploy the Core guard before distributing the updated addon.

## Evidence

* The revised isolated probe passed 239 cases and 2,851 assertions per runtime on PHP 8.2 through 8.5. Run `php docs/extended/probes/show-group-avatars-isolated.php .` from the Core root.
* Four private alpha.36 copies used separate FastCGI requests, a socket-only database and synthetic accounts. The two card targets in each of five viewer requests per version produced 40 checks. A denied viewer and guest received empty cards. The profile-enabled outsider, group member and administrator received the expected names.
* A new Comcode page using a hidden group produced the expected visible, absent, absent, visible, visible sequence for the group member, guest, outsider, group member and administrator. The cache table went from zero to one matching row and remained at one across the four subsequent requests on each version.
* A Chrome loopback replay used the actual generated directory, compiled CMS scripts, local placeholder images and delayed responses captured from the member snippet hook. Keyboard focus and hover loaded the expected cards. Escape dismissed both, including cancellation before display. Leaving the link dismissed the card. The replay did not exercise the full HTTP snippet dispatcher or a shared authenticated page.

## Independent directory renders

The earlier 303-statement measurement followed smaller renders in the same request. With no earlier card renders, the PHP 8.5 baseline for 200 cards was 1,016 statements for an ordinary viewer and 610 for an administrator. The table below uses the same independent-request method with 205 extra synthetic rows. Counts use the private MariaDB Questions delta less the monitoring statement. Each figure is one observation, excluding subsequent on-demand snippet traffic.

| PHP | Ordinary viewer (ms) | Administrator (ms) | Statements per render |
| --- | ---: | ---: | ---: |
| 8.2 | 10.04 | 8.78 | 4 |
| 8.3 | 9.86 | 9.66 | 4 |
| 8.4 | 9.58 | 10.99 | 4 |
| 8.5 | 11.92 | 9.23 | 4 |

The PHP 8.5 directory response dropped from 407,089 to 101,125 bytes for the ordinary viewer and from 431,900 to 101,125 for the administrator. Each requested card now costs a separate request. Verify full-page integration, signed package installation, touch behavior, remote image policy and multilingual group naming before closing the wider issue.
