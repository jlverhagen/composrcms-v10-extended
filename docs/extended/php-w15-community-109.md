# W15 installed community workflows - December 15, 2026 Central

Four isolated Core alpha.31 restores used PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each driver checked three signed alpha.109 archive digests against the pinned manifest and verified all 40 installed files after the run.

Each copy handled three installs, one setup request, two Trickstr requests, two Jestr checks and one Bantr challenge sequence. All 36 responses returned 200. FastCGI stderr was empty, CMS logs retained their starting bytes and all four databases stopped cleanly. No new PHP diagnostics or stack traces appeared in these runs.

- Bantr used a temporary member table with two synthetic participants and the guest. No challenge appeared with fewer than two eligible participants. With both eligible, the hook created one private topic and respected the daily interval. A wrong answer earned nothing. A correct answer earned the configured reward once, and repeating it produced no second gift or congratulations. The temporary challenge text was restored.
- Jestr tested disabled and group-specific name and text transformations, HTML attributes, entities and Pig Latin using request-local settings. The original username returned after disabling the override.
- Trickstr ignored empty markup and returned the expected reply on first initialization and reuse. The driver checked the write connection, substitution file and installed flag. The first PHP 8.5 pilot supplied a member ID where the hook required a room ID. That pilot is excluded. The completed runs queried an existing non-IM room.

These checks exercised server hooks on private fixtures. They did not test browser chat controls or external notification delivery. No shared data or services changed.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix communityb, the [PHP fixture](probes/community-109-installed.php) and [driver](probes/community-109-installed.py). Fresh disposable copies only. Trickstr initializes Program E tables. Run python3.11 probes/verify-points-109.py "$W" community on retained results.
