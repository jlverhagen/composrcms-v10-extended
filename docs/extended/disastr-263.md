# Disastr Point Store confirmation (#263)

December 17, 2026. Core audit branch. The old GET route could bypass the normal POST token gate in sources/global2.php. No live exploit test was performed.

The list now links to a review screen. The standard Point Store form emits the native token. A signed quote binds it to the member, session, enabled disease, displayed treatment, price and member state. The final handler requires POST and an active CMS token filter. It reloads the offer and checks funds. Sick members may buy a cure. Healthy members, including those previously cured, may buy immunity. Disabled diseases and immune members have no offer.

The existing composite key or a conditional update claims the disease transition before charging. This prevents repeated submission against the same state from taking another payment. Cross-store atomicity remains limited by the existing points API. An interruption after the state change could leave an incomplete charge. Concurrent purchases of different products and failure injection into the points driver were outside this test.

## Evidence

- Run `php docs/extended/probes/disastr-isolated.php .` from Core. PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed 208 checks across 66 cases with zero diagnostics.
- Separate stopped W04 synthetic clones used socket-only MariaDB and PHP-FPM in network namespaces, with mail disabled and cron hooks absent. The fixture sets the synthetic W03Member identity after bootstrap and invokes the native module. Each version rendered the form, rejected GET, missing token, disabled disease and changed price without a debit or disease change. Immunisation reduced 1,540 to 1,490. After a synthetic infection, cure reduced it to 1,390. Repeating each submission preserved the balance, member flags and exactly two ledger entries in total.
- To reproduce in the private W04 environment only, use a new private B directory with the runner and Python probe as run and test.py. Set W to the isolated W04 root and C to Core. Put the 15 registry paths in files, one per line, and copy their current files under overlay with paths preserved. Run bash run separately with 82, 83, 84 and 85. Use fresh clones for each pass. All final workers and databases stopped. No shared site, scheduler, real account or live browser purchase was used.
- The historical disabled-fixture check in disastr-installed.php now expects no offers. It was not rerun against the shared site. Publish a refreshed signed Hub addon before installed acceptance.
