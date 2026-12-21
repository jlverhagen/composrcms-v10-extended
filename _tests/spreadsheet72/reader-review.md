# Private XLSX reader and import review

## Current boundary

Workbook::read accepts a bounded local file in a private, stable directory. It handles a single visible worksheet and emits text values. It does not evaluate formulas, render formatting, interpret dates or open external targets. A local path check cannot protect a file in a directory where another writer can replace it. Keep the source immutable during validation. Never accept a client-supplied filesystem path.

The reader uses ZIP streams and incremental XML callbacks. It checks the archive part list, advertised sizes, mandatory relationships, XML roots and actual size and CRC of parsed streams. It rejects DTD and other declaration markup, disables external entity resolution in its own parser and requires UTF-8 XML. Keep the CMS entity loader policy intact. Unused style, theme, core and app property parts are not parsed. The optional Calc custom-properties part must be correctly linked, typed and empty. See [client interoperability](client-interop.md). A successful read does not certify the original archive for redistribution.

Only direct text or supported rich runs can supply a string. Reject mixed representations, stray non-whitespace in sheet data, missing run text, misplaced formatting text and ambiguous Excel escape sequences. This intentionally rejects some valid workbooks. Leading zeroes survive in text cells. Numeric formats are not reapplied. Hidden rows and filtered rows are not a selection mechanism.

## Resource limits

| Limit | Current reader |
| --- | --- |
| Local archive and sum of declared unpacked sizes | 64 MiB each |
| One part | 32 MiB |
| XML depth and attributes per element | 48 and 64 |
| Rows, columns and cells | 100,000, 256 and 1,000,000 |
| Shared strings | 500,000 |
| Cell and row text | 32,767 bytes and 1 MiB |
| Expanded cell text | 64 MiB |

The row spool also stores 10 header bytes per row and up to 255 separators per row. Budget for the input, shared text and index, row spool and concurrent requests separately. PHP peak allocation does not measure all native ZIP/XML allocations. Entry checks happen after ZIP open and attribute checks after tokenization. Retain process memory, time and private scratch limits before considering untrusted uploads. The short-write tests exercise refusal and cleanup. They do not establish a production concurrency budget.

## Member import decision

The existing admin_cns_members::_import_csv path checks mass_import and normalizes line endings in small uploads before queuing import_member_csv. That transformation can damage a binary workbook. The existing CSV task builds member lookup maps, can fall back from ID to username and applies member changes as it goes. Do not pass XLSX through that path or feed a converted workbook to it automatically. Existing CSV behavior stays unchanged.

MemberPreview::compare is an offline comparison against a supplied synthetic snapshot. Run `php _tests/spreadsheet72/preview.php` on each supported PHP. It accepts only the pilot's exact ID and Username header, consecutive rows and strictly increasing canonical positive signed 32-bit IDs. It compares names exactly and returns aggregate counts after success. A different name or unknown ID never implies permission to edit or create an account. The preview has no persistence, upload, session or apply route. Its input map is suitable only for bounded fixtures. It is not included in the addon.

Workbook::read stages parsed rows before callbacks, but a callback or spool read can fail during replay. Before enabling real imports:

1. Agree on the supported fields and create/update policy. Require explicit identity matches, conflict reporting and a user-visible dry run. Do not infer accounts from a fallback name.
2. Check mass_import, Admin Zone access, target permissions and CSRF on submission. Recheck the acting member at execution and confirmation. Bind the validated plan to the owner, immutable source, mapping, expiry and target state.
3. Validate every row before writing. On MyISAM, use durable per-row progress, idempotent operations and a tested recovery plan for interrupted writes and side effects. Do not promise transactional rollback or automatically retry ambiguous changes.
4. Verify failure cleanup, permission revocation, simultaneous edits, resource limits and independent reader interoperability before distribution. No import of passwords, groups or other sensitive fields is authorized by this preview.
