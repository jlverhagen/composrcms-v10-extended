# Shoutr alpha.117 installed and browser acceptance

December 17, 2026. See [package verification](shoutr-alpha35-hub117-2026-12-17.md) and [earlier session tests](shoutr-browser-session-2026-12-17.md).

## Closed shared installation

Confirmed Core alpha.35 and its four changed forum drivers. Verified the signed sources and backed up the seven installed files, chat files, chat tables and addon records. Only shoutbox.js changed from alpha.116. Replaced that file atomically, verified all seven against alpha.117 and compared both database exports and chat files with the backup. The active theme's compiled JavaScript matched the gzip and HTTPS responses. The site remained closed.

## Desktop Chrome with the private PHP 8.2 CNS fixture

Reused the retained alpha.34 browser fixture with all seven Shoutr files checked against the published alpha.117 TAR. The previous fixture login failed, so the isolated setup created a fresh ordinary member with the same room restrictions. The browser used native login and logout on HTTP localhost. A separate fixture session sent the independent message.

- Two same-room blocks initially exposed two empty status nodes during startup. After JavaScript initialization each tab had one atomic status. No duplicate live status was observed for incoming text.
- Keyboard motion opt-in synchronized the two controls within one tab and left the other tab unchanged. Sending from the second form produced one status and one ordinary paragraph in the receiving tab. The independent sender reached both tabs. The receiving draft retained focus.
- Logout redirected to the start page. The second tab received one 401, then no more requests for 35 seconds. One status and one paragraph showed the pause notice. The draft remained editable. After clearing the synthetic draft, reload showed guest controls without message fields.
- The private site returned to closed state. Workers and listener stopped. Restored and verified the original private database, helper, client and caches. The FPM log delta contained only lifecycle notices. Rechecked closure and all seven files on the shared site.

Chrome accessibility snapshots cannot verify audible speech. Keep #204 open for actual assistive technology, external provider sessions and HTTPS cookie behavior. The private browser replay used the retained Core fixture, separate from the shared alpha.35 installation.
