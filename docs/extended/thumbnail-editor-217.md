# Thumbnail Editor #217 - private development checks

Core runtime [b0808203](https://github.com/jlverhagen/composrcms-v10-extended/commit/b08082036e63b964fa605d226e603860780b03e3) with Hub main `4971d75ff8210ca187db26aa3192cb039e20ec62`. This is a development checkpoint. Keep #217 open.

## Behavior

The editor uses original pixel coordinates. GET and crop preview generate in-memory images. Only a confirmed save can replace the separate existing thumbnail. The source is never the save destination. The preview selection includes the record, file hashes, output dimensions and crop coordinates. The editor checks them again on save and stages the encoded thumbnail in the destination directory before rename.

- Attachments require Admin Zone access and a unique matching local attachment pair. The attachment owner needs attachment access. Super-administrators may manage verified pairs.
- File Dump uses a separate ownership rule. Require Admin Zone access, File Dump page access, upload permission, and one matching folder and filename row owned by the editor. Even a super-administrator must own that file. The output must be an existing auto-thumbnail derived from the local source URL and requested width. An arbitrary File Dump file cannot be selected as output.
- This pass supports plain local PNG and JPEG filenames, including simple nested File Dump folders. It declines animated PNG, other formats, ambiguous paths, missing targets, links, and source-as-thumbnail fallbacks. Limits are 12 MiB per input, 12 megapixels, 8192 pixels per input side and 1024 per output side, subject to available memory.

## Private verification

- Run the Hub `hub/tests/run_thumbnail_editor_audit.py` with historical commit `b57b8590cb3ba3f3b516d820a4eb2d273a946b7c` available. The [isolated probe](probes/thumbnail-editor-isolated.php) retains the legacy checks for historical code and delegates the current implementation to [the new checks](probes/thumbnail-editor-217.php). PHP 8.2 through 8.5 each passed 46 cases and 222 assertions. All four nine-file archives matched.
- The private stock MyISAM installation used the native addon installer on PHP 8.5 with mail disabled and a network-isolated database. All PHP versions used that installation. With the [private bootstrap](probes/thumbnail-editor-installed-bootstrap.php) in the disposable site, stage [the new workflow](probes/thumbnail-editor-217-installed.php) as `test.php` in the parent of the site root. Use only the isolated fixture database and synthetic members. The older W15 installed verifier expects a source rewrite and is historical evidence only.
- Each PHP-FPM version exercised `png`, `jpg`, `filedump` and `foreign` using the installed endpoint body and real CMS services after bootstrap. The 12 authorized cases preserved 1200 by 600 originals, wrote 16 by 8 thumbnails in the expected format and checked a green crop pixel. Four other-owner attempts were denied with both files unchanged. The workflow sets a synthetic member and simulates the form stages in one request. It does not establish authenticated browser or cross-request acceptance.

## Remaining review

Verify real browser navigation and independent requests, native attachment URLs and encoded names, form accessibility and theme overrides. Review shared references, thumbnail cache refresh, global cleanup policy, concurrent external edits and interrupted writes. The legacy script files remain packaged for now but the new editor does not load them. No real images or shared installation were used. No approval to publish or merge #217 is implied.
