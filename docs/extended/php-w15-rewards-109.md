# W15 Disastr purchases and Stealr weekly transfer

December 14, 2026 Central. Four isolated W16 Core alpha.31 copies passed nine FastCGI requests each on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All 36 returned 200 with empty stderr, header-only CMS logs, no new PHP diagnostics or traces and clean database shutdowns. Each copy installed both Hub alpha.109 packages after pinned manifest and digest checks. All 22 installed payloads matched the TARs.

## What changed in the private databases

A fixture session received 300 opening points. The Disastr Points Store handler updated an existing game status for a 100-point cure and inserted a second record for a 50-point immunisation. Later requests verified both flags, cleared sick states, individual charges and cumulative balance changes.

The Stealr test limited the source group to one fixture account and created one eligible recipient. Other synthetic accounts were marked unconfirmed only in the disposable database. The installed weekly hook ran directly without a scheduler. Seven points were charged and credited. Two more requests called the hook and verified the same weekly timestamp, one matching charge and gift, one private topic and one anonymous post. Total usage increased by 157 and the available balance decreased by 157. No external delivery or shared changes.

Keep #212 open for selection, concurrency, failure handling and policy. No browser checkout, delivery or concurrent scheduler claim. Keep Stealr off the shared site.

## Replay

Use the [private W16 setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix rewardd, the [fixture](probes/rewards-109-installed.php) and [driver](probes/rewards-109-installed.py). Use only the synthetic roles database, disabled mail and private networking. After shutdown run `python3.11 probes/verify-points-109.py "$W" rewards`. Three earlier pilots are excluded. Two assumed a different fixture population and the third expected a named post. Core stores the anonymous post with db_get_first_id().
