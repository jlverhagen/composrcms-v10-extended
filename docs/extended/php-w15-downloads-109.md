# W15 installed downloads workflows - December 14, 2026 Central

Four private Core alpha.31 restores ran PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each run verified both signed alpha.109 archive digests against the pinned manifest, installed Downloads Carousel and Downloads Followup Email, and compared all nine installed payloads to the archives after testing.

Each copy handled two installs, a synthetic fixture setup, two guest carousel checks and three follow-up requests. All 32 FastCGI responses returned 200. Stderr was empty, CMS logs retained their starting bytes and the databases stopped cleanly. No new PHP diagnostics or stack traces appeared.

## Carousel and follow-up results

Guest carousel checks before and after the follow-up run covered a populated category, an empty category, an entry without an image and selection of the second of two local images. The separate validation and category visibility review remains open in #145. No file transfer or permission acceptance is claimed.

The fixture seeded the download history directly. Only the follow-up hook ran under test, with notifications disabled and sendmail set to /bin/false.

| Last run | Expected and observed template result |
| --- | --- |
| 26 hours earlier | One item from two hours earlier |
| 72 hours earlier | Two items aged two and 36 hours. The 48-hour cutoff excluded the 54-hour-old entry. |
| Immediate repeat | No template call and no change to the saved run time |

The checks used a synthetic admin recipient, guest history and a missing download ID. Both generated lists matched the expected recipient, counts and titles. The mail queue, digest, download history, charge and gift tables were compared where present and remained unchanged. No email was sent. Shared files, schedules and data stayed untouched.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix downloads, the [PHP fixture](probes/downloads-109-installed.php) and [driver](probes/downloads-109-installed.py). Use fresh isolated copies only. Run python3.11 probes/verify-points-109.py "$W" downloads on retained results.
