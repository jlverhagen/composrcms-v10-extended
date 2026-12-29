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

The checker accepts simple balanced b, i and u formatting and page titles,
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
before and after publication. Provider acceptance, installed CMS rendering,
cache handling, richer markup, transport and archive generation remain open.
