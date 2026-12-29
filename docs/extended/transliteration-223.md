# Transliteration compatibility review (#223)

## Decision for this batch

Keep the installed engine, existing mappings, URL records and administrator
settings unchanged. The optional addon is a legacy UTF-8 table fallback for
the two-argument Core call. It ignores the rule string. It does not implement
ICU rule evaluation, locale-specific behavior or an equivalent PHP intl API.
The startup hook defers to an existing function. Without either provider,
Core has separate iconv and German substitution paths outside this matrix.

## Evidence on 28 December 2026

Private CLI probes at 7d94a647 ran in fresh processes on PHP 8.2.37,
8.3.38, 8.4.29 and 8.5.14. All eight isolated and eight installed
combinations passed. Native runs used real intl with ICU 78.3. Each
fallback run omitted intl entirely. No system PHP settings were changed.

| Fixture | Table fallback | ICU 78.3 |
| --- | --- | --- |
| CAFÉ through Core transliterate_string | CAFE | cafe |
| CAFÉ through _generate_moniker | cafe | cafe |
| Щука through _generate_moniker | shchuka | suka |
| Second resource titled Cafe in the same test scope | cafe-2 | cafe-2 |

Core requests Any-Latin, Latin-ASCII and Lower() in character_sets.php.
The later lowercase pass in urls2.php accounts for the first matching
stem. Changing engines can still change the stem for the same title.
The Cyrillic result records one ICU version, not a linguistic standard.

The private MyISAM probe exercised suggest_new_idmoniker_for on a synthetic
page. Repeating the first title created no additional record. Renaming it
to Tea deprecated cafe. Switching back reactivated cafe without moving
cafe-2. A stored manual choice survived another automatic suggestion.
The probe removed its scoped rows and an independent count found zero left.
These were sequential calls in one process per configuration. They do not
establish HTTP routing, redirect behavior or concurrent uniqueness.

## Reproducing the checks

Run docs/extended/probes/transliteration-223.php with argument fallback
under PHP -n and intl under PHP with the extension enabled. It loads the
actual hook and Core functions with short plain-text fixtures and minimal
service substitutes. It fails if the requested engine is absent.

The installed probe transliteration-223-installed.php deliberately reuses
the closed synthetic translation221 MyISAM fixture described in
[the translation review](translation-221.md). Use its private socket,
non-root owner and isolated network namespace. Keep PHP mail disabled,
sendmail_path=/bin/false, allow_url_fopen=0 and session storage private.
Keep cURL loaded for unrelated CMS bootstrap dependencies. For fallback
use a process-only PHP_INI_SCAN_DIR with the normal modules except intl.
Run once per engine with the same arguments as above. It invokes the startup
hook explicitly, overrides only request-local options and writes temporary
moniker records. Never run it against an existing user site.

## Historical notices

See [component notices and source comparison](transliteration-223-notices.md).
The registry now distinguishes the CPAL integration, Artistic package,
LGPL class notice and Perl data terms. The original 179 PHP files remain. Version 10.01 also ships four notice
files. Only a modification notice changed in the PHP class. The mapping
banks and startup logic are unchanged.

## Cross-request migration review

The private baseline at ee9ce616 exposed a problem in automatic typed
moniker selection. An edit after an engine change can legitimately choose
a different name. The deprecated name still routes to the original item.
A second resource requesting that name found no active conflict, then
deleted the old redirect during insertion. All eight baseline sequences
resolved the old URL to the second resource.

At 17743e38 automatic selection counts other owners' historical names as
occupied in the same page, type and path scope. The original item may
reactivate its own name. Automatic reactivation only deletes a matching
row for that item. Explicitly supplied names and untyped Comcode page
selection retain their existing policies. This Core change applies even
when the addon is absent. It does not migrate records or repair old losses.

| Private MyISAM sequence | Result across PHP 8.2–8.5 |
| --- | --- |
| Fallback to ICU and ICU to fallback | 8 sequences passed |
| Fresh lookup before editing | Existing canonical name retained without writes |
| Same title edited under other engine | New canonical saved and previous alias retained |
| Old GET before and after competing title | 16 PHP CGI 301 responses to the expected new path |
| POST to deprecated alias | Original ID resolved without a redirect |
| Other item requests old stem | shchuka-2 or suka-2, original owner unchanged |
| Return to first engine | Stored canonical retained until edit, original name reactivated and suffixed item preserved |

### Reproduce on the private fixture only

Use the installed probe setup above. Require the poll content hook,
no existing poll monikers and unused IDs 9223001 and 9223002. The test
uses synthetic URL rows without creating poll content. Run each step in
a **fresh** process and keep the fixture private and offline. Set
`MONIKER223_SOURCE` to the starting engine (fallback or intl) and
`MONIKER223_STEP` to each action below. Pass the executing engine as the
CLI argument. Keep the same database for the entire sequence.

1. Run `seed` under the starting engine.
2. Under the other engine run `read`, `edit`, `active`, `old`, `post`, `redirect`,
   `reclaim`, `after`, then `redirect` again.
3. Under the starting engine run `canonical` then `return`. Run `read`
   and `clear` under the other engine. Check that the original row count
   is restored. Repeat with the engines reversed.

Only the two redirect steps use the local php-cgi executable with no
network listener or REMOTE_ADDR. Set MONIKER223_ENGINE to the executing
engine, REDIRECT_STATUS=1, SCRIPT_FILENAME to the absolute probe path,
SCRIPT_NAME=/index.php, SERVER_PROTOCOL=HTTP/1.1 and REQUEST_METHOD=GET.
Require Status 301 and a Location query of page=polls&type=view&id=suka
for a switch to ICU 78.3, or id=shchuka for a switch to the fallback.
The other steps must each report PASS. Stop on unexpected state and
inspect the synthetic rows before reusing the fixture.

### Deployment limits

Keep the same engine across workers. Before an intentional change, save
a consistent database and configuration backup, compare generated paths
for representative titles and verify old links, manual paths and duplicate
suffixes on a private restore. Reverting an engine alone does not undo
saved edits. No automatic conversion, bulk regeneration or automatic
rollback is supplied. The redirect checks use a flat poll route. Custom rewrite
rules, explicit manual conflicts, FPM/browser operation and InnoDB remain
outside these results.

## Concurrent creation and nested paths

On 2026-12-28, eight simultaneous writers on the private MyISAM database
created eight rows but only four unique names in the baseline. A separate
three-level gallery move incorrectly reused the final component of the old
path even when another owner had reserved it in the new parent.

Typed allocations through suggest_new_idmoniker_for on MySQL/MariaDB
now use a connection-level named lock per database and table prefix.
The lock spans selection and writing. Recursive parent generation shares
the allocation, duplicate lookup uses the writer, and the old path shortcut
requires the complete destination path. No table conversion, new index or
bulk rewrite is involved. A five-second lock timeout returns an empty
suggestion before changing rows. A PHP 8.5 test with another connection
holding the lock verified no new record. Allocation resumed after release.

Use the same CLI isolation and installed probe as above, with
MONIKER223_STEP unset. Run each case via MONIKER223_CASE.

- For race, use a fresh 12-digit lower-case hexadecimal MONIKER223_BATCH.
  Make an empty race223-<batch> directory in the private fixture root.
  Start eight processes with MONIKER223_WORKER set to 1 through 8, wait
  for all eight ready files and create go inside that directory. Join all
  processes before running check and cleanup. Require eight successes,
  eight owners and eight distinct names. Never share the race223 scope.
- For nested, leave gallery monikers empty in the private CMS. The real
  gallery metadata points at a connection-local temporary hierarchy. Two
  parks under different parents can both contain cafe. A sibling takes
  cafe-2. Renaming the original retains its alias. A third item takes
  cafe-3 and the item moving from the other park takes cafe-4. Both old
  paths still resolve to the original owners.

All eight combinations of the two engines and PHP 8.2–8.5 passed both
tests, for 64 concurrent allocations. This covers cooperating calls in
autocommit on one writer. It is not a uniqueness constraint for direct
SQL, manual overrides or independent servers. Existing duplicate data
is not repaired. The lock serializes typed allocations across the site,
so high-volume changes should be monitored for contention. The test
does not simulate process death between deprecation and insertion.

## Private package acceptance

Core payload 2f682e81, final installed probes a4848c7c and Hub 523462ab.
The Hub built an unsigned selection of 102 addons with 4,720 payloads.
Transliteration 10.01 used transliteration-10.x.tar with the revision
inside addon.inf. The same naming convention now covers Stealr and
Translation 10.01. The Stealr audit passed on all four PHP versions.
The per-runtime Transliteration package matched the full catalogue digest
and the audit rechecked all 44,636 stored non-ASCII mappings.

Use the isolated CLI prerequisites above for transliteration-223-package.php.
Place clean pre-change and candidate trees in oldcore223 and auditcore223
under the fixture root. Stage the matching 10.00 and 10.01 archives under
oldpkg223 and verified223/82/package respectively. Start with no registration
or files for this addon. The probe checks installed bytes against these
trees before upgrade and removal. Do not run it on customized installations.

On PHP 8.2 with intl omitted, old followed by upgrade registered the
candidate over the prior package. Each engine and PHP version then ran
check, remove, absent, install and check in independent processes. Native
intl remained available during removal. Without intl the fallback returned
only after installation. The final eight cross-engine sequences and 16 CGI
redirects passed on the reinstalled package. The disposable table ended at
24 original rows with no test rows. No signed package or deployment was made.
