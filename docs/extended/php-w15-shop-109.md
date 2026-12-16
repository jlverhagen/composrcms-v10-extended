# W15 installed referrals, gift purchases and Points Store products

December 14, 2026 Central. Eight independent copies of the stopped W16 Core alpha.31 upgrades ran on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All 68 FastCGI requests returned 200 with empty stderr, no new PHP diagnostics or traces, header-only CMS logs and clean shutdowns. Both drivers checked the pinned alpha.109 manifest at Hub 120fdeff, package hashes and installed payloads. No shared changes or external delivery.

| Copy suffix | Requests per PHP | Payloads per PHP | Installed addons |
| --- | ---: | ---: | --- |
| shop2 | 10 | 59 | Referrals and Giftr |
| products | 7 | 3 | Pointstore to main eCommerce |

## Referrals and Giftr

The fixture used a private admin session, an initial 50-point system award and a synthetic recipient. A FastCGI POST supplied the referrer and email to the installed field handler. Native member creation and a separate call to the join award handler produced one taken invitation and one standard-scheme qualification. Repeating the handler kept one qualification.

**Functional discrepancy #198.** The raw statistics helper returned zero qualified out of one invitation on all four runtimes. The saved row linked the expected referrer and referee. The helper filters q_referee using the referrer's ID. The test records the discrepancy explicitly so a later fix must update that expectation. No reporting UI or award policy change.

Two further POSTs invoked Giftr action_done2 for different enabled items at ten points each, one named and one anonymous. The next requests verified available points decreased by 20, used points increased by 20 and two charges and two received gifts persisted with the expected IDs, messages and flags. Both profile reads included both item names without additional charges. The fixture calls installed handlers directly. Browser routing, full signup, notification delivery, uploads, concurrent requests and purchase eligibility policy in #153 remain outside scope.

## Pointstore to main eCommerce

Seeded six synthetic products through the private database using CMS translation helpers. For both custom and permission products, the paid item appeared with price 2.5 at 25 points and ten points per currency unit. Disabled and zero-cost entries stayed out of the catalogue. Checked translated descriptions, title, currency, wizard type and member, guest and disabled availability. Inserting a synthetic prior sale made the one-per-member custom item unavailable. Setting the conversion rate to zero suppressed both catalogues. Restoring ten brought both paid entries back across two reads. No checkout, callbacks, permission grants or payment processing. Keep #193 open.

## Reproduction

Follow the [private copy setup](php-w15-points-comments-109.md#reproduction-and-limits) with the suffixes above, networking disabled and mail off. Use each PHP file as site/check.php with the matching driver and its four arguments in a separate output directory.

- [Referral and gift fixture](probes/shop-109-installed.php) and [driver](probes/shop-109-installed.py)
- [Product fixture](probes/products-109-installed.php) and [driver](probes/products-109-installed.py)

Run `python3.11 probes/verify-points-109.py "$W" shop` after shutdown. Keep all raw output private. An initial generator syntax error stopped before a copy launched and contributes no requests.
