# Pointstore to Main shared acceptance

December 18, 2026 | [Core #193](https://github.com/jlverhagen/composrcms-v10-extended/issues/193)

## Release and preservation

The closed test site reported Core 2026.12.1-alpha.38 after upgrade and cache clearing. The published upgrader SHA-256 matched `362f1dcad134a27151ce2558fdcd95e74489ad2b6902cf3d6ff711151224a8e3`. Of 6,265 package files, 5,468 matched, 790 were already absent and seven .htaccess files differed. The earlier site backup accounted for all absences and matched all seven differing files. Both signed pilots verified 101 entries each.

The installed version 10 bridge had three unique file ownership rows and required pointstore and ecommerce. All three files matched Hub alpha.128, whose TAR SHA-256 was `f0c1bf0139b94f60ca7dcb974ebba7de953536e4529d1fbfecc9d99c56f0c0d0`. None matched alpha.131. No migration or uninstall was required.

The operator backup included the original hooks, configuration, whitelist, Data Mappr override, full database and a separate protected data export. The archive compared cleanly against disk. The compressed dump passed gzip validation and its 247 table names matched the database. Checksums passed before and after installation. No database restore was exercised. For rollback, keep the site closed, restore only the original three hooks with ownership and modes, clear caches and compare against alpha.128. Reconcile data separately without overwriting transaction history.

## Native update and browser checks

The earlier review expired while awaiting approval. The first confirmation returned HTTP 500 with a matching expiry entry in the application log. Original file bytes and protected records remained intact. A fresh signed GitHub pilot review listed the same three paths. The native installer then reported success.

All three installed files matched the [signed catalogue release](alpha38-signed-acceptance.md) archive with SHA-256 `00d646a722ea76dcef540b547766227c2c33296245c4add4f754733270133a41`. Ownership and 0644 modes were retained. All 12 PHP 8.2 through 8.5 syntax checks passed. Addon registration, ownership, dependencies, configuration, products, sales, transactions, member and group permissions and Pointstore ledger exports matched before and after. The whitelist and Data Mappr override matched the backup.

Signed-in Chrome opened Transactions, selected Pointstore refunds and reversals awaiting review, submitted identifier 999 across all products, retained the filter on the empty result and returned to the unfiltered view. Manual transaction was a global navigation item. There were no transaction rows or Pointstore products. Populated product filters and pagination are covered by the private CGI matrix only.

The expiry was the only new application log entry and the only HTTP 5xx observed in the update window. Site PHP, Apache and four PHP-FPM logs were unchanged. The site remained closed and the NuSearch indexer stayed outside hook discovery. No shared payment, refund, grant, provider action or synthetic transaction was initiated. No shared fixtures required cleanup.

## Scope reconciliation

- [Development probes](pointstore-193.md) cover status handling, translated lookup, eligibility, missing members, captured mail and notifications, price conversion, rounding, download authorization, historical replay, simultaneous payments, permission terms, sales and adjustment attribution.
- [Published private acceptance](alpha38-signed-acceptance.md) covers native installation, persistent permission reads and populated transaction review across four PHP versions. Synthetic purchases, full and partial refunds and expiry exercised installed code.
- Shared upgrade and read-only browser acceptance passed. Live gateway interoperability, real message delivery and cache backends beyond the tested filesystem backend remain unverified. Keep provider enablement separate from this bounded acceptance. Do not infer that a provider charge can be prevented or reversed by the addon.
