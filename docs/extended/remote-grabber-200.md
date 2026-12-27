# Remote content grabber (#200)

## Read-only inventory

This is a developer utility. Use the default `testing_mode => true` with a trusted read-only adapter and a private copy of the data. The Photobucket sample always inventories, including when CLI bounds are supplied. Only boolean false requests the legacy live path. Do not run that path on real data.

```php
$grabber = new RemoteContentGrabber(array(
    'db' => $db,
    'table' => 'owned_rows',
    'id_field' => 'id',
    'content_field' => 'body',
    'start_from_id' => 1,
    'end_before_id' => 101,
    'url_patterns' => array('^https://images\.example\.invalid/.*$'),
));
$summary = $grabber->run();
```

The helper scans ascending unique nonnegative IDs in pages of 100. Start is inclusive and end exclusive. Use simple identifiers, a raw text column and equality predicates. Numeric strings for IDs must be canonical and fit PHP integers. Supply integer values for begin_num and end_num. Translated field IDs, joins, expressions and composite IDs are outside the contract. Confirm the physical schema first, especially for f_posts.p_post on multilingual sites.

The log identifies matching rows and counts. The return array has rows and candidates, deduplicated by exact matched string within each row. No raw source URLs appear in inventory messages. Counts describe existing pattern matches, including any partial matches from custom expressions. They do not predict successful downloads. No modifier, extractor, HEAD, GET, destination lookup, directory creation, file operation, permission change, sync or update is needed. Independent CMS bootstrap, query hooks, adapter logging and caller-supplied output handlers remain outside the helper's control.

Repeat the same range after interruption, or resume at a known row. There is no saved cursor or snapshot. Concurrent edits can change subsequent inventories. The provider sample recognizes direct HTTP(S) references and single URL-encoded local proxy references for photobucket.com and subdomains. It makes no claim of current provider availability.

## Live path review and remaining acceptance

The historical W15 records and #201 describe the earlier build. Preserve those results. The following items still block real migration use.

- **Source policy.** Pattern selection alone cannot authorize a transfer. Validate the final modified URL against explicitly trusted origins. Default to no redirects. Require bounded requests, elapsed time, streamed bytes per file and total bytes per run, with matching rules for HEAD. Never forward site credentials. Keep provider support inventory-only pending separate verification.
- **Destination and bytes.** Treat header names and callback names identically. Require a single portable leaf, reject reserved names and executable or ambiguous extensions, check image type and size independently of extension, and keep paths inside a trusted non-executable upload root without following links. Distinguish transport failure, empty bytes and the one-byte string 0 before image validation. Avoid raw URL logging.
- **Preservation.** Existing is_file checks cannot prove ownership or completeness. Skip unknown, partial, stale or conflicting files. Stage exclusively on the same filesystem, check lengths, permissions, flush and sync outcomes, then publish without replacing any path. Verify final bytes before recording a mapping. Never remove pre-existing files.
- **Rewrite.** Replace only captured image source spans, preserving unrelated plain text, captions, markup and longer URLs. Handle HTML entities separately from Comcode, encode destination segments once and escape for the output context. Test quoted attributes, opaque code, repeated and overlapping URLs, mixed success and replay.
- **Database and recovery.** Verify schema, key uniqueness, translation ownership and cache consequences. Guard updates with the original bytes and filters, check affected rows and preserve concurrent edits. MyISAM cannot roll back filesystem and SQL changes together. Require a durable private journal of original bytes, staged file identity, verified publication and row outcome before enabling a migration workflow. Test interruption at each boundary, competing workers, missing journal data and conditional restoration. Keep ambiguous files for review. No engine changes are required.

## Private evidence, December 27, 2026

Core release base 9f0fca28. Tested 4ca5c8a0 with PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. PHP lint and remote-content-grabber-isolated.php passed 53 cases and 470 assertions per runtime. The live regression cases use synthetic bytes, captured HTTP, SQL, permissions and sync, and disposable native files.

The additional remote-grabber-plan-myisam.php CLI probe used a separate MariaDB 10.5.29 server with networking disabled, a fresh grab200 database and a session-local MyISAM table. Each runtime read 103 of 106 rows twice via six SELECT calls through a narrow adapter. All 106 rows compared equal after each run. A second traced run per runtime showed only the local database socket and no writable file opens or directory changes in the PHP process. The first sparse checkout omitted the new probe. The corrected checkout included it on all four runtimes. Disposable server and copies removed.

The historical installed observer and collector expectations were adjusted for plan-only behavior. They were not run on the shared installation. These checks do not establish native CMS/FPM acceptance, real provider operation or live migration safety.
