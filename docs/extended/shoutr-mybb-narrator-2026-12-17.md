# Shoutr external forum and accessibility acceptance, 2026-12-17

## MyBB database integration

Used the MyBB 1.8.39 [upstream schema](https://github.com/mybb/mybb/blob/mybb_1839/install/resources/mysql_db_tables.php) for users, usergroups, banned members, themes and smilies. Each private CMS copy used an isolated MariaDB socket with networking disabled, the MyBB table prefix and disposable accounts. No external site credentials or real forum members were used.

The final run loaded the MyBB adapter during Core startup. PHP 8.2, 8.3, 8.4 and 8.5 each passed 23 assertions (92 total).

- Checked driver selection, lookup by username, display name, synthetic password and cookie authentication, member and guest recognition, a permanent ban and rejection of that account.
- Checked primary and secondary membership, non-admin status, allowing a secondary group and denying another, and the missing-member fallback.
- Stored public, direct and deleted-author messages. Checked history, the sender name and deleted-author handling for the recipient, another member and the sender. The direct message appeared for the recipient and sender only.

The test called the driver and selected each viewer in the private CMS process. It covered the database-backed adapter and history path. A separate running MyBB web application, browser single sign-on, other providers and SMF name changes (#280) remain outside this result.

## Windows Narrator with Chrome

The private page contained two same-room blocks with the published alpha.117 client and the Core denial fix. The first pass was inconclusive. On repeat Chrome exposed one live status and one regular paragraph per update. The listener reported neither the incoming message nor the pause notice was spoken automatically.

For a diagnostic repeat, the private relay added explicit aria-live="polite" to the first Shoutr status and provided two independent controls. A button scheduled the polite text "Blue sky", an independent room message "Green river", removal of room access, and a final "Test complete" alert. Chrome showed the first three updates. The server returned 403 with an empty body after revocation and the page reloaded without either message form. The final alert could not be verified from the browser snapshot. The additional markup was temporary. No change was deployed.

The listener described sequential selection, menu items and position information during the diagnostic run. That speech could be focus navigation. No automatic phrase counts could be established for that run.

## Private page rendering and repeat

The relay rejected seven requests to Composr's /data/sheet.php endpoint. Allowing the page's stylesheet requests restored the theme, including the 980 px header and separate content column. The relay also allowed advertise_here.png. The rotating donate.png banner and unrelated notifications endpoint were still unavailable. These limitations apply to the private harness.

Repeated with the published Shoutr status markup and separate test controls. The server accepted the synthetic message and the poll cursor advanced from 14 to 16. Chrome showed "Blue sky" and exposed the pause notice as one status and one ordinary paragraph. After the empty HTTP 403 a fresh page request returned neither form. The denial handler stops polling and returns. The cause of the subsequent navigation is unknown. The final alert was not verified. Automatic speech counts remain unconfirmed. Both private copies were stopped and removed. The shared installation was unchanged.

## Acceptance decision, December 17

The maintainer excluded spoken screen-reader testing from release acceptance. The earlier speech observations remain inconclusive. Retain existing live regions, keyboard controls and reduced-motion behavior. No further Narrator run is planned.

On audit revision def61d27, PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed 182 isolated cases (3,028 assertions), the chat history and simulated forum driver probes, and 48 synthetic CGI cookie checks. The local Node client replay passed 95 assertions. See [installed alpha.117 acceptance](shoutr-installed117-browser-2026-12-17.md) for the two-tab Chrome checks. SMF name handling remains separate in [#280](https://github.com/jlverhagen/composrcms-v10-extended/issues/280).

Keep #204 open for the next consolidated Core prerelease. The [alpha.35 build](shoutr-alpha35-hub117-2026-12-17.md) predates the [cookie fix](https://github.com/jlverhagen/composrcms-v10-extended/commit/c7a525709a3dd86e45be8d7ecfa3b3c6d575d5b1) and [revoked-room response](https://github.com/jlverhagen/composrcms-v10-extended/commit/5bfb2ea0b3defdee2a69089b6d3d421045e67d1a). Verify both from the packaged upgrade on private copies. Exercise HTTPS browser login, posting and logout, then revoke access during an active session and check for one empty 403, stopped polling for that room and an intact draft. CGI header checks alone cannot establish browser cookie behavior. No new Shoutr payload is required for these Core changes.

## Private HTTPS replay before packaging

Tested native CNS remember-me login against a certificate-verified loopback HTTPS relay with a Python cookie jar. The client supplied the same CSRF field as the CMS JavaScript. The initial cookie probe called the writer with explicit flags and missed two CNS calls that omitted them. The signed-in session was secure, but both persistent cookies lacked Secure, HttpOnly and SameSite. Logout removed the ID and left the hash cookie. Polling after logout still returned 401.

The corrected driver requests protected cookies and CNS logout expires a separate hash cookie. The updated CGI probe exercises the driver method and checks logout with separate and shared cookie names. PHP 8.2 through 8.5 each passed 48 cookie checks and both logout cases.

On four fresh private CMS copies with Shoutr alpha.117 and the candidate Core files, each version passed native login, two-block rendering, posting and polling (200 with the synthetic text), room revocation (empty 403), logout (both persistent cookies removed) and guest polling (401 without the posted text). This checks HTTP behavior. The private Chrome follow-up is below. No shared install or release changed.

## Private alpha.36 package and Chrome replay

Built the unpublished 2026.12.1-alpha.36 candidate from 8dfa15b8236aefaaf0165011a9f0dd99cb299e75. Verified installer packages and applied the CMS upgrader to separate alpha.35 copies on PHP 8.2, 8.3, 8.4 and 8.5. The installed cookie, logout, history and provider probes passed on each. Both upgrade archives contained 6,265 files. Only chat.php, forum/cns.php, users_active_actions.php, users_inactive_occasionals.php, the generated version and the integrity manifest differed. Candidate upgrader SHA-256 was `ce7065010b23459e0a949c338aefe8db3894271d6ff5d0f735e0718a888a1a32`.

Desktop Chrome used a separate private PHP 8.2 fixture over HTTP loopback with the six changed archive members and signed Shoutr alpha.117. The relay accepted the synthetic login with Remember me and blocked repeat submissions. The signed-in page contained two blocks per tab. Submitting from the second form reached the receiving tab. A separate sender then reached both tabs. Each showed one live status and one ordinary paragraph. Revoking room access paused both tabs. The second field retained the unsent draft and focus and accepted another keystroke.

The relay recorded two empty 403 responses across the two tabs and no further room polls in 35 seconds. A reload of the POST page hit the relay's duplicate submission guard. A fresh GET showed neither message field. Logout redirected to the start page and the other tab showed guest login controls on a fresh GET. The relay excluded unrelated notifications. The private workers stopped and the copies were retired.

The HTTPS client replay and desktop HTTP Chrome run were separate. A combined HTTPS browser test on the released package is still outstanding. Keep #204 open for the consolidated release check. No shared changes or publication.

## Core alpha.36 publication

[PR #283](https://github.com/jlverhagen/composrcms-v10-extended/pull/283) merged to release as 88dcfd64ca0f9814b762dd91238abf500e6ef95d. Its tree matched the reviewed audit head b44f8c6f. [Workflow 50189753428](https://github.com/jlverhagen/composrcms-v10-extended/actions/runs/50189753428) built and published [2026.12.1-alpha.36](https://github.com/jlverhagen/composrcms-v10-extended/releases/tag/2026.12.1-alpha.36) as a prerelease. Verified the tag, all six GitHub assets and all six mirror copies against the private build. The initial mirror 404 resolved after running the existing mirror service.

The downloaded Core upgrader passed private alpha.35 extraction on PHP 8.2, 8.3, 8.4 and 8.5. All four changed runtime files matched the reviewed sources on each copy. The installed cookie probe passed 48 checks and both logout cases per runtime. All four disposable restores were retired. The shared CMS was left closed and unchanged. Hub alpha.117 remains the Shoutr package.

## Published alpha.36 HTTPS browser acceptance

Desktop Chrome used the tunneled HTTPS relay on a private PHP 8.2 CNS fixture with the six changed files from the verified public alpha.36 upgrader and signed Shoutr alpha.117. The maintainer confirmed the short-lived certificate fingerprint. The relay logged browser TLS trust alerts during testing. This exercise covers application behavior on the private origin. Public certificate trust and persistence across a Chrome restart were outside scope.

- The first Remember me POST reached the CMS. The relay rejected a repeat submission with 403. A direct HTTPS GET in a new tab confirmed the original sign-in was active. Both tabs showed two message forms for the same room.
- Sending from the second form delivered the post to the receiving tab. A separate sender's update appeared as one status and one ordinary paragraph per tab. The focused second input retained the unsent draft.
- Removing room access produced two empty 403 responses in total across both tabs. Both displayed the pause notice. The request count stayed unchanged for another 35 seconds. The draft kept focus and accepted a further keystroke.
- A fresh GET showed no posting fields. Logout redirected to the start page and a new GET in the other tab returned guest login controls.
- No PHP errors were logged. The private database was restored, the workers and listener stopped, and the disposable site, certificate and key were removed. The shared installation remained closed and unchanged.

This completes the planned HTTPS browser checks for #204. The SMF identity follow-up remains separate in #280.
