# NuSearch fallback for #60

19 December 2026. [Shared alpha.40 failure](alpha40-shared-acceptance.md) and [Core change 8f4229c5](https://github.com/jlverhagen/composrcms-v10-extended/commit/8f4229c5c5a1ebb965a5c6223ac997b915900958).

NuSearch remains loaded when its indexing job is held. In the non-indexed branch its Comcode override combined paginated SQL hits and another scan of cached sources. The second scan could emit a page already present in the SQL output. It also used raw entity text. The override now calls the original Core hook exposed by the Composr override loader for that branch. This reuses Core's single-decode matching, access filtering, zone and page identity, counts and pagination. The engine selection, indexed query and indexing code are unchanged.

## Private reproduction

Use network-isolated disposable [#65 fixtures](search-65.md) with News v8 and a populated derived table, as in [#60](search-60.md). Use an unprivileged account, a private MariaDB socket and no web listener. Install the NuSearch payload into the copy, keeping the scheduler hook outside the tree. Do not start the indexer. Place search-65.py beside [search-60-pages.py](probes/search-60-pages.py) as probe.py. Run the latter with the nusearch argument. It writes synthetic pages and changes the disposable validation and closure flags during permission testing. Never run it on a shared site.

With Core alpha.40 and stock Hub alpha.136, four literal matches became eight on the second request. The stock mixed-encoding control returned just the literal page and duplicated it on repeat. The new probe failed as expected on the stock archive.

The private candidate TAR passed all 16 combinations of PHP 8.2 through 8.5, MySQLi and PDO MySQL, and plain and multilingual MariaDB storage. Each returned four distinct matches on both requests and one per offset with a total of four. Mixed literal, named, decimal and hexadecimal forms, phrase and Boolean searches, single decoding, case, title and zone limits and unvalidated-page filtering passed. A separate descending add_date replay matched the complete list at each single-result offset twice on all 16 combinations. The private page index stayed empty. The application logs matched their starting copies after the packaged runs.

Hub's offline run_nusearch_audit.py at 247ed555 passed 279 checks in 81 cases per runtime. All four local builds had identical TAR hashes. Rebuilding from the pushed commit reproduced the same member contents. Only sources_custom/hooks/modules/search/comcode_pages.php differed from the released addon. All temporary databases stopped. No shared changes or publication took place.

## Remaining acceptance

Keep #60 open for an approved Hub update targeting Core with the alpha.40 fallback and a shared retest. Repeat the original signed-in search twice, compare unique destinations, and verify pagination. Preserve the scheduler hold across addon updates, including any extraction that might restore the cron hook. This pass did not run a live index rebuild, exercise populated NuSearch indexes or repeat MySQL 8.4.
