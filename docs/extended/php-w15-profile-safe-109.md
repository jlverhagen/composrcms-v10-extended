# Install Profile Generator, private candidate for #165 and #166

The generator produces a deliberately minimal starter profile. Use a fresh destination and trusted archives only. Installation profiles execute PHP. Check for an existing mycustomprofile hook before importing. Review the destination Wizard's addon list and page layout. The Wizard can rewrite pages and panels.

- Only super administrators can review and download. A POST must match the current profile digest. A changed export returns a new review.
- The fixed title, hook ID and metadata contain no site identity. No configuration enumeration, current-settings hooks, installed addon lists or forced removals. The destination Wizard supplies its own addon defaults.
- Only a non-default forum_posts_per_page string from 1 through 100 can be applied, and only over the destination default. No free-form settings are supported.
- Only an entire single main_news block with a quoted max from 1 through 100 on the root default-language start page is supported. Both news and its news_shared dependency must be installed at source. Retain both at destination. Custom pages take precedence. Duplicate blocks, unsupported pages and options, panels, other zones and translations are omitted. Omission means no block preselection.

## Installed replay

Four network-isolated alpha.31 restores with separate databases and PHP-FPM sockets ran 13 requests each. The [fixture builder](probes/profile-safe-109-fixture.sh) uses the native generator probe, the signed alpha.109 TAR and the candidate minimodule staged as candidate.php. Verify the three published payloads before substituting that single file. Run [the verifier](probes/verify-points-109.py) with the private workspace root and safeprofile. Retain only the final safeprof4 batch in the totals.

1. Install, seed synthetic settings including a backup password, mail address and quoted multiline site name, and obtain an authenticated Admin Zone review.
2. Download twice, compare both extracted members and lint the PHP. Change the page to duplicate blocks and the preference to 101. Submit the old review and require another review. Download the restricted result. All 12 TARs excluded the synthetic marker.
3. Import the original reviewed TAR via install_addon. Submit Wizard steps 3, 4 and 6 with form tokens. Check discovery, selection and the selected main_news position. Parse all six methods, load the hook through the CMS and check the max string. Invoke install_code on the disposable database. A custom value of 42 survived and a default value became 37. The destination name and closed state survived.
4. All 52 responses returned 200. No PHP diagnostics, FastCGI stderr or CMS error log growth. All private database processes shut down and sockets were gone.

The test exercised server routes directly through FastCGI. [Separate destinations subsequently completed the Wizard](php-w15-profile-wizard-109.md). Browser download remains open under #166. No shared export, package publication, Hub change or deployment. The published alpha.109 generator still has the previous behavior. Keep shared export paused.
