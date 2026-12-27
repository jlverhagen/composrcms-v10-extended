# Static Export - Core #210

## Operator workflow

1. In Admin Zone Tools, select **Review static export** as a super-administrator. Old directory and stream URLs open this review. Leave closed sites closed. A closed site can show the review but cannot issue an approval or export.
2. List only public identifiers, separated by commas. The review URL can appear in history and access logs. The selection is unverified until the next step. No application settings change and no guest session is created. As with other CMS forms, the normal CSRF service may record a form token.
3. Choose **Verify guest access and review files**. The server reads exactly the proposed selection. One rejected item stops the request. Review every source, target, size and SHA-256 digest. No download starts yet.
4. Select the approval checkbox and request the TAR within five minutes, in the same cookie session and from the same IP. If interrupted, start a new review. No directory is created and existing exports are untouched. Old deployed handlers must be reviewed separately.

## Supported subset

- Up to 20 pages and 20 assets. Each field allows 1024 bytes and each name allows 160 bytes. A selection needs at least one page. Names such as `:welcome` and `site:news` describe exact zone and page pairs.
- Only default-language UTF-8 HTML and custom HTML fragments on a single installation with separate zones are eligible. The resolver must return the exact local file. Guest zone and page access are both required. Conditional page rules, session-required zones, redirects, safe mode, HTML processing hooks, unresolved translations and dynamic content are refused. This is a CMS permission check. It cannot infer restrictions imposed separately by a reverse proxy or web server. Do not export from deployments that rely on external access controls.
- Simple lowercase headings, paragraphs, lists, emphasis, blockquotes, preformatted text, code, divs, spans, breaks and rules are supported. No arbitrary attributes. For example, `<a href="/site/news.htm">News</a>` requires selecting `site:news`. The exporter rewrites this exact root-relative link convention to numbered local files. External URLs, scripts, styles, comments, forms, template syntax and unsupported markup stop the selection.
- For `<img src="/themes/default/images/banner.png" alt="Snow">`, select `themes/default/images/banner.png` separately. An image must be directly referenced by an eligible fragment. Only theme images and custom images in PNG, JPEG, GIF or WebP format with GD decoder support are accepted. Output is a still PNG. Metadata and animation are discarded. No broad filesystem traversal or remote requests occur.
- Regular files only. The exporter checks path components, hard links and open file identity. Page inputs are limited to 64 KiB each, images to 1 MiB each and 1,048,576 pixels with each side at most 2048 pixels. Combined output payload is capped at 4 MiB. Avoid concurrent local filesystem changes during export.

## Approval and archive

Verification and confirmation require POST and the active Core CSRF filter. A random nonce is bound to the member, session, timestamp, source paths, source hashes and exact generated output. Only a derived lookup key and normal token metadata are stored in the existing post_tokens table. Confirmation recomputes the selection under current permissions and claims one unused record with a conditional update. Abandoned records follow normal token expiry. No schema or engine change is needed.

The Core TAR writer stages regular files in memory. The exporter checks headers, checksums, payloads and end blocks before sending download headers. Names are generated as page-1.htm, page-2.htm and image-1.png, etc. The first page is the entry point. No PHP mailer, executable content, server directives, robots.txt, uploads, directory extraction or background worker is generated. Delivery can still be interrupted by the client or network. Discard partial files and review the selection again. Download approval is consumed before delivery. The dedicated download URL accepts a complete confirmation POST only. Automatic GET retries and range requests reaching the authenticated minimodule receive an empty HTTP 410 response.

## Private evidence

The isolated CLI probe requires an unused scratch path. Run it with `php docs/extended/probes/static-export-isolated.php "$PWD" "$scratch"` where the final path does not exist. It uses the real Core TAR writer and synthetic CMS services. Across PHP 8.2-8.5, 236 cases and 1,956 assertions passed. Python independently inspected all four archives and found identical bytes.

A separate network-isolated CLI bootstrap used a fresh Core checkout, the stock SQL schema, two synthetic HTML pages, one PNG and a synthetic administrator context. Core denied a page in the restricted site zone. Two root-zone pages passed. Each PHP version ran two competing downloads plus a replay against default MyISAM and a separate fresh experimental InnoDB database. Exactly one download succeeded per race. The native minimodule confirmation form also produced a readable TAR. All nine inspected downloads were identical. A session requirement added to the fixture zone after approval stopped delivery.

### Authenticated Chrome acceptance

A private PHP 8.5 FPM installation with MyISAM and a synthetic super-administrator displayed two pages and one PNG with sizes and digests. The required checkbox blocked unchecked submission. The loopback test bridge removed or substituted the security token on each POST stage. All four cases produced native CMS errors without an attachment. Administrator access and logout continued to work.

The bridge cut the 20,992-byte TAR after 10,496 bytes. Replaying the original POST failed. Before the dedicated route, Chrome retried with GET and saved an HTML review page. With the fix the retry returned HTTP 410 with zero bytes and Chrome reported a failed download. Fresh review and approval succeeded. A local browser file check matched the independently inspected response (SHA-256 98a212ad03ce92058e75ead5491a21e08bf2bcaacfeae0072d8fcc66fa0e929f). The archive contained only two regular HTML pages and the approved PNG. Reusing the completed approval failed.

This covers the private loopback configuration. Other clients, production proxies and site-specific access hooks remain outside this test. No shared installation changes, publication or mail delivery were involved.
