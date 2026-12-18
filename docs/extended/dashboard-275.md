# Admin Dashboard request review (#275)

December 17, 2026

The original PHP 8.2 control reproduced attempts to reach UptimeRobot, the legacy contribution page, Alexa with the synthetic site URL and the UK PHP manual host. These were observations in a network-isolated worker. They establish no successful transfer.

## Changes

* Skip Comcode broken-link probes while rendering the Admin Zone start page. Links still render, and the checker remains enabled on other pages according to site configuration. The old PHP manual destination came from the PHP-info menu description. English help now links to the HTTPS manual.
* Stop seeding the old contribution prompt and Facebook iframe on new installs. An existing exact stock Facebook task renders as plain text without rewriting its stored content or completion state. Existing administrator tasks and custom embeds are outside this replacement.
* Keep the watchlist as an editable list with manual site and HTTPS archive links. Remove the automatic Alexa request and its columns. A bare URL uses the URL as the label instead of requesting remote metadata. Existing entries stay in place. Visiting an archive link intentionally shares its target with the archive service.
* Leave the Extended release client, endpoint, and upgrade workflow unchanged.

## Private replay

The W04 alpha.30 installer matrix was repeated with the five candidate files overlaid after installation. This exercises previously stored stock tasks. Four CLI runs also exercised fresh seed creation, unchanged watchlist reads, and manual label and URL saves. The shared site did not receive this patch.

| Scenario | PHP versions | Dashboard views | Release requests per site | Expected result |
| --- | --- | ---: | ---: | --- |
| Current | 8.2–8.5 | 8 | 1 | No newer release |
| Newer | 8.2–8.5 | 8 | 1 | Correct synthetic release and upgrader links |
| Offline | 8.2–8.5 | 8 | 2 | Check unavailable, no upgrade button |

All 48 dashboard, Action logs and Addons requests returned HTTP 200. The 24 dashboard views included the user-initiated UptimeRobot and archive links and the updated documentation destination. The only external destination seen by the instrumented PHP helper was the configured GitHub release endpoint. Relative logo paths were recorded separately. The HTML parser checked resource and form destinations. The worker logs, standard error streams, original transport restoration and shutdown checks passed. This covers standard server-side HTTP and the inspected markup. It is not a complete browser network trace or a live GitHub connectivity test.

## Reproduction

Run `php docs/extended/probes/dashboard-275-unit.php .` for the CLI controls. For integration, follow [the W04 isolation and installer setup](php-w04-2026-12-14.md) using fresh empty directories and databases with no network. Substitute [the new driver](probes/dashboard-275.py) for the W04 driver and add an eighth argument pointing to the candidate Core root. Supply the same W04 ticket correction and Core baseline. Use the quick installer for current and offline, and manual extraction for newer. Use directory suffixes `w04-275-current`, `w04-275-newer` and `w04-275-offline`, except the initial PHP 8.2 current pilot uses `w04-275fix`. Store logs as V-CASE.log and w04-275fix.log for the pilot. Append the result directory basename and DONE after successful completion as in W04. Run `python3.11 docs/extended/probes/dashboard-275-verify.py WORKSPACE BASELINE_CORE LOG_DIRECTORY`. Keep raw output and session data private.
