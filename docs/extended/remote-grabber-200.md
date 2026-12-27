# Remote content grabber (#200)

## Read-only inventory

This is a developer utility. Use the default `testing_mode => true` with a trusted read-only adapter and a private copy of the data. The Photobucket sample always inventories, including when CLI bounds are supplied. Only boolean false requests the live path. Do not run that path on real data.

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

## Private live transfer policy

The developer must explicitly set testing_mode to false, use complete URL matches and configure trusted_hosts as a map from exact lower-case DNS names to operator-verified global IPv4 strings. The empty default denies all transfers. Both the source and the result of the trusted modifier must pass. Use only trusted callbacks. HTTPS port 443 is implicit. Credentials, proxies, redirects, alternate ports, fragments and HTTP are excluded. cURL pins the address, checks TLS and uses a fresh handle. No CMS session or HTTP helper state is forwarded.

One GET must return status 200. When filename_extractor is null, the only supported name source is a single simple Content-Disposition filename on that GET. There is no HEAD fallback. Use a 1-96 character ASCII stem starting with an alphanumeric character, then alphanumerics, hyphens or underscores. Device names and multiple dots are excluded. The allowed extensions are png, jpg, jpeg, gif and webp. The exact image MIME type, container ending or size, dimensions and GD decoding must agree. A one-byte 0 body reaches validation and fails as an invalid image. Original bytes are retained. This does not sanitize images or prove they are safe to serve as executable content.

| Limit | Value |
| --- | --- |
| Requests per instance | 32 attempts |
| Body per response | 5 MiB |
| Cumulative body | 32 MiB including rejected chunks |
| Headers per response | 16 KiB |
| Image area | 8 million pixels |
| Connection / request | 3 / 10 seconds |
| Transfer window | 60 seconds from first download attempt |

The limits govern accepted callback data. The transport may receive a final chunk before aborting. Reusing an instance retains its budgets. A new instance starts a new budget.

Use a dedicated operator-controlled non-executable uploads subtree on a local filesystem supporting hard links and fsync. Keep its ancestors stable and inaccessible to untrusted writers. Directory checks cannot prevent a privileged concurrent parent swap. Confirm that the serving process can read mode 0640 files and traverse new 0750 directories under the configured umask. There is no external sync or permission hook.

Known occupied names are skipped before transfer when the leaf is known. Header-derived names require the GET first. Even identical existing files are never adopted, repaired or replaced. The helper creates a random exclusive sibling, checks the write length, flushes, syncs and verifies its digest, then links without replacement and verifies the destination before mapping it. Normal and exception exits remove only the owned staging name. Failed publication may leave empty directories. A process kill or power failure can leave a staging file or a complete unreferenced image. Preserve these for review. No directory durability or cross-resource transaction is implied.

## Remaining acceptance

- Review mixed Comcode and HTML, entities, encoding, quotes and opaque contexts. Live replacements now use matched byte offsets for complete sources in the two legacy contexts. This is still a regex scanner.
- Verify schema, key uniqueness, translation ownership and cache consequences. Guard updates with the original bytes and filters, check affected rows and preserve concurrent edits. MyISAM cannot roll back filesystem and SQL changes together. Require a durable private journal of original bytes, staged file identity, verified publication and row outcome before enabling a migration workflow. Test interruption at each boundary, competing workers, missing journal data and conditional restoration. Keep ambiguous files for review. No engine changes are required.
- The legacy installed observer and collector assume earlier HEAD, rewrite and trust behavior. Replace those expectations before a new private installed run. The historical W15 reports and #201 describe earlier builds.

## Private transfer evidence, December 27, 2026

Tested eae003f6 on PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. Each runtime passed lint, 325 isolated assertions across 40 cases and 115 transfer checks. The new transfer probe replaces the historical simulated live HTTP cases. The server counted 68 loopback GETs per runtime and independently checked request counts, rejected destinations and redirect handling. The private subclass uses cURL CONNECT_TO for loopback and a disposable test certificate. The real public routing of a production pin was deliberately untested. Database updates were captured.

Run the CLI-only remote-grabber-tls.py with Python 3.11, a new scratch path followed by PHP executable names, OpenSSL, GD, cURL and pcntl. The fixture exercises all four image types, invalid names and headers, certificate rejection, response and cumulative budgets, an expired deadline, truncated bodies, occupied paths, links, short and corrupt writes, thrown exceptions and concurrent publishers. Two workers waited at the staging boundary. Exactly one mapped the shared destination on each runtime. Remove the disposable scratch tree including its test key after retaining results.

## Private evidence, December 27, 2026

Core release base 9f0fca28. Tested 4ca5c8a0 with PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. PHP lint and remote-content-grabber-isolated.php passed 53 cases and 470 assertions per runtime. The live regression cases use synthetic bytes, captured HTTP, SQL, permissions and sync, and disposable native files.

The additional remote-grabber-plan-myisam.php CLI probe used a separate MariaDB 10.5.29 server with networking disabled, a fresh grab200 database and a session-local MyISAM table. Each runtime read 103 of 106 rows twice via six SELECT calls through a narrow adapter. All 106 rows compared equal after each run. A second traced run per runtime showed only the local database socket and no writable file opens or directory changes in the PHP process. The first sparse checkout omitted the new probe. The corrected checkout included it on all four runtimes. Disposable server and copies removed.

The historical installed observer and collector expectations were adjusted for plan-only behavior. They were not run on the shared installation. These checks do not establish native CMS/FPM acceptance, real provider operation or live migration safety.
