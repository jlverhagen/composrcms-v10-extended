# Transifex replacement, offline imports (#220)

This operator tool compares one manually staged translation with an offline Core
copy. Keep the six legacy files excluded from publication. Do not run the old
integration. No CMS bootstrap, credentials, provider requests or writes are
needed for preview. The mapping is an operator assertion. A matching hash does not establish
provider ownership or permission to import.

Use a trusted, quiescent POSIX checkout and a separate private staging directory
(mode 0700), both outside the web root. Use canonical absolute paths. Run as the
unprivileged owner with no other writers. The tool checks paths and permissions
during inspection and does not lock files. Stage only a UTF-8 [strings] INI
(mode 0600) at STAGE/ORG/PROJECT/RESOURCE/LOCALE.ini. For example, with
/private/stage/example/demo/messages/es_ES.ini and a stock galleries.ini run

```
php -n docs/extended/tools/transifex-preview.php preview /private/core /private/stage example demo messages es_ES ES galleries
```

Use ASCII slugs, a non-EN uppercase CMS language and a lowercase file stem.
The English stock file is required. Custom English keys take precedence.
Target custom strings take precedence over stock translations. Metadata is
read separately in local files and refused in staged input. The restricted
format accepts # comments without equals signs, LF or CRLF and one key=value per line.
Literal escapes and additional equals signs are retained. Inputs are limited
to 1 MiB per file and 10,000 entries per section. Invalid inputs exit 1 with
no partial JSON.

Review the JSON key groups privately. Lowercase global settings are reserved.
Blank, missing, preserved, unchanged and conflicting values remain untouched.
Parameter checks compare numbered references including plural markers with
multiplicity, allowing reordering. Candidate means a proposed new string only.
Only candidates are added. Check the staged values directly before approval.
The operator is responsible for translation accuracy and context, including
strings used in attributes or scripts. Use trusted translations only.

## Restricted Comcode

For a root page use preview-page with the same arguments and a staged .txt
instead of .ini. Supply the page stem, for example 404. The source is the
custom English page if present, otherwise the stock English page. Existing
target pages are never replaced. Only root pages are supported.

The checker accepts simple balanced b, i, u, s, tt, sub, sup and highlight formatting and page titles,
with matching tag structure and line break counts per segment. Simple numbered
INI placeholders may move within a segment. Plurals, dynamic expressions,
HTML, attributes and richer markup need review. The stock 404 page has a
narrow exception for matching level-two titles and exact menu and main_search
lines in their original positions. No directives are executed. Individual
values are limited to 64 KiB in the general checker. This is a conservative
structural comparison, not a CMS renderer or a general content sanitizer.

## Confirm one offline import

Review groups, target, output_sha256 and preview_id. A null output means
there is nothing eligible to apply. Keep the original ID privately for recovery.
The ID covers both canonical roots, file hashes, mapping, mode, classification
and intended output. Use the entire hex ID from your own reviewed preview.
Never accept an ID or recovery file from a translation provider.

```
php -n docs/extended/tools/transifex-preview.php apply /private/core /private/stage example demo messages es_ES ES galleries --confirm "$ID"
php -n docs/extended/tools/transifex-preview.php rollback /private/core /private/stage --confirm "$ID"
```

For pages replace apply with apply-page. Run rollback only when restoring the
previous state. Pre-create an operator-owned target directory under lang_custom
or pages/comcode_custom for the target language. Use a private local Linux
filesystem with directory flock, fsync and atomic rename. Keep both roots
and destination directories under the same owner, with no group or world write
on the destination directory. Use the operator's normal group. Existing
overrides must be regular single-link files with mode 0600, 0640 or 0644.
New files use 0600. Use ordinary files without ACLs or extended metadata.
Renaming replaces the inode. The tool does not preserve timestamps or ACLs.

The tool locks both directories against cooperating importers, saves the
original bytes in STAGE/.translation-ID.json, syncs it, checks the preview
again, and publishes one complete file. Keep other writers stopped. Locks do
not serialize editors or the running CMS. Never point this at a live site.

After interruption inspect the destination against the original and output
hashes. If still original, retry the same confirmed apply with unchanged inputs
or cancel with rollback if the journal exists. If the output is present, the
write succeeded. Rollback can restore the original or remove the newly created
file without the staged input. Later edits block restoration. Retain the private
journal and .rolled-back marker together. A completed rollback consumes the ID
in that stage. Use a fresh private stage for a newly approved repeat import.
An abrupt stop may leave a hidden .translation- temporary file. Review it
privately after all writers stop. Never promote it manually.

## Private verification

```
python3 docs/extended/probes/transifex-220-preview.py /usr/bin/php /private/core
python3 docs/extended/probes/transifex-220-import.py /usr/bin/php /private/core
```

The import probe uses a disposable fixture, the stock CMS language reader
with filtering disabled and the stock 404 source. It interrupts a test copy
before and after publication. Provider acceptance, external caches and richer markup remain open.
See the [synthetic v3 workflow](transifex-220-provider.md) and [live integration follow-up #365](https://github.com/jlverhagen/composrcms-v10-extended/issues/365).

## Closed installation and cache maintenance

Keep the generic importer offline. For direct imports on a trusted, quiescent
private copy, run a fresh, operator-controlled CMS maintenance CLI after apply
and again after rollback. Load docs/extended/tools/transifex-cache.php after
the normal CMS bootstrap and call translation_refresh($stage, $id) for each
confirmed ID. It checks the private journal, installation roots, output or
restored digest, and closed status. It expires the affected language .lcd
and smart cache, or the corresponding root page entries, then uses the native
block cache reset (including local persistent and guest page caches). This
last step is site-wide. The helper refuses separate trees and active
persistent cache providers. With multilingual storage a page import affects
the named root page. An INI change can affect any compiled page through an
embedded language reference. The helper examines the page cache in batches
of 100, including other zones and themes. For each affected entry it expires
the selected locale while retaining shared title and body IDs when both
remain backed by another locale. If either would become unowned, the entire
derived cache entry is discarded for regeneration to prevent ID reuse.
The ordinary CMS timestamp and browser reload paths can rebuild
all theme rows for the page. They now expire the old title along with the
body. Existing orphan records are never swept. Keep the copy closed
after an interrupted refresh and repeat it before rendering in a new process.
Use normal CMS cache maintenance when deploying an updated Core because old
page rows may already contain the wrong language.

The single-language page cache stores one body per zone, page and theme.
Only the fallback locale now uses that cache in this storage mode. Other
locales use the normal uncached page renderer. This trades performance for
language isolation. Multilingual storage can cache each locale under shared page IDs.

## Private translation addon

Use one to 128 completed new-file imports in a single language, up to 8 MiB
total and 100 bytes per archive path. Use a clean language with no registry
hook. Previously existing overrides, changed files, repeated paths, mixed
languages and rolled-back records are refused. The tool never scans uploads
or includes local journals. Review the complete member list and digest.

```
php -n docs/extended/tools/transifex-preview.php package-plan "$CORE" "$STAGE" "$INI_ID" "$PAGE_ID"
php -n docs/extended/tools/transifex-preview.php package "$CORE" "$STAGE" "$INI_ID" "$PAGE_ID" --confirm "$SHA256"
```

The stage receives an unsigned, deterministic language_LANG-SHA256.tar with
the selected files, a fixed registry hook and addon.inf. No translator names
or provider values become PHP code. Keep attribution and licensing under
review before distribution. No upgrade or ownership transfer is implied.
Install only into a separate disposable destination after verifying all listed
paths and the addon ID are unused. Native addon installation has its own cache
maintenance and is separate from the direct import rollback journal.

The installed probe transifex-220-installed.php requires an isolated
/var/tmp/render220.XXXXXX/core copy with its own render220 database, db.sock
and closed site. It uses synthetic trial220 resources in EN and ZZ. Warm
fallback first, apply the translations, refresh both receipts, alternate ZZ
and EN requests, roll back, refresh and verify fallback. The install-package
case takes the reviewed digest after rollback and verifies the expected four
members before using the native installer. Require explicit PASS lines.
The probe renders through request_page from CLI without a web listener.

## Private multilingual regression (#220)

From a stopped, synthetic, single-language MyISAM fixture, make a separate
copy, verify its database directory and closure, and run Core's existing
enable_content_translation() there. Never toggle the configuration flag
alone. No automatic conversion is part of the translation utility.

Use an English trial220 page with distinct English220 and Español220 titles
and Original220Body and Nuevo220Body text. Warm EN and ZZ in separate
processes. Check the language override as well as the page. After each
confirmed refresh compare the EN rows before rendering ZZ. The body and
title rows must be rebuilt for ZZ only, unless Core detects a newer source
mtime and rebuilds the whole page. After both languages render, invoke the
installed probe with expire-test ZZ. It runs two evictions and checks the
exact translation row delta and absence of dangling title or body IDs.
Render in the opposite order. Roll back both inputs, refresh again and check
the English route, label and body. Reapply from a new stage. Repeat on
PHP 8.2 through 8.5. Keep the database closed throughout.

On the converted 207-table MyISAM copy, direct refresh, fallback after
rollback and reapplication passed on all four runtimes. Four consecutive
mtime changes produced no growth in the fixture's translated title and body
row count after the fix. Pre-fix stale titles were left alone. A second
unconverted copy passed import and rollback with alternating languages.
These are installed CLI checks. Remote cache backends and concurrent web
writers remain outside this maintenance workflow.

## Authenticated browser acceptance, 2026-12-28

Chrome through a loopback SSH forward, PHP 8.5, closed disposable CMS,
multilingual MyISAM, default theme, synthetic privileged reviewer. The private
router must serve Core's data/sheet.php and data/script.php alongside the
normal page entry points and static assets. Omitting them caused a missing
menu script and broken styling. The same tunnel rendered the menu correctly
once the two endpoints were served.

1. Use separate EN and ZZ tabs for trial220. Alternate keep_lang in one
   tab and reload the other. Check the document title, heading, body,
   bold, keyboard text, superscript, strike, subscript and highlight.
2. Before warming caches create a second English fixture page at
   pages/comcode/EN/label220.txt containing the following Comcode.

   ```
   [title]Fixture label[/title]
   {!trial220:TRIAL220}
   ```

3. Visit label220 in both languages. Roll back both confirmed resources,
   refresh both receipts and reload without clearing browser caches.
   Expect Original220 in both locales. Reapply from a new private stage,
   refresh, then expect Nuevo220 only in ZZ. Check that the authenticated
   Admin Dashboard still loads. Repeat rollback with warm caches.
4. For the installed CLI probe append label220 after the locale, for example
   translated ZZ label220 or baseline EN label220. Require the separate
   embedded label PASS line alongside the existing page assertion.

The initial rollback left Nuevo220 in the second compiled page even though
the standalone lookup returned Original220. After the refresh fix both pages
passed rollback and reapplication. All four PHP runtimes passed 80 assertions
in total across the translated, restored and reapplied runs, including 36
embedded labels. No dangling page body references were observed afterward.
The browser checks cover rendered CMS pages and dashboard access. Imports,
refreshes and rollback ran in the private operator CLI. No live provider,
external cache, mobile browser or customized theme acceptance is implied.

## Closure review for #220

Recommend closure only for the offline developer workflow and simulated v3
contract after merge and integrated verification. [Core #365](https://github.com/jlverhagen/composrcms-v10-extended/issues/365) carries
the live transport, secret handling, approved provider checks and attribution
review. No provider-backed compatibility or release readiness is claimed.

| Original requirement | Reviewed outcome |
| --- | --- |
| Replace retired API and hardcoded ownership | Explicit project, resource, locale and CMS mappings. No legacy defaults, cached PHP objects or provider credentials in the new CLI. The archived integration stays excluded. |
| Pagination and async exports | Synthetic requests exercise scoped lists, bounded retries, interruption and staging. An ambiguous submission stops. Recovery and duplicate prevention are local to one private batch. |
| Preserve translations | Explicit per-file confirmation, new keys and missing pages only, private journals and conditional rollback. Rich markup and conflicts require human review. |
| Generated artifacts | A separate confirmed operation builds a deterministic unsigned TAR from eligible new files. The registry is fixed code with validated paths. Distribution, upgrades and attribution approval remain separate. |
| CMS behavior | The only change outside docs/extended is in sources/site.php. Nonfallback locales bypass the single-language compiled page cache. Multilingual page eviction includes titles across themes. No schema or storage-engine changes. |

The final code at 2a19bf54 passed all 12 private suite runs (preview, import
and synthetic v3 on PHP 8.2 through 8.5) with networking isolated. Installed
and browser evidence above covers the earlier CMS changes. The synthetic
adapter was exercised against fixture trees. No live transport was used.

After merge compare the integrated tree to the reviewed candidate, run all
three isolated probes on each supported PHP version and verify that the six
legacy payloads remain excluded. Reassess installed evidence if executable
files differ. Record the resulting revision and scope before closing #220.
Keep the shared installation and release process separate from that decision.
