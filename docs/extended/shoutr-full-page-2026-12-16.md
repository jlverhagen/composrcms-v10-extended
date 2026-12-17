# Shoutr full-page checks for #204

The candidate uses the [member and motion changes](shoutr-member-motion-2026-12-16.md) and [room isolation](shoutr-multi-room-2026-12-16.md). The isolated PHP probe now asserts the historical per-block post fan-out and extra room query only in baseline mode. Current code must still post to exactly one destination and reuse the authorized room record.

## Installed page

In four private alpha.33 copies with the candidate files, use a synthetic administrator session on the closed site. Create a private Comcode page with uncached side_shoutbox blocks for room 1, room 2 and room 1 again, with the last block limited to three messages. Use the CMS front controller to load the page and collect the rendered form actions and hidden fields. Submit a unique plain-text message to the second form and then the third, separated by more than the configured flood interval.

| PHP | GET and both POSTs | First submission, rows added to rooms 1 and 2 | Second submission, rows added to rooms 1 and 2 | Visible message copies after each POST |
| --- | --- | --- | --- | --- |
| 8.2.36 | 200 / 200 / 200 | 0, 1 | 1, 0 | 1 then 2 |
| 8.3.37 | 200 / 200 / 200 | 0, 1 | 1, 0 | 1 then 2 |
| 8.4.28 | 200 / 200 / 200 | 0, 1 | 1, 0 | 1 then 2 |
| 8.5.13 | 200 / 200 / 200 | 0, 1 | 1, 0 | 1 then 2 |

The GET returned three motion controls and three polling registrations. Count visible messages inside shoutbox blockquotes. A raw source search also matches a copy outside those elements. A preliminary fixture permission error on PHP 8.2 was corrected by assigning the new Comcode files to the private CMS account. All workers stopped after the test.

These were FastCGI requests to index.php. Actual browser execution of the full page, ordinary-member polling and signed Hub replay remain separate checks. No shared data or settings changed.
