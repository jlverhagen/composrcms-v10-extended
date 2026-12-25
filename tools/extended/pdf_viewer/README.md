# PDF.js 6.5.438 for the optional PDF viewer (#190)

Core tracks the complete addon payload. Normal builds require no network fetch or staging. These steps reproduce it for comparison. Use an empty disposable work area. Do not run it against an installed site. Obtain [Mozilla's legacy distribution](https://github.com/mozilla/pdf.js/releases/download/v6.5.438/pdfjs-6.5.438-legacy-dist.zip) and keep the archive outside the checkout. Run from the root of a disposable Core checkout.

```sh
python3.11 tools/extended/pdf_viewer/stage.py ../pdfjs-6.5.438-legacy-dist.zip ../payload
diff -qr ../payload/data_custom/pdf_viewer data_custom/pdf_viewer
mkdir ../archives
SOURCE_DATE_EPOCH=1798175345 php ../hub/hub/publisher/build_addon_tars.php "$PWD" "$(cd ../archives && pwd)" pdf_viewer
```

The output directory must be new. The script verifies the pinned archive checksum before writing. It stages the release in a version-specific directory with upstream licences, maps, locale resources and support files. The upstream sample PDF is omitted. The upstream viewer HTML loads a local stylesheet. The outer page keeps the legacy viewer URL and passes same-origin HTTP(S) documents to a nested viewer. Relative paths resolve against the installation root. External HTTP(S) documents become links. No cross-origin proxy is provided. The wrapper requests disabled PDF scripting and XFA through the viewer options on startup. These settings do not grant or enforce document access.

Compare the registry and MEDIA_PDF.tpl too. The source tree drops the old distribution. No installed files are automatically removed. Review TRANSITIONS.md before upgrading.

## Before distribution

- Test a private packaged CMS installation, including a nested base path, attachment access for guests and authorized members, galleries, Comcode, invalid URLs and permission changes. Review redirects and avoid sending private URL fields to external origins.
- Verify server MIME handling for modules and WebAssembly, site CSP, keyboard navigation, localized labels, narrow screens and non-Chromium clients. Include mixed-language, image and font fixtures. Confirm viewer options independently.
- Plan an upgrade and rollback that preserves customizations, refreshes cached templates and accounts for old payloads. Do not remove files based solely on their directory.
- Use Hub draft #136 to replace the historical 403-file Hub audit assumptions with versioned package evidence before any catalogue change. Keep publishing separate from testing.

## Private signed upgrade review (2026-12-25)

**Hold distribution.** These results describe the earlier staging overlay. The reviewed archive at the fixed rehearsal epoch has SHA-256 `2e363d74fd232016169b28d8b57724786172567ca9f83271e527a21dc530dd29`. The sorted file manifest has SHA-256 `b6bc072348bdd3fc0e756cb566d51852ff6bc4f9ba8501eb89bb4875d28ec3d6`. Actual publication timestamps may change the TAR digest. Review and pin the actual publication candidate before preparing any migration plan. See [TRANSITIONS.md](TRANSITIONS.md).

- Used a disposable source, locally staged read-only TARs, Hub catalogue builder and signer, independent Core snapshot approval and stock Extended Admin Zone review/confirmation. Version 10 appeared for both packages. The newer signed snapshot selected the changed archive. The UI did not identify it as a newer version. All 419 selected files installed, including three shared paths. The combined ownership set still has 819 paths.
- PHP 8.2 through 8.5 produced identical staged TARs and verified the signed snapshot and package. Installed browser acceptance used PHP 8.5 and MyISAM. No production keys, published feeds, remote download or automatic update were exercised.
- The inner viewer uses no-referrer and restricts document connections to its own origin, blob and data. External URLs remain ordinary links. Checked local redirects, query parameters, mixed Spanish and Tamil text, image content, public and restricted attachments and normal logout. Chrome and Firefox ESR showed a visible fallback on a blocked cross-origin redirect. A manual link may still navigate away. The link label is English. Error messages come from PDF.js. Chrome reported disablePreferences=true, enableScripting=false and enableXfa=false after load through the wrapper. Direct access to the upstream viewer does not use that wrapper configuration.
- Stock PHP server sent JavaScript and WebAssembly MIME types. Verify the target server, site CSP, caches, older direct asset links, theme overrides and additional device coverage before distribution. No Safari, Edge or native mobile claim.

Keep the historical W15 audit reproducible. It asserts exactly 403 paths and a historical two-file delta. Use a distinct current-version audit for the new registry and full reviewed selection. Verify the complete canonical and pilot catalogues, release provenance, signed remote transport, same-version update presentation and rollback on the actual release input. Retain explicit opt-in quarantine and keep publication separate.
