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

The helper scans ascending unique nonnegative IDs in pages of 100. Start is inclusive and end exclusive. Use simple identifiers, a raw text column and equality predicates. Numeric strings for IDs must be canonical and fit PHP integers. Supply integer values for begin_num and end_num. Translated field IDs, joins, expressions and composite IDs are outside the contract. The default f_posts.p_post selection supports inventory only. Numeric translation IDs are not resolved.

The log identifies matching rows and counts. The return array has rows and candidates, deduplicated by exact matched string within each row. No raw source URLs appear in inventory messages. Counts describe existing pattern matches, requiring complete source matches. They do not predict successful downloads. No modifier, extractor, HEAD, GET, destination lookup, directory creation, file operation, permission change, sync or update is needed. Independent CMS bootstrap, query hooks, adapter logging and caller-supplied output handlers remain outside the helper's control.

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

## Image source and database contract

Both inventory and live mode require a match against the complete source. The scanner recognizes Comcode img bodies and quoted HTML img src attributes. For HTML it decodes named and numeric entities once before matching and deduplication. Comcode uses the literal trimmed URL. Reverse-order edits use the original byte lengths. HTML replacements escape the local URL once, and Comcode replacements keep it literal. The configured local base must already be URL encoded where necessary. Generated path components use a restricted character set.

Plain text, other attributes, comments, code and preformatted blocks are preserved. Ambiguous duplicate or unquoted src attributes are skipped. This is a conservative scanner for the tested markup subset. It cannot guarantee browser-equivalent parsing of malformed, escaped or arbitrarily nested mixed markup. Inventory counts matching existing references even when a live download would be skipped. Live replay skips the site's uploads subtree and refuses occupied destinations. Failed URLs may be retried. Header-derived names may require another GET.

Live use is restricted to independent raw text fields on MySQL-compatible installations using Core's MySQL or MySQLi adapter. Configure a dedicated table instead of using the default post inventory. The helper checks physical column metadata, an integer single-column primary key, filter names and TEXT-family capacity. It rejects f_posts, translate, numeric translation references, fields with a detected parsed companion and generated columns. The developer must still verify that the table is independent of translations, caches, hooks and other derived data. Use a stable schema, matching connection and storage encodings, and a writer-consistent connection.

The final conditional UPDATE includes the selected ID, original filters and the original content in hexadecimal, so case-only changes and trailing spaces matter even under a case-insensitive collation. Only one affected row counts as success. Zero means a conflict or no change. An unknown count stops the run. This guards the observed content and eligibility at update time. It does not identify a deleted and recreated row with identical values or an intervening edit that was reverted. A revision predicate can be included in the filter when available.

## Private rewrite evidence, December 27, 2026

Tested d202a7ad on PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. Each passed 351 isolated assertions, 120 transfer checks and 53 rewrite checks. Each private server run counted 68 transfer and 11 rewrite GETs. The separate plan probe preserved 106 rows across two scans per runtime.

The optional GRAB200_SOCKET environment variable enables remote-grabber-rewrite.php from the TLS runner. Use only a new socket-only disposable MariaDB instance with a test.pid beside the socket, root socket authentication and an empty grab200 database. It creates synthetic MyISAM tables. Destroy the disposable instance after testing. The probe uses Core's DatabaseConnector SQL builders and a narrow mysqli execution adapter. It does not load the complete CMS runtime.

A second connection changed case, trailing whitespace, eligibility, row existence and content before the guarded update. A second worker also completed a competing rewrite between the first worker's read and write. All winning values survived. Tests covered mixed encoded and literal references, same-name collisions, retained conflict files, oversize refusal and replay on reused and fresh helpers.

## Remaining acceptance

- Design a durable private journal for interrupted publication, conditional rollback and review of unreferenced files. MyISAM cannot atomically commit both SQL and filesystem changes.
- The legacy installed observer and collector assume earlier HEAD, rewrite and trust behavior. Replace those expectations before a new private installed run. The historical W15 reports and #201 describe earlier builds.

## Private transfer evidence, December 27, 2026

Tested eae003f6 on PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. Each runtime passed lint, 325 isolated assertions across 40 cases and 115 transfer checks. The new transfer probe replaces the historical simulated live HTTP cases. The server counted 68 loopback GETs per runtime and independently checked request counts, rejected destinations and redirect handling. The private subclass uses cURL CONNECT_TO for loopback and a disposable test certificate. The real public routing of a production pin was deliberately untested. Database updates were captured.

Run the CLI-only remote-grabber-tls.py with Python 3.11, a new scratch path followed by PHP executable names, OpenSSL, GD, cURL and pcntl. The fixture exercises all four image types, invalid names and headers, certificate rejection, response and cumulative budgets, an expired deadline, truncated bodies, occupied paths, links, short and corrupt writes, thrown exceptions and concurrent publishers. Two workers waited at the staging boundary. Exactly one mapped the shared destination on each runtime. Remove the disposable scratch tree including its test key after retaining results.

## Private evidence, December 27, 2026

Core release base 9f0fca28. Tested 4ca5c8a0 with PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. PHP lint and remote-content-grabber-isolated.php passed 53 cases and 470 assertions per runtime. The live regression cases use synthetic bytes, captured HTTP, SQL, permissions and sync, and disposable native files.

The additional remote-grabber-plan-myisam.php CLI probe used a separate MariaDB 10.5.29 server with networking disabled, a fresh grab200 database and a session-local MyISAM table. Each runtime read 103 of 106 rows twice via six SELECT calls through a narrow adapter. All 106 rows compared equal after each run. A second traced run per runtime showed only the local database socket and no writable file opens or directory changes in the PHP process. The first sparse checkout omitted the new probe. The corrected checkout included it on all four runtimes. Disposable server and copies removed.

The historical installed observer and collector expectations were adjusted for plan-only behavior. They were not run on the shared installation. These checks do not establish native CMS/FPM acceptance, real provider operation or live migration safety.
