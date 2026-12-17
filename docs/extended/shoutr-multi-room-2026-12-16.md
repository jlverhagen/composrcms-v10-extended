# Shoutr multi-room acceptance (Core #204)

Tested on December 16, 2026 from 9515a3fb plus this patch. The Hub alpha.112 package predates both the empty-room cursor fix and this change.

Run `node docs/extended/probes/shoutr-client.cjs` from Core. The VM used the CMS AJAX callback selector and synthetic requests, DOM and timers. All 34 assertions passed, including out-of-order responses from independent rooms, duplicate registration during and after a request, transport failure recovery and frame refresh behavior.

Run `php docs/extended/probes/shoutr-isolated.php .` from Core. PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed 145 cases and 2,407 assertions. The installed shout-109 probe was syntax checked and now supplies the room ID used by the real form action.

## Installed check

For each version, use a separate stopped private Core alpha.33 copy with Shoutr installed, the three updated payload files, a fresh template cache, mail disabled and a private socket-only database. The shared site was untouched. Use a synthetic administrator session. Duplicate the non-IM room as a new fixture with a fresh ID. In a single request render uncached side_shoutbox blocks for A, B, B, A with max 5. Check the room action and local script binding on every block and verify there is no top-window call or repeated field ID. Compare non-system chat row counts before and after the request.

| Request | Room A change | Room B change |
| --- | ---: | ---: |
| GET | 0 | 0 |
| POST without a room | 0 | 0 |
| POST to B with posted=1 | 0 | 1 |

All four FPM versions produced those counts with HTTP 200. No PHP log output or remaining private worker sockets or PID files were observed. The direct FPM fixture exercised CMS block rendering and storage. Full page browser interaction, ordinary members, policy choices for effects and signed package replay remain open. Custom templates should pass the room ID as the third argument to sb_chat_check and keep room_id on the form action.
