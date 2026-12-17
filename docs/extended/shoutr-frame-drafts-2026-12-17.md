# Shoutr #204 - preserve drafts in a frame

Private Chrome replay on December 16-17, 2026, using the [alpha.34 and Hub alpha.116 fixture](shoutr-alpha34-hub116-2026-12-16.md) with PHP 8.2 and two ordinary-member blocks for one allowed room. The loopback wrapper used a same-origin frame, pre-established sessions and a snapshot of the CMS page. The second client submitted real messages to the private handler. The parent had an independent text input.

On the published build, both live arrivals restarted the frame poll at -1 and removed focus from the second message field. A visually confirmed unsent draft disappeared. The parent input survived.

The candidate adds one guard before the frame reload. Any focused or nonempty Shoutr message input in the document prevents that reload. Polling, cursor advancement and status updates still run. There is no stored draft or deferred refresh. A later live batch can refresh an idle frame.

The adapter inserted the guard in the compiled response only. Chrome showed the draft and both live status updates together. The draft survived a second delivery with focus in the parent. The cursor advanced from 6 to 7 to 8. After clearing the field and tabbing out, the next delivery restarted the frame poll at -1. The parent retained its text. Both runs restored closure and stopped their private workers and listener.

The expanded Node probe failed on the old client and passed all 64 assertions on the candidate. Replay the next signed build before counting this as released. Screen reader behavior, other providers and interactive sign-in remain outside this check.
