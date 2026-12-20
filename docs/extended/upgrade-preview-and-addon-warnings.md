# Upgrade preview and optional addon warnings

19 December 2026. Private candidate 62444fc0, tested after extracting Core alpha.40 over a disposable alpha.39 install. No shared deployment or catalogue publication.

## Upgrader

The old step 5 compared the Core version against its stored value. Both displayed 10 during the News 7 to 8 upgrade. It also described this step as only necessary for feature or major upgrades. The preview now separates Core status from module and block versions and names the owning addon when an installed file mapping exists. Inspection reads version rows and literal metadata without invoking addon PHP. The database upgrade button remains available. This is an advisory check of installed modules and blocks. Dynamic declarations, missing source, custom installers outside these registries, inherited methods and external schemas are not guaranteed to be detected. Do not use absence of a warning as proof that every schema is current.

On PHP CGI 8.2–8.5 in separate network namespaces with private database sockets, replay the following checks.

1. Seed News 7 with a mixed entity article in alpha.39. Extract the alpha.40 upgrade archive and overlay the candidate upgrader source and English strings.
2. Open the authenticated browse step. Verify news / module news 7 → 8 is listed and the database still records 7.
3. On the fixture only, change the main_staff_links block version from 3 to 2. Check that both pending components appear, with neither stored version advanced. Restore the block's original version.
4. Run the normal database action. Verify News 8, the decoded café naïve row, four FULLTEXT indexes on the derived table, the cleared preview, preserved configuration and original content, and closed state. All four runs passed.
5. In a separate PHP 8.2 replay, stop before the database action. A request stopped at login did not migrate News. With the fixture closed, an authorized session loading site/index.php?page=news rendered the archive and migrated 7 to 8 with the expected decoded search row. The ordinary path in sources/zones.php depends on reaching the module with version checks enabled. Use the database action during maintenance instead of relying on traffic.

## Warning controls

The signed-in shared Admin Zone timezone search reported missing strings A and E. Its search loop took offset zero of scalar labels from AI Agent Builder and Extended addon repositories. The private test supplied AI_AGENT_BUILDER and its English string alongside the Extended label. The fix accepts scalar labels alongside the existing tuple format.

The shared anonymous login GET showed the OpenID form with no active warning. The OpenID package supplies LOGIN_SCREEN.tpl with optional Facebook lookups. A cold private closed-site login with OpenID present and Facebook support absent reproduced missing facebook_appid and facebook_allow_signups. Both settings now use the optional CONFIG_OPTION argument.

Across PHP CGI 8.2–8.5, the baseline reproduced both warning pairs on each runtime. The candidate cleared both pairs and retained the Admin Zone search results and OpenID form. No provider authentication was attempted. Retest the packaged changes after the next approved Core and Hub releases.
