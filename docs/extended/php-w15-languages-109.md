# W15 Spanish and Tamil page caching

December 14 Central. Twelve independent W16 Core alpha.31 copies ran on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All 116 FastCGI requests returned 200 with empty stderr, header-only CMS logs, clean database shutdowns and no new PHP diagnostics or traces. Each copy installed language_ES, language_TA, translation and transliteration from Hub alpha.109. The driver checked the pinned manifest, package digests and 430 installed files.

## Same page name across languages

The fixture created Spanish and Tamil Comcode files with the same page name and different markers. Requests selected ES, TA, ES and TA in sequence. The native Save label followed each language in every series.

| Series | Requests per PHP | Page body returned |
| --- | ---: | --- |
| langb, original single-language mode | 9 | ES, ES, ES, ES |
| langm, native multilingual conversion | 10 | ES, TA, ES, TA |
| langf, same conversion without intl | 10 | ES, TA, ES, TA |

The baseline explicitly checks the previously observed limitation. A Tamil interface alone does not guarantee a Tamil page body. Only the disposable multilingual copies ran enable_content_translation. This exercised the native conversion and subsequent requests on synthetic databases. No shared settings, schemas or engines changed. Keep #170 open for translation quality and browser review.

## Offline checks

The test seeded six persistent translation_cache entries for English to Spanish and Tamil, with distinct values for plain, HTML block and inline contexts. Local language metadata and an offline request option avoided provider access. The installed symbol returned the expected context and language markers across requests and the cache retained six rows. Keep #221 open for provider and cache lifecycle work. No live translation request or linguistic accuracy claim.

All series generated cafe-au-lait from CAFÉ au lait. The fallback series additionally required intl to be absent, checked the loaded function came from the installed addon and verified CAFÉ became CAFE. An initial pilot stopped before the language assertions completed. The accepted fixture loads and checks the default key before supplying the offline value.

## Reproduction

Use the [private W16 setup](php-w15-points-comments-109.md#reproduction-and-limits) with fresh synthetic copies only. This fixture converts the private database and writes its local configuration. Never use on the shared site. Use the [fixture](probes/languages-109-installed.php) and [driver](probes/languages-109-installed.py) unchanged for langm. Apply one patch with `patch --fuzz=0 -p0` to a separate copy of the pair for each variant.

- [Single-language baseline](probes/languages-109-single.patch) skips conversion.
- [Fallback](probes/languages-109-fallback.patch) requires a separate PHP_INI_SCAN_DIR for each private FPM version containing the normal configuration except 20-intl.ini.

After shutdown run `python3.11 probes/verify-points-109.py "$W" languages`. Keep raw output private.
