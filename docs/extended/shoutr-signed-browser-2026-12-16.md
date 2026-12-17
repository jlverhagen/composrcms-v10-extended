# Shoutr #204 - signed member and Chrome replay, 2026-12-16

These checks extend [alpha.114 installation and upgrade acceptance](shoutr-published-2026-12-16.md). Each private copy came from a completed alpha.112 to alpha.114 upgrade on Core alpha.33. The harness compared its TAR and all seven installed files with the published package before starting workers. The database used a private socket with networking disabled. Mail was disabled.

## Ordinary member polling

On PHP 8.2, 8.3, 8.4 and 8.5, a synthetic non-admin could access room 1 and was explicitly denied room 2. The CMS initially remained closed. The test opened only the disposable copy, verified the identity again, and requested the installed site/messages.php handler directly through FastCGI.

All four runs returned the seeded history for room 1 and no messages for room 2. Polling from the latest ID returned no duplicates. A second account sent a unique message through the block. The next response contained that message once with an advancing ID. A repeat returned no new rows. Each run restored closure and confirmed the initial closed response.

## Desktop Chrome on PHP 8.2

A loopback bridge served the CMS-rendered page and assets through SSH. It held the fixture sessions server-side and forwarded bounded polling requests and one same-origin form submission to the private CMS. This exercised the installed JavaScript and actual form controls with a pre-established member session.

- The page requested a denied block followed by two allowed blocks for the same room. Chrome displayed only the two allowed forms, including the retained upgrade message.
- Both motion checkboxes started unchecked. Clicking either synchronized both. Space enabled both, the preference survived navigation and reload in the same tab, and Space on the other control disabled both.
- An independent sender posted a live marker. Both status regions showed its author and text. The polling cursor advanced from 2 to 3.
- Submitting the second form sent the message and CSRF field. The native page returned HTTP 200 and showed the ordinary member's message in both blocks. The member's ordinary row counts changed from [0, 0] to [1, 0] across the two rooms.

The bridge stopped, the private site returned to closed state, and no worker sockets, PID files or nonempty PHP diagnostic logs remained. The shared site was unchanged.

Keep #204 open for residual integration work. The bridge pre-established sessions and restricted requests. These results do not verify an interactive login, invalid-token handling, actual screen-reader announcements, animation quality, or private and system message visibility across providers.
