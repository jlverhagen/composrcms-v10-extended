# W15 newsletter membership and simplified mail

December 14 Central. Four private W16 Core alpha.31 copies used the published Hub alpha.109 packages. The driver checked the pinned catalogue, three TAR digests and 234 installed files per runtime. Better Mail already had direct coverage. Newsletter No Members and Simplified Emails add two distinct replays.

PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed ten FastCGI requests. All 40 returned 200 with empty stderr, no new PHP diagnostics or traces, header-only CMS logs and clean database shutdowns. Eight messages were accepted on loopback only.

## Subscription changes

Each fresh database started with no subscribers or subscriptions. Five synthetic addresses joined one list via basic_newsletter_join and received a second subscription at a different level through the fixture. The installed newsletter_no_members hook ran directly. No general scheduler or indexer ran.

| Phase | Remaining links | Subscriber records |
| --- | ---: | ---: |
| Setup | 10 | 5 |
| Daily and repeat | 8 | 5 |
| Backlog and repeat | 6 | 5 |

The daily pass removed both subscriptions for a recently joined, confirmed member. Catch-up also removed both for a member who joined two days earlier. An unconfirmed member, an unvalidated member and a subscriber without a member account retained both original subscriptions. Each check compared the full expected link rows and a digest of every subscriber column. No mail reached the receiver during these phases. The opt-in policy and catch-up design in #182 remain open.

## Mail checks

The CMS mail wrapper used Better Mail with the Simplified Emails templates. The receiver checked the Unicode subject, HTML wrapper and plain-text bold markers. A sixth synthetic signup requested confirmation. Both MIME alternatives contained the saved confirmation code, checked by digest. Each envelope had exactly its intended fixture recipient. No external SMTP, inbox, client rendering or interactive confirmation claim.

## Reproduction

Use the [private W16 setup](php-w15-points-comments-109.md#reproduction-and-limits), suffix newsd, [fixture](probes/news-109-installed.php) and [driver](probes/news-109-installed.py). Use a fresh network namespace for each version with only loopback up. PHP-FPM and the driver must share it. Keep sendmail disabled and MariaDB private with networking off. The fixture enables mail only in the two mail requests using the local receiver at 127.0.0.1 port 25252. Keep raw evidence private. After shutdown run `python3.11 probes/verify-points-109.py "$W" news`.

Exclude development pilots. The initial expected text omitted the native double asterisks around bold text. A subsequent launcher shared one network namespace across runs and the second receiver could not bind the previous port.
