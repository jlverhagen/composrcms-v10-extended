# W15 installed Thumbnail Editor and Image of the Day - December 15, 2026 Central

Four isolated Core alpha.31 restores used PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Both alpha.109 TAR digests matched the pinned manifest. All 40 installed files per restore matched the archive bytes after the test.

Each restore ran two installs, one setup request, two authenticated POSTs to the installed upload_crop_v1.2.php endpoint and four requests to save, read, switch and recheck the featured image. All 36 responses returned 200. FastCGI stderr was empty, CMS logs retained their starting bytes, and all databases stopped cleanly. No new PHP diagnostics or stack traces appeared.

## Results and limits

The editor cropped a 32 by 32 green area from each synthetic red and green PNG and JPEG. All eight thumbnails measured 16 by 16 with a green centre pixel. The originals retained their 96 by 64 dimensions but **all eight source SHA-256 hashes changed**. Keep #217 open and avoid using the editor on valued originals. The PHP 8.5 pilot stopped on the original hash equality assertion and is excluded from the count. The completed runs recorded both hashes and checked for subsequent changes separately.

The fixture added both image records through add_iotd and selected them in turn with set_iotd. Exactly one record was current. The current block displayed the expected title and thumbnail on selection and reread. The random block returned fixture markup. Source and thumbnail bytes stayed stable after the crop requests.

No shared site changes, user uploads, browser cropping controls or real attachment associations were involved. The editor remains unregistered on the shared site.

## Reproduction

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix imagesb, the [PHP fixture](probes/images-109-installed.php) and [driver](probes/images-109-installed.py). Use fresh isolated copies only. Run python3.11 probes/verify-points-109.py "$W" images on retained results. The source change report describes #217 and does not require a future editor to keep rewriting originals.
