# W15 installed Classified Ads and Custom Ratings - December 15, 2026 Central

Four disposable Core alpha.31 restores used the Hub alpha.109 packages. PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed eight requests including installation, session setup, fixture preparation and two rounds of both workflows. All 32 returned HTTP 200 with the expected markers and no new PHP diagnostics, stack traces or stderr. The shared site was unchanged.

## Classified Ads (#125)

A synthetic seller and a separate catalogue exercised new, active and expired listings. The free seven-day option persisted and remained visible in the prices block while the paid product list contained only the 5.00 option for 30 days. Checks covered identifiers, UTF-8 escaping, duplicate listings, member navigation and preservation of unrelated entries, prices and transactions. This covers demo behavior only. No checkout, payment callback or reminder delivery was exercised.

## Custom Ratings (#140)

The installed feedback override loaded, but its initializer cleared both configuration structures on every PHP version. The default remained a single criterion. Keep the configuration issue open.

With request-local criteria, each round checked 18 template combinations across catalogue entries, images and news, empty and populated ratings, and null, form and inline modes. Warm renders matched and the static display included the configured criteria. The fixture restored configuration and checked unrelated ratings. This establishes conditional rendering only. No live rating was submitted.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix `classified`, the [PHP fixture](probes/classified-109-installed.php) and [driver](probes/classified-109-installed.py). Use fresh isolated copies only. Run `python3.11 probes/verify-points-109.py "$W" classified` on retained results.
