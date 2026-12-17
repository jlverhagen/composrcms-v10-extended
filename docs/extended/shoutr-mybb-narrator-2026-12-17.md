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

On four fresh private CMS copies with Shoutr alpha.117 and the candidate Core files, each version passed native login, two-block rendering, posting and polling (200 with the synthetic text), room revocation (empty 403), logout (both persistent cookies removed) and guest polling (401 without the posted text). This checks HTTP behavior. Desktop Chrome draft preservation and poll scheduling with the next packaged Core upgrade remain pending. No shared install or release changed.
