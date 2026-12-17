# Shoutr external forum and accessibility acceptance, 2026-12-17

## MyBB database integration

Used the MyBB 1.8.39 [upstream schema](https://github.com/mybb/mybb/blob/mybb_1839/install/resources/mysql_db_tables.php) for users, usergroups, banned members, themes and smilies. Each private CMS copy used an isolated MariaDB socket with networking disabled, the MyBB table prefix and disposable accounts. No external site credentials or real forum members were used.

The final run loaded the MyBB adapter during Core startup. PHP 8.2, 8.3, 8.4 and 8.5 each passed 23 assertions (92 total).

- Checked driver selection, lookup by username, display name, synthetic password and cookie authentication, member and guest recognition, a permanent ban and rejection of that account.
- Checked primary and secondary membership, non-admin status, allowing a secondary group and denying another, and the missing-member fallback.
- Stored public, direct and deleted-author messages. Checked history, the sender name and deleted-author handling for the recipient, another member and the sender. The direct message appeared for the recipient and sender only.

The test called the driver and selected each viewer in the private CMS process. It covered the database-backed adapter and history path. A separate running MyBB web application, browser single sign-on, other providers and SMF name changes (#280) remain outside this result.

## Windows Narrator with Chrome

The private page contained two same-room blocks with the published alpha.117 client and the Core denial fix. The first pass was inconclusive. On repeat Chrome exposed one live status and one regular paragraph per update. The listener reported neither the incoming message nor the pause notice was spoken automatically. Keep #204 open.

For a diagnostic repeat, the private relay added explicit aria-live="polite" to the first Shoutr status and provided two independent controls. A button scheduled the polite text "Blue sky", an independent room message "Green river", removal of room access, and a final "Test complete" alert. Chrome showed the first three updates. The server returned 403 with an empty body after revocation and the page reloaded without either message form. The final alert could not be verified from the browser snapshot. The additional markup was temporary. No change was deployed.

For future runs, leave Chrome in the foreground, activate the control once, keep focus stationary and record each phrase heard automatically and its count. Distinguish speech from focus navigation. A single status in the accessibility tree is insufficient to establish speech.
