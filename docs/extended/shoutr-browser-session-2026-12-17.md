# Shoutr #204 - native browser session and logout

December 17, 2026. Private PHP 8.2, Core alpha.34, [Hub audit candidate](https://github.com/jlverhagen/composrcms-v10-extended-hub/commit/dfff05682941e8c93c59c6ce5fc0c85db28f13d8) and desktop Chrome. See also the [live region checks](shoutr-live-regions-2026-12-17.md).

## Browser-managed receiver

The disposable site had a distinct HTTP localhost origin. The loopback relay restricted routes, forwarded the browser's session headers to private FPM and returned the native CMS Set-Cookie and Location headers. It did not seed the receiver session or select the return page. The independent sender still used a private fixture session.

- Native CNS form login returned 302 to the requested Shoutr page. A second tab opened the plain page URL and shared the member session. Both tabs showed the two permitted blocks. Motion opt-in synchronized within the first tab and stayed off in the other.
- Submitting the second form in the first tab changed ordinary member rows from 2 to 3 in room 1. Room 2 remained empty. Two copies appeared in the sender history. The other tab received one status and one regular paragraph and retained the unsent draft. An independent sender then reached both tabs, with one status per tab.
- Signing out returned 302 to the start page. The other tab's next poll returned 401. Fresh navigation in both tabs showed guest controls without Shoutr inputs.

## Stop polling after access ends

Leaving the second page open reproduced three consecutive 401 responses at the same cursor. The regression probe failed on the previous client because it left a timer scheduled. The candidate checks the completed request, stops only the affected room on 401 or 403 and places a pause notice in its existing views. Normal network failure retries remain enabled. Reloading rechecks access. Copy any unsent draft before reloading.

Chrome ran the CMS-compiled candidate on the same private copy. After normal live delivery, logout in the other tab caused one 401. No further requests occurred for over 30 seconds. One live status and an ordinary paragraph showed the notice. The draft retained focus and remained editable. After clearing the test draft, reload showed guest controls. No PHP diagnostics were observed. Private closure, the prior client and compiled caches were restored and the workers and listener stopped.

All 95 synthetic assertions passed, including 403, transport failure, HTTP 503, cursor preservation and another room continuing to poll. The 403 and transport cases were synthetic. This exercise covers same-origin CNS on HTTP localhost. External providers, production HTTPS cookie attributes, actual assistive speech and a signed release replay remain outside this pass.
