# Private PDF viewer staging for #190

This prototype leaves the shipped addon and signed catalogue unchanged. Use an empty disposable work area. Do not run it against an installed site. Obtain [Mozilla's legacy distribution](https://github.com/mozilla/pdf.js/releases/download/v6.5.438/pdfjs-6.5.438-legacy-dist.zip) and keep the archive outside the checkout. Run from the root of a disposable Core checkout.

```sh
python3.11 tools/extended/pdf_viewer/stage.py ../pdfjs-6.5.438-legacy-dist.zip ../payload
cp -R ../payload/. .
mkdir ../archives
php ../hub/hub/publisher/build_addon_tars.php "$PWD" "$(cd ../archives && pwd)" pdf_viewer
```

The output directory must be new. The script verifies the pinned archive checksum before writing. It stages the release in a version-specific directory with upstream licences, maps, locale resources and support files. The upstream sample PDF is omitted. The upstream viewer HTML loads a local stylesheet. The outer page keeps the legacy viewer URL and passes same-origin HTTP(S) documents to a nested viewer. Relative paths resolve against the installation root. External HTTP(S) documents become links. No cross-origin proxy is provided. The wrapper requests disabled PDF scripting and XFA through the viewer options on startup. These settings do not grant or enforce document access.

The staging overlay only changes the disposable registry and files. The Hub tar builder uses the new registry. Check all 419 paths against the staged versions, excluding only the generated addon.inf. Old assets may remain in the disposable checkout and must not be included in the new archive.

## Before distribution

- Test a private packaged CMS installation, including a nested base path, attachment access for guests and authorized members, galleries, Comcode, invalid URLs and permission changes. Review redirects and avoid sending private URL fields to external origins.
- Verify server MIME handling for modules and WebAssembly, site CSP, keyboard navigation, localized labels, narrow screens and non-Chromium clients. Include mixed-language, image and font fixtures. Confirm viewer options independently.
- Plan an upgrade and rollback that preserves customizations, refreshes cached templates and accounts for old payloads. Do not remove files based solely on their directory.
- Replace the historical 403-file Hub audit assumptions with versioned package evidence before any catalogue change. Keep publishing separate from testing.
