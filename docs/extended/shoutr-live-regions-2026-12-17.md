# Shoutr #204 - one live status per room

December 17, 2026. Private desktop Chrome, Core alpha.34 on PHP 8.2 and the [frame draft candidate](shoutr-frame-drafts-2026-12-17.md). The receiver used the native CNS login form through the restricted loopback adapter. It could access room 1 but not room 2. Two uncached copies of the allowed room appeared. A separate fixture account submitted one message per run.

| Case | Chrome result after delivery |
| --- | --- |
| Before the change | One poll advanced from cursor 8 and the same text appeared in two status nodes. |
| Updated CMS-compiled client | Both blocks displayed the message. The first exposed an atomic status and the second a normal paragraph. The second input kept its draft and focus. |
| First block hidden with display:none by the test adapter | Only the second block exposed an atomic status. It received the live message. |

The client selects a rendered status in each room when polling starts and checks again before updating the text. The other copies stay available for normal reading. This does not deduplicate across separate tabs or documents.

The updated synthetic probe failed against the preceding client because it counted the same three messages twice. All 81 assertions passed with the change, including separate rooms, changed visibility, removed and added copies, single views, duplicate IDs and replay. Private closure was restored, the original private script and caches were put back, and the worker and listener stopped. No PHP diagnostics were recorded.

The Chrome accessibility tree establishes the number of live status nodes. It does not measure spoken output. Test with a real screen reader for speech timing, duplicate speech and changes of visibility during a session. Replay the next signed release separately.
