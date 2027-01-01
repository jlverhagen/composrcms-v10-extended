# Bankr and Banner Click Points 10.01

Core issues [#258](https://github.com/jlverhagen/composrcms-v10-extended/issues/258) and [#259](https://github.com/jlverhagen/composrcms-v10-extended/issues/259).

## Upgrade and rollback

Back up site and forum data together with the installed files. Pause Bankr cron and banner traffic during the change. Review custom hooks before replacing files. Install the matching Core changes to points2, banners and addons2 before updating either addon through the addon installer. Check the 10.01 registration, receipt table and retained deposits before resuming. A hook on disk is insufficient evidence of an installed addon. Do not enable the new packages on older Core versions.

Neither addon drops its receipts on removal. Bankr retains open deposits. Reinstalling resumes processing. Retain this member-linked data in backups and account for it in site retention procedures. For rollback keep writers paused and reconcile any post-backup payments before restoring a consistent snapshot. Older hooks do not consult the new receipts.

## Bankr

After 30 days the member receives principal plus interest at the integer percentage stored on that deposit, rounded to the nearest point with halves rounded up. A 100-point deposit at 4% pays 104 even if the option later becomes 10%. This applies to existing unpaid rows too. No historical payments are repriced. New deposits take the rate at submission. Zero interest is valid.

Cron rechecks each candidate under a member lock. The receipt key combines member, deposit ID and original timestamp. A confirmed payment allows a later run to finish deleting the unchanged deposit. Missing dates, invalid amounts, negative rates, missing recipients and totals outside supported bounds need review if they remain outstanding. Before first use, reconcile any old unpaid-looking rows that might already have been credited by an interrupted legacy worker. New receipts cannot identify those transfers.

## Banner Click Points

An authenticated click on an eligible image banner earns one point per member and destination banner name. The click log uses the same member. A repeated click still logs a visit. Unique-IP hit counting and campaign allowance follow the existing separate 24-hour rule. Eligibility is checked against the destination before accounting, so the last eligible click counts. Direct code, missing images or destinations, Flash, guests, bulk imports, unapproved banners with validation enabled and exhausted or expired campaigns do not earn points. Generic SQL inserts no longer award anything.

Legacy click logs can contain guest IDs for member clicks. The first qualifying click under 10.01 starts the receipt history. No backfill or clawback is attempted. Reusing a name retains its receipts. A different name has a separate history.

## Interruption review

On MySQL the two award paths share a per-member advisory lock and read from the writer. Each writes a unique pending receipt before the system gift, checks the recipient's points_gained_given field and marks the receipt paid. A pending receipt blocks automatic replay. Gift records and member fields can be written separately, especially with MyISAM. Neither unrelated points writers nor the original deposit charge and insert are made transactional by this change.

With a backup and writers stopped, inspect pending rows in the prefixed bank_payouts and banner_rewards tables. Copy [the CLI tool](probes/points-award-review.php) outside the web root. Supply the site directory, unprefixed table, member ID and exact a_source. For example, using synthetic values:

```sh
php points-award-review.php /path/to/site bank_payouts 7 '23_1700000000' inspect
php points-award-review.php /path/to/site banner_rewards 7 'Example banner' inspect
```

Compare a_before, a_amount, a_time and the current field against independent gift history, member records, deposit or click details and backups. A matching balance alone cannot establish what happened. Leave ambiguous cases pending. Reconcile partial writes manually before proceeding.

Repeat the command replacing inspect with **one** decision followed by the review token returned for that record. Use `paid TOKEN` only after confirming the credit. Use `retry TOKEN` only after proving no transfer took place and the original field value is intact. A stale snapshot or changed balance prevents retry. Neither decision transfers points. Cron or the next qualifying member click handles a released claim. If that banner is no longer eligible, review separately.

## Private verification

- Run `php docs/extended/probes/bankr-isolated.php` and `php docs/extended/probes/banner-click-points-isolated.php` from Core. PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14 passed 45 and 39 checks respectively per runtime using in-memory adapters. Earlier installed audit evidence describes the historical implementations.
- Linted changed PHP and rebuilt both Hub packages under each runtime. Verified 10.01 metadata and all six Bankr and two banner payload files against the checkout and private installation.
- Used disposable MariaDB databases with MyISAM and InnoDB. Explicitly checked the synthetic receipt tables on InnoDB. Four simultaneous PHP CLI workers exercised due payouts and same-member reward contention. Each contested claim yielded a single gift. Checked stored rates, half-point rounding, zero interest and retained data across reinstall.
- Stopped private workers before transfer and after credit but before confirmation for both paths. Verified held claims, operator recovery and no second credit. A further Bankr stop after confirming 55 points left one deposit. The next run removed it with unchanged gift count and balance on both engines.
- Used the private banner.php route with an ordinary signed-in browser and separate cookie-free guest requests on both engines. Two member clicks logged the member twice and paid once. A second banner paid separately. Guest and unapproved clicks paid nothing. Repeated campaign traffic counted one hit and reduced 20 to 19. Restored the temporary router byte for byte.
- For the closure rehearsal, set both synthetic addon registrations to version 10 with populated receipt tables and a due 120-point deposit at 5%. Installed both final archives via the Core installer. On each engine the deposit, receipts and gift count matched the pre-upgrade snapshot. This exercises the version upgrade path with retained data, not a restore of a historical site.
- Ran two cron workers and two banner reward workers concurrently for the same member on each engine. The field increased by 127, the gift count by two, and the 126-point payout and one-point banner award both had paid receipts. No deposit remained.
- HTTP requests were sequential. Concurrency covered the PHP award paths, not simultaneous browser traffic. No claim of atomicity across different databases, unrelated writers or external forum drivers. No shared-site test or publication.
