# Core #72 - isolated XLSX experiment

This directory is a test project. Do not publish its files, register them with the catalogue, or merge them into the installer. The existing excel_support exclusion stays in force. No dependency on the old Spout fork or change to Core make_csv is required.

## Contract

Workbook::write accepts an iterable of rows and a writable stream. It generates a single worksheet with inline text cells. There is no automatic coercion to numbers, dates or formulas. Use strings to preserve significant digits. Null and false cast to empty text, true to "1". Unsupported XML characters and Excel escape tokens are rejected. The sheet and ZIP are spooled before copying to the caller. Use a new private output, check completion and only then publish the result. A failure during the final stream copy can leave incomplete bytes.

Workbook::read accepts a trusted local path and a callback receiving a one-based row number and an array of raw strings. It parses the ZIP streams incrementally with PHP ext-xml, with the external entity handler rejecting requests. No library call changes the global entity loader. Rich string runs are concatenated. Shared strings and their offsets use two temporary files. Missing cells before a populated column become empty strings. Skipped rows are represented by their row numbers. The reader validates the content types and workbook links for the worksheet and shared string table. Rows are staged to a third temporary stream. Callbacks start only after the parsed parts pass XML, length and CRC checks and the row spool flushes and rewinds. An I/O error during replay or a callback exception can still interrupt delivery. The caller must stage application changes and roll back on error. Never apply rows directly to live member records.

MemberExport::convert accepts a separate completed Core UTF-8 CSV stream at offset zero. It preserves the source order and headers. It is for trusted task output only. The CSV parser does not impose a hard per-record input bound before parsing. MemberExport::prepareDownload returns a rewound, completed XLSX stream plus attachment headers. The caller handles authorization, closes the stream and must avoid sending headers until preparation succeeds. No existing export route calls it.

## Test profile

- PHP 8.2-8.5, 64-bit, ext-zip and ext-xml. Writable private temporary storage is required. Allow up to 64 MiB of row text plus 10 bytes and up to 255 separators per row for the replay spool, in addition to shared strings, their index and source/output storage.
- One visible conventional sheet1 worksheet, unencrypted package with a limited part list. No additional sheets, formulas, macros, external workbook targets, charts, drawings, comments, embedded objects or format interpretation. Styles, theme and property payloads are ignored. This is a data reader, not a package sanitizer or a complete OOXML validator.
- Up to 64 MiB archive and aggregate uncompressed data, 32 MiB per part, 64 MiB expanded cell text, 1 MiB per row, 32,767 UTF-8 bytes per cell, 100,000 rows, 256 columns, 1,000,000 cells and 500,000 shared strings. These are experimental caps. Some apply at different stages, so reaching one can prevent reaching another.
- No anonymous upload handler or live data import. No general XLS, HTML, PDF, callback or metadata compatibility claim. The adapter has no independent sort. Core's existing non-ID sorting may materialize a full result and must be reviewed separately.

## Reproduce in a new private scratch directory

Set LAB to this directory's absolute path. Use a separate interpreter per runtime. Python interoperability fixtures use openpyxl 3.1.5 and XlsxWriter 3.3.5 outside the CMS.

```sh
python3 "$LAB/interop.py" fixtures
python3 "$LAB/interop.py" large xlsxwriter.xlsx large.xlsx
php -d error_reporting=-1 -d memory_limit=32M "$LAB/probe.php" 50000
php -d error_reporting=-1 -d memory_limit=16M "$LAB/large.php" large.xlsx
php -d error_reporting=-1 "$LAB/adapter.php" output.xlsx
python3 "$LAB/interop.py" verify output.xlsx
python3 "$LAB/fixture.py" sheet72_fixture.tar
```

On Linux with Bash, test short writes using only child process file limits. Use the large fixture generated above. Do not set limits on the server or a persistent PHP pool.

```bash
php "$LAB/spool.php" prepare control.xlsx
( trap '' XFSZ; ulimit -f 64; LC_ALL=C php "$LAB/spool.php" limited control.xlsx large.xlsx )
```

The archive is a private two-file fixture (registry and Workbook only). Run only in a new offline disposable CMS with a dedicated database. Verify no conflicting files or previous registrations. Bootstrap the Admin Zone addon and abstract file manager APIs, install the archive with install_addon and check registration in a fresh request. Test the installed class against probe72, the independent workbooks and Core CSV under separate PHP-FPM pools. Compare the original XMLReader ZIP open before and after each run. Test the legacy disabled-loader condition in a separate request. Keep the test harness outside distributed application paths. Never ship a lifecycle endpoint.

Before release, independently review parser/resource bounds, malicious and malformed document handling, staging on late failure, temporary storage exhaustion and cleanup, text encoding and unsupported-format UX. Verify browser download and import boundaries, actual permission and opt-in filters, pagination, sorting, packaged lifecycle coverage beyond the private two-file fixture, upgrades over existing installations, recovery and package integrity. Require a separate decision on legacy feature parity and distribution. Passing the test project alone cannot authorize reintroduction.
