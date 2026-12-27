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

Known occupied names are skipped before transfer when the leaf is known. Header-derived names require the GET first. Even identical existing files are never adopted, repaired or replaced. Private staging and publication follow the protocol below.

## Recovery and rollback

For live work supply `journal_dir` as an existing canonical absolute directory with mode 0700. Place it outside the site, all web roots and aliases, on the same local filesystem as uploads. The operator must control the directory, ancestors and server configuration. The helper checks the known site roots and filesystem identity. It cannot discover every web alias. Use a private backup policy and reserve space for the original and replacement rows plus staged media. Base64 preserves bytes and provides no confidentiality. Checksums detect accidental damage. Treat the journal as trusted private input.

Each row with a valid download gets a random 32-character operation ID. Capture the "Journal" line in private output. The directory name also identifies the operation if the worker lost its output. The snapshot records the original row, proposed row, file identities and phase. It is written to an exclusive temporary file, flushed, synced, renamed and directory-synced while holding a nonblocking exclusive directory lock. An incomplete collection cannot authorize publication. A staging file is published by creating a hard link without replacement. Identity checks compare the filesystem device, inode, size and SHA-256. The helper removes a verified private staging link after publication. It never deletes a public destination during recovery or rollback.

Use the same live configuration, database host and name, prefix, site, table, fields, ordered predicates and destination. Keep the row in the selected range. Use a writer-consistent connection. Reopen the operation explicitly after a crash. A new scan will not adopt or overwrite occupied files.

```php
$worker = new RemoteContentGrabber($live_options);
$status = $worker->recover($operation_id);
```

To request restoration instead, use `$worker->rollback($operation_id)`. Both methods require explicit live mode. Neither makes HTTP requests. The recovery unit is a single row. Review these operations before resuming a range.

| Saved phase | Recovery | Conditional rollback |
| --- | --- | --- |
| collecting | Mark abandoned and retain private evidence. A fresh run may retry. | Same |
| prepared | Verify the original row, finish verified links, then apply the guarded change. | Cancel while the row is unchanged. Retain any links already made. |
| applying | Compare exact bytes. Retry from the original, or verify the files and recognize an already applied rewrite. | Cancel an unchanged original or restore the recorded rewrite. |
| applied | Verify current row and files without another update. | Restore the original only if the ID, predicates and complete rewritten bytes still match. |
| reverting | Recognize the restored original or retry the conditional restoration. | Same |
| reverted, cancelled, abandoned, oversize, conflict, file_conflict | Return the recorded result without further edits. | Same |

A file_review response signals missing or changed media for a rewritten row. Preserve the operation for investigation. Neither a conflict nor a failed verification authorizes overwriting a file. Missing, corrupt, out-of-scope or busy journals must not be reconstructed from a filename. Retry a busy operation only after its owner finishes. Keep interrupted snapshot temporaries, unreferenced images and partial private files for review. There is no automatic purge.

An observed match after a lost SQL response establishes current values only. It cannot distinguish a separate writer producing identical bytes. Use stable keys and reviewed predicates. This protocol does not provide an atomic transaction across MyISAM and the filesystem. Maintain independent backups. The interruption tests cover process death with a running database, not power loss, database corruption or restoring a journal onto another host.

## Image source and database contract

Both inventory and live mode require a match against the complete source. The scanner recognizes Comcode img bodies and quoted HTML img src attributes. For HTML it decodes named and numeric entities once before matching and deduplication. Comcode uses the literal trimmed URL. Reverse-order edits use the original byte lengths. HTML replacements escape the local URL once, and Comcode replacements keep it literal. The configured local base must already be URL encoded where necessary. Generated path components use a restricted character set.

Plain text, other attributes, comments, code and preformatted blocks are preserved. Ambiguous duplicate or unquoted src attributes are skipped. This is a conservative scanner for the tested markup subset. It cannot guarantee browser-equivalent parsing of malformed, escaped or arbitrarily nested mixed markup. Inventory counts matching existing references even when a live download would be skipped. Live replay skips the site's uploads subtree and refuses occupied destinations. Failed URLs may be retried. Header-derived names may require another GET.

Live use is restricted to independent raw text fields on MySQL-compatible installations using Core's MySQL or MySQLi adapter. Configure a dedicated table instead of using the default post inventory. The helper checks physical column metadata, an integer single-column primary key, filter names and TEXT-family capacity. It rejects f_posts, translate, numeric translation references, fields with a detected parsed companion and generated columns. The developer must still verify that the table is independent of translations, caches, hooks and other derived data. Use a stable schema, matching connection and storage encodings, and a writer-consistent connection.

The final conditional UPDATE includes the selected ID, original filters and the original content in hexadecimal, so case-only changes and trailing spaces matter even under a case-insensitive collation. Only one affected row counts as success. Zero means a conflict or no change. An unknown count stops the run. This guards the observed content and eligibility at update time. It does not identify a deleted and recreated row with identical values or an intervening edit that was reverted. A revision predicate can be included in the filter when available.

## Private recovery evidence, December 27, 2026

Candidate a6963acb passed on PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. Each runtime passed 351 isolated assertions, 120 transfer checks and 196 rewrite and recovery checks. The independent loopback server counted 68 transfer GETs and 44 rewrite GETs per runtime, including the expected original downloads for interrupted rows. Recovery added no media requests. Each plan probe retained 106 MyISAM rows over two scans.

The fixture stops a dedicated child at collection, preparation, first link, prior to the guarded update, after that update, before restoration and after restoration. Another three stops per runtime exercise cancellation, occupied targets and damaged stages. A new worker reopens the journal. Assertions cover repeated recovery, exact restoration, post-apply file changes, competing edits during rollback, deleted rows, changed filters, private file mode, locks, scope mismatches and missing or damaged records. The CLI harness uses pcntl and either posix_kill or a self-directed exec of /usr/bin/kill. The addon does not require these process-control functions.

The first server-side count identified a redundant request for a second URL with a reserved filename. Preflight now checks the operation's pending names too. The final run used a socket-only MariaDB and disposable TLS fixture under an unprivileged account. This verifies the Core SQL builders and a native mysqli execution adapter with installed CMS hooks still pending.

## Private rewrite evidence, December 27, 2026

Tested d202a7ad on PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. Each passed 351 isolated assertions, 120 transfer checks and 53 rewrite checks. Each private server run counted 68 transfer and 11 rewrite GETs. The separate plan probe preserved 106 rows across two scans per runtime.

The optional GRAB200_SOCKET environment variable enables remote-grabber-rewrite.php from the TLS runner. Use only a new socket-only disposable MariaDB instance with a test.pid beside the socket, socket authentication and an empty grab200 database. Set GRAB200_USER to the disposable socket account, defaulting to root. It creates synthetic MyISAM tables. Destroy the disposable instance after testing. The probe uses Core's DatabaseConnector SQL builders and a narrow mysqli execution adapter. It does not load the complete CMS runtime.

A second connection changed case, trailing whitespace, eligibility, row existence and content before the guarded update. A second worker also completed a competing rewrite between the first worker's read and write. All winning values survived. Tests covered mixed encoded and literal references, same-name collisions, retained conflict files, oversize refusal and replay on reused and fresh helpers.

## Installed acceptance, December 27, 2026

Tested Core candidate d1c70a01 on a fresh, multilingual alpha.45 installation. The private site used the verified alpha.45 Core archive plus the branch installer, the ten-step installer over direct FastCGI, MyISAM and a separate MariaDB 10.5.29 instance with networking disabled. PHP-FPM operated on private Unix sockets in a loopback-only network namespace. No shared site files, database, cron tasks or provider endpoints participated.

The local Hub packaging tool built an unsigned development TAR. Both PHP payloads compared byte for byte with the candidate before installation and after reinstallation. Native install_addon registered the two files on PHP 8.5. Native uninstall_addon removed both files and registrations. The PHP 8.2 reinstall restored both payloads. Five synthetic tables containing 530 rows (including one early harness fixture), eight published images and four journals compared unchanged across removal and reinstallation. The additional retained fixture file was an early harness diagnostic.

| PHP-FPM | Controlled interruption | Follow-up |
| --- | --- | --- |
| 8.2.37 | First file linked | Resume publication, interrupt restoration, finish and repeat rollback |
| 8.3.38 | SQL updated before journal confirmation | Recognize update, keep later editor change |
| 8.4.29 | First file linked | Resume publication, keep later editor change |
| 8.5.14 | SQL updated before journal confirmation | Recognize update, interrupt restoration, finish and repeat rollback |

The final matrix used 28 FastCGI requests and eight loopback GETs. Each runtime used its own 106-row fixture, scanned 103 rows in range and left the out-of-range reference intact. Plan created no destination or journal entries and made no GET. Separate requests recovered and replayed without extra downloads. Two images retained the original bytes. The journal contained only state.json. Independent SQL checks compared the complete synthetic contents of f_posts, f_members, f_groups, f_group_members, addons and addons_files before and after each runtime. All six tables matched. The installed class loaded through require_code and used the real CMS database connector.

Initial harness setup required the abstract file manager during install, a correction to generated PHP and explicit initialization of the root zone. The corrected lifecycle and final matrix added no PHP diagnostics. The CMS error log remained at its initial header. Separate guest requests returned HTTP 200 on the homepage and HTTP 401 with a login form in the Admin Zone on all four runtimes. Authenticated browser navigation, signed distribution and live post migration are outside these results.

### Repeating the private matrix

Use the installed-fpm and installed-matrix probes in place of the earlier W15 observer and collector, which describe the old transport. Keep a fresh private directory named fresh-rg200.XXXXXX outside the document root. Place the installed site in its site child, the MariaDB data directory in db, and its private db.sock in the parent. Use the isolated fresh_rehearsal database with prefix cms_ and a disposable local fixture account. The site base must be http://fresh.invalid. Install the candidate through Core first. Keep the PHP-FPM sockets named 82.sock through 85.sock beside db.sock. Use only disposable local instances, no web listener, and isolate the network to loopback.

Copy remote-grabber-installed-fpm.php to probe.php in that parent and remote-grabber-installed-matrix.py to native.py beside it. Run python3.11 native.py 82 83 84 85 there as the fixture owner inside the same isolated network namespace as PHP-FPM. The driver requires cgi-fcgi, mariadb, OpenSSL and Python assertions. It generates private TLS materials, synthetic tables, images and journals. Keep compact results and remove the disposable instance afterwards. The stop points raise controlled exceptions. The separate CLI suite covers abrupt worker death.

## Private transfer evidence, December 27, 2026

Tested eae003f6 on PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. Each runtime passed lint, 325 isolated assertions across 40 cases and 115 transfer checks. The new transfer probe replaces the historical simulated live HTTP cases. The server counted 68 loopback GETs per runtime and independently checked request counts, rejected destinations and redirect handling. The private subclass uses cURL CONNECT_TO for loopback and a disposable test certificate. The real public routing of a production pin was deliberately untested. Database updates were captured.

Run the CLI-only remote-grabber-tls.py with Python 3.11, a new scratch path followed by PHP executable names, OpenSSL, GD, cURL and pcntl. The fixture exercises all four image types, invalid names and headers, certificate rejection, response and cumulative budgets, an expired deadline, truncated bodies, occupied paths, links, short and corrupt writes, thrown exceptions and concurrent publishers. Two workers waited at the staging boundary. Exactly one mapped the shared destination on each runtime. Remove the disposable scratch tree including its test key after retaining results.

## Private evidence, December 27, 2026

Core release base 9f0fca28. Tested 4ca5c8a0 with PHP 8.2.37, 8.3.38, 8.4.29 and 8.5.14. PHP lint and remote-content-grabber-isolated.php passed 53 cases and 470 assertions per runtime. The live regression cases use synthetic bytes, captured HTTP, SQL, permissions and sync, and disposable native files.

The additional remote-grabber-plan-myisam.php CLI probe used a separate MariaDB 10.5.29 server with networking disabled, a fresh grab200 database and a session-local MyISAM table. Each runtime read 103 of 106 rows twice via six SELECT calls through a narrow adapter. All 106 rows compared equal after each run. A second traced run per runtime showed only the local database socket and no writable file opens or directory changes in the PHP process. The first sparse checkout omitted the new probe. The corrected checkout included it on all four runtimes. Disposable server and copies removed.

The historical installed observer and collector expectations were adjusted for plan-only behavior. They were not run on the shared installation. These checks do not establish native CMS/FPM acceptance, real provider operation or live migration safety.
