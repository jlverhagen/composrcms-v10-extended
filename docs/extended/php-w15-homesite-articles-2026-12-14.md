# Homesite exclusion and Free Article Import - December 14 Central

## Homesite #97

The owner excluded composr_homesite from future Extended catalogues. Retain the source, historical packages and existing installations. The [registry](../../sources_custom/hooks/systems/addon_registry/composr_homesite.php) lists legacy release, download and custom upgrade services plus Demonstratr hosting, a forum override, error explanations, sponsors and site-specific pages. GitHub and Extended Hub handle the distribution needs. No replacement hosting or sponsor service was requested. The published TAR matched all 63 source files. No Homesite deployment, installer, cron, publishing or hosting script was run.

No remaining reviewed package declares Homesite required. Tutorials recommends it. Meta Toolkit and the spelling test have repository-specific checks. The Testing Platform's legacy demonstratr and sensible_git_branches tests still require the Homesite environment and are outside the selected suites. Do not run the deployment test as an acceptance workaround.

| Inventory | Selected | Files | Excluded | Deferred |
| --- | ---: | ---: | ---: | ---: |
| Published alpha.108 | 104 | 4,772 | 13 | 1 |
| Next consolidated batch | 101 | 4,689 | 16 | 1 |

The three removals are addon_publish, cloudinary and composr_homesite. Keep #129 deferred. Confirm both pilot sources and canonical membership after publication. Shared alpha.30 and the published signatures remain unchanged.

## Free Article Import

The three-file alpha.108 package passed full-width CSV imports on four private W13 quick clones. PHP 8.5 returned HTTP 500 on a blank CSV line with an undefined array key 1 at the original line 89. The [entry script](../../data_custom/free_article_import.php) now skips blank lines, fills omitted trailing fields and guards missing parser matches. It rejects malformed URLs, unsupported providers, invalid dates and incomplete article data before inserting news. A first guard-only pilot still returned the CMS default warning status 500. The final version explicitly sends 400 for these invalid inputs.

The final package changed only the entry script. Each of PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 passed eleven direct FastCGI requests. These included installation, the empty header, four imports in one request, database verification, repeat import with zero inserts, stable ID verification, four controlled HTTP 400 responses and a final unchanged-ID check. Across 44 requests there were 16 synthetic news records and 16 expected rejections. No new PHP diagnostics or stack traces. The four CMS logs stayed at 17 bytes and databases stopped cleanly. The shared 761-path inventory retained only the 13 known line-ending differences. Newer fixtures passed and shared log windows retained prior totals.

One local article exercised quoted CSV, UTF-8 and heading removal. Three category-and-URL rows used six synthetic cached documents for EzineArticles, ArticlesBase and ArticleTrader. Network isolation prevented external access. No claim of current provider availability, browser login or live scraping. Retain all synthetic data. No shared imports.

## Replay

Follow the [private setup](php-w15-early-2026-12-14.md#private-installs) on stopped W13 quick clones named articles31-82-f through articles31-84-f and articles31-85-e. Use the [fixture](probes/free-article-installed.php) as site/check.php and the [driver](probes/free-article-installed.py) in private result directories. The fixture creates a session for the synthetic W01Admin only in the guarded disposable CMS. Use the alpha.108 reference TAR in signed, candidate Core under policy/pinned and its rebuilt TAR under policy/tars. Preserve each result directory with restricted access. The original manifest CSV is saved above the disposable web root before adding synthetic input. The driver calls the installed importer directly.

[GeSHi and Image Slider](php-w15-slider-geshi-2026-12-14.md) passed private installed PHP rendering checks on all four versions. Both quotas now 70 GiB. Next review image_syndication and gallery_syndication with private fixtures. Keep #36 open and NuSearch held.
