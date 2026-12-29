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

## Remaining work before approval

A configured key can still trigger automatic requests on cache misses. Do
not use this development snapshot with real content or credentials. Establish
consent and permitted content scope before changing the ASCII heuristic.
Review request authentication, timeouts, quota and response limits, error
handling, language metadata expiry, cache access, exact matching, retention,
uninstall behavior and attribution. The separate Core language editor also
uses the key setting. Preserve its configuration. Repeat native installation,
Tempcode, browser and cache acceptance on closed disposable installations.

Run the isolated probe with the PHP tokenizer enabled, an absolute checkout
and a fresh private scratch directory. Use synthetic data without networking.

```sh
php docs/extended/probes/translation-isolated.php "$CORE" "$SCRATCH"
```
