# Custom Ratings #140

This Core candidate includes [the File upgrade guard](upgrade-9.md) and [Health Check](health-check-161.md). It changes Core feedback and its rating snippet. The addon files, global loader, schema and site configuration are unchanged.

## Configuration and storage

A partial sources_custom/feedback.php initializer may supply RATINGS_STRUCTURE and REVIEWS_STRUCTURE independently. Core preserves arrays and initializes missing or invalid structures to empty arrays. The example addon defines general, scenery, quality and art ratings for images, likes for catalogues__links and Informative and Insightful reviews for news. Sites without the addon retain their stock settings.

Keep the empty criterion as the general rating. Named criteria use the normalized feedback type and an underscore suffix for reads, repeat checks, replacements and removals. The snippet accepts only configured secondary names. The overall score averages populated criteria, so an old general-only score is not diluted by empty criteria. Existing records are untouched. Votes previously combined under the general key cannot be attributed retroactively.

Clear the persistent code override cache after addon installation or removal. Preserve any local feedback override. Check its configured keys before upgrading because previously ignored settings can take effect. No addon reinstall is required for existing installations.

## Private acceptance

Two unserved alpha.38 synthetic copies used private socket-only MariaDB instances and PHP CGI 8.2, 8.3, 8.4 and 8.5. The previous candidate cf17a3b9 reproduced the reset with the override loaded on all four versions. The fix passed both Core-after-addon and addon-after-Core installation orders. The native installer used the earlier unsigned Custom Ratings candidate (SHA-256 a0e285d8143dcf20ef754e84510fbd4d5310099684c943d2b37def4a91e210b9). Both files matched Git.

- Each patched stock and installed run covered 18 SQL and Tempcode combinations per runtime, including cold and warm reads, empty and populated ratings and three template choices.
- Native topic rendering selected the two news review criteria only with the addon. No review was posted.
- Four image scores remained distinct. Re-rating Quality and removing Art preserved General and Scenery. Repeat detection and cached scores updated in the same request.
- CGI POSTs through the native snippet handler rejected an unconfigured criterion, stored Quality and removed it. No synthetic rating rows remained. The CMS error log matched the original fixture.

Run [the probe](probes/custom-ratings-140.py) only as the disposable owner under unshare -n on a new mode-0700 /tmp/ratings140.* clone of the stopped #193 fixture with site, db, private.sock and a verified ratings.tar. Use python3.11 with stock, setup and verify in sequence. For pre-fix reproduction use baseline after setup on a separate old copy. The probe uses synthetic administrator sessions. Keep the entire copy unserved. It supersedes historical W15 probes that assert the reset or assign criteria manually.

Before closing, repeat with the signed consolidated artifacts and check interactive rating and review controls. Private CGI coverage excludes browser gestures, review submission, notifications and points accounting.
