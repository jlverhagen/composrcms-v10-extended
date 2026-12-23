# Meta Toolkit in Extended

Core #180 retains the developer addon. These changes take effect when the updated files are installed. They do not alter existing installations remotely.

## Cleanup and file review

Sign in as a super administrator before opening `data_custom/cleanout.php`. A GET with no selection shows help. Choose one query parameter below. The preview lists site table names only. No action button, cleanup password, destructive mode or row export is provided. Old POST submissions return HTTP 405.

| Selection | Interpretation |
| --- | --- |
| `?scope=logs` | Historical flushable mask, including caches and some activity tables |
| `?scope=aggressive` | Additional historical flags, potentially including invoices, gifts and preferences |
| `?scope=attachments` | Attachment and reference tables |

Flags can be incomplete or outdated. Never use this list as a deletion plan. Account for separate forum storage, translation rows, file references, retention requirements and addon ownership. Verify a restore from independent file and database backups before any manual maintenance.

The legacy filename `delete_alien_files.php` now provides a CLI inventory. Supply one or more local path lists, one relative file path per line. Use the installed Core payload and each installed Hub addon version. Obtain the paths from independently verified package contents, excluding archive wrappers and metadata. For example, from the installation root:

```sh
php delete_alien_files.php /private/core-paths.txt /private/addon-paths.txt
```

The tool combines path lists. It does not verify signatures or file contents. It skips symbolic links and treats custom directories, themes, uploads, configuration and other protected locations as preserved. Unlisted means absent from the supplied lists. It does not mean obsolete. Never feed the output into a shell. Keep reports private.

## Installation and builds

Both legacy headless install functions now return false. Callers relying on the old installer must handle failure. The ad hoc upgrade page only explains the change. No live configuration rename, installer request, indexing test or upgrade generation is offered by these entry points. Use the separately approved Extended Core and Hub build workflows. They do not automatically migrate local edits.

## Reports

- The Admin Zone `string_scan` report compares physical INI keys by filename. Core, base custom and site custom definitions are read in that order, with later keys overriding earlier ones. Missing, explicitly empty and extra keys are different signals. A language fallback can still work with a missing key. Extra keys may be addon-owned. Unreadable files and symlinks are skipped. Usage categories remain historical estimates. This does not certify translations, parse every dynamic caller or replace the #170 inventory.
- Table ownership is inferred from literal declarations and a static relationship map. Unmatched tables are grouped under Core or CNS. The schema output models InnoDB for diagrams. It is unsuitable for restoration, migration or application to a live database. MyISAM stays the default.
## Selective exports

Use the Admin Zone Tools menu as a super administrator. Form token protection must be active. Choose one table or approved folder, preview it, then explicitly confirm the download. Opening an old URL with query parameters does not generate a download. No export grants are given to other users.

**SQL.** The selection comes from site database metadata. The export includes every column, potentially including sensitive member data. It uses Core's SQL writer and configured driver without DROP statements. Related tables, separate forum databases, triggers, views and site files are not added automatically. Limit each operation to 10,000 rows and 32 MiB of SQL. This limits output, not peak memory for a single batch of wide rows. The Core writer may relax PHP execution limits. Use offline database tools for large datasets.

**TAR.** No folders are approved by default. A site operator can configure narrow upload paths in the site's existing local configuration, for example:

```php
$SITE_INFO['meta_export_folders'] = array('uploads/galleries/public_collection');
```

Only relative paths below `uploads/` with alphanumeric, underscore or hyphen directory names are offered. Do not approve a folder that mixes private and public data. Review every listed file. Dot files and selected executable, key, configuration, SQL and backup extensions are omitted. Hidden directories, links, unreadable entries and paths that do not fit USTAR stop the export. Empty directories are not archived. Limits are 1,000 entries including directories, 8 MiB per file and 32 MiB total payload before TAR padding.

**Recovery.** Keep the source quiescent during preview and export. The confirmation compares the SQL row count or the file inventory and metadata, not a locked snapshot or a content hash. Downloads are staged in a temporary stream. Treat interrupted downloads as incomplete. Keep sensitive downloads outside web roots. Verify SQL only in a new empty private database with matching character settings and compare all expected rows, nulls and indexes. Inspect TAR paths before extracting into an empty private directory and compare file bytes. Retain independent full backups. Neither format provides a full-site restore.

## Regression checks

From a disposable checkout on a system supporting symlinks, run the following with each supported PHP CLI. The Python drivers create and remove temporary synthetic fixtures.

```sh
python3 tools/extended/test_meta_toolkit.py --php php85
python3 tools/extended/test_meta_language_report.py --php php85
python3 tools/extended/test_meta_exports.py --php php85
```

For installed acceptance use only an isolated package installation and synthetic accounts. Check the guest refusal, all preview scopes, old POST refusal, disabled legacy upgrade page, language reports, table report and schema text. Check configuration and fixture preservation. Never execute diagram-model SQL. Test selective data exports only with synthetic content and empty disposable restore targets.
