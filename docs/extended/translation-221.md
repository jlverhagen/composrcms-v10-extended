# Translation addon review (#221)

This is the assistive Google Translation addon. The offline Transifex tools
and #365 have separate lifecycles.

## First pass

- Tempcode keeps the original argument as supplied. Continue to escape the
  original for its display context. Only use the symbol in HTML text positions.
  The direct plain PHP result is still text and needs caller-side escaping.
- HTML modes decode one layer of entities and render the translation as text.
  Tags returned by the provider or found in a historical row appear literally.
  Only CMS wrappers and attribution supply markup. Auto-detected source
  uses the target language alone. Explicit source retains the mtfrom label.
- Invalid contexts, malformed language identifiers and invalid UTF-8 fall
  back to the original. Local limits are 16 KiB input and 64 KiB translation
  in bytes. These are application checks, not transport or billing limits.
- With the existing configured key, a cache hit uses the local result without
  consulting provider metadata. The existing schema and rows are unchanged.

## Administrator and reader consent

In Admin Zone, open Setup > Configuration > Site options >
Internationalisation. **Allow readers to request Google translations**
defaults to off. The existing Google key serves other Core features and
does not enable the addon. An absent option, unavailable cURL, missing
key or inactive CMS form protection prevents new requests. Disabling the
option leaves cached translations intact. Clear affected page and block
caches after updating templates or configuration.

Use PROVIDE_WITH_TRANSLATION only in uncached, display-only areas that
permit a details element and a form, outside other forms. For inline
translations the review itself still needs room for a block. The route
must accept a same-page POST without performing unrelated actions. Do not
embed this control in private messages, restricted content or shared
cached output. The offer is bound to the current reader and session.

A cache miss offers a ten-minute review. The form displays the outgoing
text and target and explains the shared site cache. HTML modes strip tags
and decode entities once. This is not a reliable visible-text extractor.
Review the exact preview for hidden text or sensitive data. The addon
reconstructs the content from the current symbol on POST. It checks the
reader, page, source, target, context, text and native form token before
any metadata fetch or translation. Explicit requests can translate ASCII
text into English. Direct PHP translate_text calls are now cache-only.

A consumed approval cannot be used again after a failed call. Reload and
review again to retry. The claim uses twelve rotating, locked local files
under safe_mode_temp containing expiry minutes and signatures only.
Each bucket holds at most 1,024 claims. A busy or unavailable bucket stops
the request. This assumes a stable shared filesystem with flock and fsync.
Do not clear it while approvals are outstanding. This is a duplicate guard,
not a billing quota. Separate approved requests can still incur charges.
Metadata and translation each use a fixed HTTPS destination, a header for
the key, no redirects or automatic retries, a three-second connect timeout,
an eight-second overall timeout and a 256 KiB response cap.

## Remaining work before approval

Review quotas, metadata failure caching, exact cache matching, access,
retention, uninstall behavior and attribution. The existing translation
table stores the original input and response and has no automatic expiry.
The separate Core language editor keeps its own behavior. Repeat packaged
installation, Tempcode, administrator settings, browser and cache checks on
closed disposable sites. No live service or billing acceptance is implied.

Run the isolated probe with the PHP tokenizer enabled, an absolute checkout
and a fresh private scratch directory. Use synthetic data without networking.

```sh
php docs/extended/probes/translation-isolated.php "$CORE" "$SCRATCH"
```
