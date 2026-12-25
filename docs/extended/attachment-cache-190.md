# Attachment cache regression check

Use an isolated installation and synthetic documents. Keep the shared site and its settings unchanged. The policy uses the existing attachment reference classification. It applies to any file type delivered through the attachment handler, independently of the PDF viewer.

## Fixtures

1. Prepare a two-page PDF and a plain text file with distinct visible markers. Give each a single reference to an Admin Zone page. Add a separate unrestricted text attachment using the standard unrestricted reference.
2. Confirm the reference list before and after the run. Rendering an attachment tag on a public Comcode page can add a public reference, changing the expected result. Put the tag only on a restricted page. For the independent viewer check, use a disposable local HTML page embedding the viewer with the same attachment endpoint on every visit. Do not copy session parameters.
3. Use a fresh browser profile or a new private hostname for each batch. Leave browser caching enabled. Use the normal login and logout forms with a synthetic administrator. Never store cookies or full URLs in the report.

## Expected results

For each fixture request a full response and a separate byte range (bytes 0 through 7). Use a separate stable URL for the range by appending `&no_count=1`. Keep both URLs unchanged across logout. Check response headers and bytes, including the eight-byte range length.

| Attachment | Signed in | Signed out | Successful response cache policy |
| --- | --- | --- | --- |
| Admin-only PDF | 200 and 206 | 401 for both | private, no-store with expired Expires |
| Admin-only text | 200 and 206 | 401 for both | private, no-store with expired Expires |
| Unrestricted text | 200 and 206 | 200 and 206 | private with one-year Expires |

In Chrome, view both PDF pages and use Next. Leave the viewer, sign out, then reopen the same viewer URL in the same tab. Check that the server receives a new attachment request, denies access, and neither page marker is displayed. A guest request alone does not demonstrate the logout transition.

Repeat on PHP 8.2 through 8.5. The cache directive governs new responses. It cannot remove prior browser copies, downloaded files or an already displayed document. A redirect target controls its own response headers.
