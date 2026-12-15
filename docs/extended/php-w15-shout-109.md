# Shoutr populated room and polling response

December 14 Central. Core alpha.31 with the signed Hub alpha.109 Shoutr package reproduced a missing author in the server response from shoutbox_script. The installed block supplied MEMBER, but the separate Core handler supplied only USER. The message template reads MEMBER. This is a rendering defect. Neither run emitted PHP diagnostics.

The Core candidate keeps USER for existing custom templates and adds MEMBER. It also passes the room ID and message limit and supplies empty optional cursor and block parameters. The Shoutr template can now render the room number without starting an extra cursor callback. Queue this Core file for consolidated packaging and shared retesting. No Hub payload changes.

| Private series | PHP versions | Requests | Result |
| --- | --- | ---: | --- |
| chatc | 8.2.36, 8.3.37, 8.4.28, 8.5.13 | 36 | Author present in the block and missing in the polling handler |
| chatfix | Same four versions | 36 | Both views include the author and correct room variable |

Each copy installed all seven payloads after a pinned catalogue and TAR digest check. A private fixture session read the empty room and sent one FastCGI POST through the block and another through the polling handler. Checks covered persisted author and text, message order, limits of one and zero and a final read without duplicate writes. All 72 requests returned 200 with empty stderr, clean diagnostic checks, header-only CMS logs and clean shutdowns. Two development pilots are excluded. The first posted within the flood interval. The driver now waits two seconds. The next exposed the missing author.

Use the [private W16 setup](php-w15-points-comments-109.md#reproduction-and-limits), [fixture](probes/shout-109-installed.php) and [driver](probes/shout-109-installed.py) with suffix chatfix and the changed Core sources/chat_shoutbox.php in the copy. The earlier chatc fixture expected the missing author on poll responses and omitted the room script assertion. Check both retained series with `python3.11 probes/verify-points-109.py "$W" shout`.

Keep #204 open. Calling the installed PHP handlers directly does not cover browser polling, iframe behavior, animations, private messages or multiple blocks. No shared messages, deployment, upgrade or publication.
