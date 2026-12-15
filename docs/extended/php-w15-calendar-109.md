# W15 installed Booking and Calendar from 6am - December 15, 2026 Central

Four isolated Core alpha.31 restores used PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Both alpha.109 TAR digests matched the pinned manifest. All 48 installed files per copy matched the archives after testing.

The final run included two installs, one synthetic admin session, two calendar fixture requests, four ordinary site requests, one reservation and two readbacks per copy. All 48 FastCGI responses returned 200. Stderr was empty, CMS logs retained their initial bytes, and all four databases stopped cleanly. No new PHP diagnostics or stack traces appeared in the accepted run.

## Calendar

The fixture checked hour boundaries, overnight spans, day and week wrappers, and two private unvalidated events. Quiet views started at 6 a.m. The week containing the early event started at 1 a.m. The combined request that created the events and rendered multiple views emitted one extra empty midnight row on its early day view. The event itself spanned 1 to 3 a.m. The separate controller reread started at 1 a.m.

All 16 authenticated site page requests agreed with the earlier #121 results. January 4, 2027 showed 18 hourly rows starting at 6 a.m. January 11 showed 23 starting at 1 a.m. and included the early event. Both results held on refresh. The setup-only difference is recorded separately from ordinary page acceptance. Earlier pilots, including a fixture that incorrectly substituted the member ID for the seven-link count, are excluded from the totals.

## Booking demo

The fixture checked leap-day and year boundaries, disabled availability, two allocation codes, capacity exhaustion and editing exclusions. A two-day reservation for two units with a supplement produced four unpaid rows and a price of 52.00. Two later requests reconstructed the same quantity, rows, price and display after the bookable was disabled again. Its calendar type remained linked.

Calendar reads preceded reservation creation. No booking feed was fetched. Checkout, payments, email delivery and full booking form submission remain outside the demo scope. No shared data changed.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix calendarf, the [PHP fixture](probes/calendar-109-installed.php) and [driver](probes/calendar-109-installed.py). Use fresh isolated copies only. Run python3.11 probes/verify-points-109.py "$W" calendar on retained results.
