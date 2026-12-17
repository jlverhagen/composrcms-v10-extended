# Shoutr #204 - preserve drafts in a frame

Private Chrome replay on December 16-17, 2026, using the [alpha.34 and Hub alpha.116 fixture](shoutr-alpha34-hub116-2026-12-16.md) with PHP 8.2 and two ordinary-member blocks for one allowed room. The loopback wrapper used a same-origin frame, pre-established sessions and a snapshot of the CMS page. The second client submitted real messages to the private handler. The parent had an independent text input.

On the published build, both live arrivals restarted the frame poll at -1 and removed focus from the second message field. A visually confirmed unsent draft disappeared. The parent input survived.

The candidate adds one guard before the frame reload. Any focused or nonempty Shoutr message input in the document prevents that reload. Polling, cursor advancement and status updates still run. There is no stored draft or deferred refresh. A later live batch can refresh an idle frame.

The adapter inserted the guard in the compiled response only. Chrome showed the draft and both live status updates together. The draft survived a second delivery with focus in the parent. The cursor advanced from 6 to 7 to 8. After clearing the field and tabbing out, the next delivery restarted the frame poll at -1. The parent retained its text. Both runs restored closure and stopped their private workers and listener.

The expanded Node probe failed on the old client and passed all 64 assertions on the candidate. Replay the next signed build before counting this as released. Screen reader behavior, other providers and interactive sign-in remain outside this check.

## December 17 follow-up with native CNS sign-in

Desktop Chrome used the private PHP 8.2 clone, a disposable ordinary CNS account and the native guest login form. The loopback adapter retained the CMS cookies per client and directed the receiver to the test page after the native 302. It did not create a receiver session. The sending account still used a pre-established session. The initial harness loaded only guest assets. After loading the scripts requested by the authenticated page, we repeated login and checked the following.

- Published alpha.116 and the private candidate both returned a successful CNS identity check, access to room 1 and denial for room 2. The page showed the two allowed blocks. Neither login required a shared-site change.
- On alpha.116, Shift-Tab from the second message input reached its labelled motion checkbox. Space toggled both controls together. Tab reached Message, Send and Shake in order. An incoming marker reached both status regions without moving focus. Enter in the second input sent the CSRF field and message. Ordinary row counts by room changed from [0,0] to [1,0]. The response displayed two copies. The next live arrival preserved a focused draft on the full page.
- The private [Hub candidate](https://github.com/jlverhagen/composrcms-v10-extended-hub/commit/360b6c95bdee2bb8e99a7ee6c4ee504db85f30b2) differed from alpha.116 only in shoutbox.js across 4,791 members. All seven installed files matched the candidate. This run used the CMS-recompiled client without response edits. Both frame status regions updated while the second input retained its draft and focus. Enter submitted the preserved text once, changing counts from [1,0] to [2,0]. The parent value survived. A separate idle frame received a live batch at cursor 7 and refreshed itself, retaining the parent input. Native logout returned 302 and the next CMS identity check confirmed guest status.
- No PHP diagnostics appeared. An idle connection delayed shutdown. Closing that fixture connection allowed the adapter to restore private closure and stop both workers. No listener, sockets or PID files remained. Shared Shoutr files still matched alpha.116 and chat data matched the pre-update backup.

The bridge managed the cookie jar and redirect, so browser cookie policy and the normal redirect chain remain unverified. Two matching live regions could cause duplicate spoken announcements. Chrome's accessibility tree cannot establish actual screen-reader behavior. Other providers and a signed release replay remain open.
