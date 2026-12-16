# W15 installed coverage for Hub alpha.109

[December 15 acceptance decision](php-w15-decision-2026-12-15.md) records 64 bounded workflow passes. See the decision for the remaining holds and release follow-up.

See [W16](php-w16-published-2026-12-15.md) for the subsequent alpha.32 and alpha.111 releases. This table preserves the earlier alpha.109 comparison. Updated December 15, 2026 Central. December 14 baseline from Core audit 45e276b0, shared Core alpha.31, Hub 120fdeff. This index covers all 101 selected addons and 4,689 payload references. The 16 exclusions and deferred mobile SDK remain outside the selection. W15 stays open under #36. The table records evidence scope, not 101 full integration passes.

## Release comparison

The [comparison](probes/w15-compare-109.py) verified both sets of package digests against their catalogues and compared names and contents including addon.inf. The alpha.108 entries matched the signed catalogue at 4e40e002. The alpha.109 entries matched 120fdeff. The only removals were addon_publish, cloudinary and composr_homesite. Of the retained addons, 97 had identical member contents. This comparison ignores archive headers. The other four had five changed files.

- Better Mail changed mail.php and SwiftMailer Base64ContentEncoder.php.
- Free Article Import, Gallery Syndication and Sortable Tables each changed one PHP file.

All four changed packages passed the initial published replay. All 101 selected addons have direct alpha.109 installed evidence. NuSearch reproduced a wrong result that passed only after a private correction. Matching bytes alone cannot establish workflow coverage.

## Installed batches

Count each addon once, in its first batch. Requests include documented baseline and candidate checks. The newsletter batch also exercised Better Mail, already counted in the first row.

| Evidence | Newly covered addons | Requests |
| --- | ---: | ---: |
| [Initial published replay](php-w15-installed-31-2026-12-14.md) | 7 | 108 |
| [Additional published replays](#published-replays) | 12 | 124 |
| [Points and profile comments](php-w15-points-comments-109.md) | 4 | 120 |
| [Usergroups and avatars](php-w15-groups-109.md) | 3 | 44 |
| [Referrals and purchases](php-w15-shop-109.md) | 3 | 68 |
| [Shoutr](php-w15-shout-109.md) | 1 | 72 |
| [Disastr and Stealr](php-w15-rewards-109.md) | 2 | 36 |
| [Pages and regions](php-w15-pages-109.md) | 3 | 40 |
| [Newsletter](php-w15-news-109.md) | 2 | 40 |
| [Languages](php-w15-languages-109.md) | 4 | 116 |
| [Combined Comcode page](php-w15-mixed-109.md) | 5 | 52 |
| [Installed media](php-w15-media-109.md) | 4 | 112 |
| [Search and community blocks](php-w15-discovery-109.md) | 4 | 44 |
| [Catalogue and member maps](php-w15-maps-109.md) | 3 | 32 |
| [Banner workflows](php-w15-banner-109.md) | 2 | 32 |
| [Downloads](php-w15-downloads-109.md) | 2 | 32 |
| [Quiz and crossword](php-w15-quiz-109.md) | 2 | 32 |
| [Thumbnail Editor and Image of the Day](php-w15-images-109.md) | 2 | 36 |
| [Bantr, Jestr and Trickstr](php-w15-community-109.md) | 3 | 36 |
| [Booking and Calendar from 6am](php-w15-calendar-109.md) | 2 | 48 |
| [Classified Ads and Custom Ratings](php-w15-classified-109.md) | 2 | 32 |
| [Buildr, Comcode HTML Whitelist and Member Filedumps](php-w15-world-109.md) | 3 | 36 |
| [Health Check, Install Profile Generator and Meta Toolkit](php-w15-admin-109.md) | 3 | 48 |
| [PSDS, Purrrr and Related Members](php-w15-seeds-109.md) | 3 | 28 |
| [Remote Content Grabber, Reported Content and Static Export](php-w15-reports-109.md) | 3 | 52 |
| [Tester, Testing Platform and Theme Debug](php-w15-devtools-109.md) | 3 | 148 |
| [Twitter Support, Under18s, User Simple CSV Sync and WebDAV](php-w15-syncdav-109.md) | 4 | 56 |
| [Remaining installed checks and NuSearch comparison](php-w15-lastnine-109.md) | 9 | 72 |
| [NuSearch baseline and candidate](php-w15-nusearch-109.md) | 1 | 232 |
| [Related Members candidate replay](php-w15-related-109.md) | 0 | 208 |
| [Install Profile Generator candidate](php-w15-profile-safe-109.md) | 0 | 52 |
| [Install Profile Generator Wizard destinations](php-w15-profile-wizard-109.md) | 0 | 52 |
| [Configured external database sign-in](php-w15-external-configured-109.md) | 0 | 32 |
| **Total** | **101** | **2,272** |

## Published replays

Twenty independent copies of stopped W16 alpha.31 upgrades ran on PHP-FPM 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each package was checked against the signed alpha.109 digest and compared with the installed payload. All 124 accepted requests returned HTTP 200, with empty stderr, no new PHP diagnostics or traces, 17-byte CMS logs and clean shutdowns.

| Group | Requests per PHP | Files per PHP | Exercised paths |
| --- | ---: | ---: | --- |
| early31 | 13 | 39 | Activity Feed, Ad Success, Amazon Affiliate Sales, cached Analysr and configured Antispam Question |
| pair31 | 3 | 27 | Alternate Emoticons registry, theme lookup and GD decode of 26 images |
| social31 | 4 | 58 | Facebook SDK and markup, synthetic Locations Catalogues distances and searches |
| render31 | 4 | 277 | GeSHi and Image Slider cold and repeated output |
| bill31 | 7 | 23 | Community Billboard lifecycle, synthetic Composer autoload and invalid durations |

The new #109 test created a real list profile field on each private database after checking the absent-field case. Separate requests read blank, wrong, Unicode, correct and repeated correct answers. The member check, exclusive flag, list, count and offset agreed. No shared fields or identities changed.

The first 8.2 Alternate Emoticons harness relied on implicit registry loading from the retired publication helper. It stopped on a missing class. The corrected fixture explicitly loads the registry and checks its own metadata. All four fresh standalone runs passed. Exclude the first copy. A malformed local verifier expression was corrected before checking the retained outputs. No production edits, public provider interactions, shared uploads or upgrades.

## Shared registration and outstanding work

The [registration check](probes/w15-registrations-109.py) read the retained post-upgrade database dump and compared its 156 distinct addon rows to live registry filenames for the selected set. All 71 selected registrations agreed. Of these, 68 matched every published file. Preserve the two local variations and the deliberately absent NuSearch indexer. Of 30 unregistered addons, 28 had no payloads and two (Facebook Support and User Mappr) shared some paths. Do not install all 30 based on file counts.

- NuSearch #185 is complete for the tested PHP scope. The shared indexer remains paused under #184. The corrected candidate ran only in disposable copies.
- External Database Login #152 passed configured direct login and session persistence after a Core sitemap dependency fix. The shared Chrome sign-in and session check passed on PHP 8.2. Keep #151 separate.
- Install Profile Generator #166 passed private review, TAR import, [Wizard completion](php-w15-profile-wizard-109.md) and persisted state checks. [Browser delivery passed](php-w15-profile-browser-109.md) after a single-file update. The Exact classification below describes the earlier inventory.
- Related Members passed private viewer and cache checks. Keep #81 for package and performance follow-up. Top Posters #80 remains a functional and fixture follow-up.
- Keep #277 separate for retained bundled archive inventory. No shared archive refresh. Preserve all 33 pending uploads and earlier fixtures.
- W15 acceptance covers the recorded PHP paths. Keep release and functional work under #36. Do not treat synthetic provider responses, demo coverage or separate functional follow-ups as live integration results.

## Inventory

Same and Changed compare alpha.108 with alpha.109. Exact means every referenced file matched on the shared site. Earlier links include scoped evidence and historical limitations. For older six-package replays see the [alpha.108 handoff](php-w15-resume-2026-12-06.md#signed-hub-alpha108-published-and-replayed---2026-12-13-central). See also [Newsletter fallback](php-newsletter-nojs-2026-12-14.md), [Trickstr and Bantr](php-w15-status-2026-12-13.md) and [the initial profile streams](php-w15-profile-stream-2026-12-14.md).

| Addon | Files | Contents | Shared | Installed evidence | Scope note |
| --- | ---: | --- | --- | --- | --- |
| `activity_feed` | 28 | Same | Exact | [alpha.109](#published-replays) |  |
| `ad_success` | 3 | Same | Exact | [alpha.109](#published-replays) |  |
| `alternate_emoticons` | 27 | Same | Unregistered | [alpha.109](#published-replays) |  |
| `amazon_affiliate_sales` | 4 | Same | Exact | [alpha.109](#published-replays) |  |
| `analysr` | 2 | Same | Exact | [alpha.109](#published-replays) |  |
| `antispam_question` | 2 | Same | Exact | [alpha.109](#published-replays) |  |
| `bankr` | 6 | Same | Exact | [alpha.109](php-w15-lastnine-109.md) | Synthetic points, [Earlier](php-w15-bankr-installed-2026-12-05.json) |
| `banner_click_points` | 2 | Same | Exact | [alpha.109](php-w15-banner-109.md) | Repeat awards #259, [Earlier](php-w15-banner-click-points-installed-2026-12-06.json) |
| `bantr` | 10 | Same | Exact | [alpha.109](php-w15-community-109.md) | Private challenge and reward, [Earlier](php-w15-status-2026-12-13.md) |
| `better_mail` | 229 | Changed | Unregistered | [alpha.109](php-w15-installed-31-2026-12-14.md) | [Newsletter MIME](php-w15-news-109.md) |
| `booking` | 43 | Same | Exact | [alpha.109](php-w15-calendar-109.md) | Demo scope, unpaid only, [Earlier](php-w15-booking-installed-2026-12-06.json) |
| `browser_bookmarks` | 3 | Same | Exact | [alpha.109](php-w15-pages-109.md) | Admin Zone attachment, [Earlier](php-w15-browser-bookmarks-installed-2026-12-06.json) |
| `browser_detect` | 4 | Same | Exact | [alpha.109](php-w15-mixed-109.md) | Combined page, [Earlier](php-w15-browser-detect-installed-2026-12-06.json) |
| `buildr` | 113 | Same | Exact | [alpha.109](php-w15-world-109.md) | World helpers and map, [Earlier](php-w15-buildr-installed-2026-12-06.json) |
| `calculatr` | 2 | Same | Exact | [alpha.109](php-w15-mixed-109.md) | Combined page, [Earlier](php-w15-calculatr-installed-2026-12-06.json) |
| `calendar_from_6am` | 5 | Same | Exact | [alpha.109](php-w15-calendar-109.md) | Day routes and week helper, [Earlier](php-w15-calendar-from-6am-installed-2026-12-06.json) |
| `challengr` | 5 | Same | Exact | [alpha.109](php-w15-quiz-109.md) | Module scoring and points, [Earlier](php-w15-challengr-installed-2026-12-06.json) |
| `charity_banners` | 24 | Same | Exact | [alpha.109](php-w15-banner-109.md) | Seed filename #262 and height #123, [Earlier](php-w15-charity-banners-installed-2026-12-06.json) |
| `classified_ads` | 17 | Same | Exact | [alpha.109](php-w15-classified-109.md) | Demo scope, no checkout, [Earlier](php-w15-classified-ads-installed-2026-12-06.json) |
| `columns` | 4 | Same | Exact | [alpha.109](php-w15-mixed-109.md) | Combined page, [Earlier](php-w15-columns-installed-2026-12-06.json) |
| `comcode_flip_tag` | 5 | Same | Exact | [alpha.109](php-w15-mixed-109.md) | Combined page, [Earlier](php-w15-flip-installed-2026-12-06.json) |
| `comcode_html_whitelist` | 6 | Same | Local | [alpha.109](php-w15-world-109.md) | Local configuration preserved, [Earlier](php-w15-whitelist-installed-2026-12-06.json) |
| `community_billboard` | 20 | Same | Unregistered | [alpha.109](#published-replays) |  |
| `composer` | 3 | Same | Unregistered | [alpha.109](#published-replays) | Synthetic loader only #254 |
| `composr_tutorials` | 1454 | Same | Exact | [alpha.109](php-w15-lastnine-109.md) | Cache and carousel, [Earlier](php-w15-tutorials-installed-2026-12-06.json) |
| `content_oop_api` | 2 | Same | Exact | [alpha.109](php-w15-maps-109.md) | Catalogue queries, [Earlier](php-content-oop-alpha105-installed-2026-12-10.json) |
| `content_read_tracking` | 3 | Same | Unregistered | [alpha.109](php-w15-installed-31-2026-12-14.md) |  |
| `crosswordr` | 11 | Same | Exact | [alpha.109](php-w15-quiz-109.md) | One-word grid and cache, [Earlier](php-w15-crosswordr-installed-2026-12-07.json) |
| `custom_ratings` | 2 | Same | Exact | [alpha.109](php-w15-classified-109.md) | Conditional consumer only #140, [Earlier](php-w15-custom-ratings-installed-2026-12-07.json) |
| `data_mappr` | 10 | Same | Local | [alpha.109](php-w15-maps-109.md) | Shared override preserved, [Earlier](php-data-mappr-alpha105-installed-2026-12-10.json) |
| `directory_protect` | 2 | Same | Exact | [alpha.109](php-w15-lastnine-109.md) | Full and partial text, [Earlier](php-w15-directory-protect-installed-2026-12-07.json) |
| `disastr` | 15 | Same | Exact | [alpha.109](php-w15-rewards-109.md) | Points Store purchases, [Earlier](php-w15-status-2026-12-13.md) |
| `downloads_carousel` | 3 | Same | Exact | [alpha.109](php-w15-downloads-109.md) | Visibility review #145, [Earlier](php-w15-downloads-carousel-installed-2026-12-07.json) |
| `downloads_followup_email` | 6 | Same | Exact | [alpha.109](php-w15-downloads-109.md) | Delivery disabled, [Earlier](php-w15-downloads-followup-installed-2026-12-07.json) |
| `ebay_store` | 4 | Same | Exact | [alpha.109](php-w15-lastnine-109.md) | Inert widget, [Earlier](php-w15-ebay-store-installed-2026-12-07.json) |
| `extended_media_rendering` | 4 | Same | Exact | [alpha.109](php-w15-media-109.md) | Server rendering, [Earlier](php-w15-extended-media-installed-2026-12-07.json) |
| `external_db_login` | 8 | Same | Exact | [alpha.109](php-w15-lastnine-109.md) | [Configured direct login #152](php-w15-external-configured-109.md), [Earlier](php-w15-guest-provider-2026-12-14.md) |
| `facebook_support` | 51 | Same | Unregistered | [alpha.109](#published-replays) | Local SDK and markup only |
| `free_article_import` | 3 | Changed | Unregistered | [alpha.109](php-w15-installed-31-2026-12-14.md) |  |
| `gallery_syndication` | 22 | Changed | Unregistered | [alpha.109](php-w15-installed-31-2026-12-14.md) |  |
| `geshi` | 264 | Same | Unregistered | [alpha.109](#published-replays) |  |
| `getid3` | 86 | Same | Exact | [alpha.109](php-w15-media-109.md) | Server rendering, [Earlier](php-alpha30-acceptance-2026-12-14.md) |
| `giftr` | 42 | Same | Exact | [alpha.109](php-w15-shop-109.md) | #153, [Earlier](php-w15-giftr-installed-2026-12-07.json) |
| `google_search` | 8 | Same | Exact | [alpha.109](php-w15-discovery-109.md) | No live service claim, [Earlier](php-w15-google-search-installed-2026-12-07.json) |
| `group_points` | 7 | Same | Exact | [alpha.109](php-w15-points-comments-109.md) | #159, [Earlier](php-w15-group-points-installed-2026-12-08.json) |
| `health_check` | 72 | Same | Exact | [alpha.109](php-w15-admin-109.md) | Four read-only sections #161, [Earlier](php-w15-health-check-installed-2026-12-08.json) |
| `idolisr` | 7 | Same | Exact | [alpha.109](php-w15-points-comments-109.md) | Gift and ranking, [Earlier](php-w15-idolisr-installed-2026-12-08.json) |
| `image_slider` | 13 | Same | Unregistered | [alpha.109](#published-replays) |  |
| `image_syndication` | 39 | Same | Unregistered | [alpha.109](php-w15-installed-31-2026-12-14.md) |  |
| `installprofile_generator` | 3 | Same | Exact | [alpha.109](php-w15-admin-109.md) | [Private candidate #165/#166](php-w15-profile-safe-109.md), [Earlier](php-w15-native-profile-2026-12-14.md) |
| `iotds` | 31 | Same | Exact | [alpha.109](php-w15-images-109.md) | Current and random blocks, [Earlier](php-w15-status-2026-12-13.md) |
| `jestr` | 13 | Same | Exact | [alpha.109](php-w15-community-109.md) | Request-local filters, [Earlier](php-w15-jestr-installed-2026-12-08.json) |
| `language_ES` | 131 | Same | Exact | [alpha.109](php-w15-languages-109.md) | Page cache #170, [Earlier](php-w15-language-packs-installed-2026-12-08.json) |
| `language_TA` | 115 | Same | Exact | [alpha.109](php-w15-languages-109.md) | Page cache #170, [Earlier](php-w15-language-packs-installed-2026-12-08.json) |
| `less` | 87 | Same | Exact | [alpha.109](php-w15-installed-31-2026-12-14.md) |  |
| `locations_catalogues` | 7 | Same | Unregistered | [alpha.109](#published-replays) |  |
| `mediaelement` | 15 | Same | Exact | [alpha.109](php-w15-media-109.md) | Server rendering, [Earlier](php-w15-mediaelement-installed-2026-12-09.json) |
| `member_comments` | 4 | Same | Exact | [alpha.109](php-w15-points-comments-109.md) | #174, [Earlier](php-alpha28-core-installed-2026-12-10.json) |
| `member_filedumps` | 5 | Same | Exact | [alpha.109](php-w15-world-109.md) | Synthetic files only #176, [Earlier](php-w15-member-filedumps-installed-2026-12-09.json) |
| `mentorr` | 5 | Same | Exact | [alpha.109](php-w15-points-comments-109.md) | #178, [Earlier](php-alpha28-chooser-browser-2026-12-10.json), Chooser retest #265, see also [initial checks](php-w15-mentorr-installed-2026-12-09.json) |
| `meta_toolkit` | 15 | Same | Exact | [alpha.109](php-w15-admin-109.md) | Schema text only, no SQL execution, [Earlier](php-w15-meta-toolkit-installed-2026-12-09.json) |
| `multi_domain_login` | 3 | Same | Exact | [alpha.109](php-w15-lastnine-109.md) | URL generation only, [Earlier](php-w15-multi-domain-login-installed-2026-12-09.json) |
| `newsletter_no_members` | 2 | Same | Exact | [alpha.109](php-w15-news-109.md) | Daily and catch-up #182, [Earlier](php-w15-newsletter-no-members-installed-2026-12-09.json) |
| `nusearch` | 9 | Same | Held | [alpha.109](php-w15-nusearch-109.md) | Published CRC defect, candidate passed, PHP #185 complete, shared indexer held #184, [Earlier](php-nusearch-alpha105-installed-2026-12-10.json), [archive comparison](php-w15-lastnine-109.md) |
| `openid` | 12 | Same | Exact | [alpha.109](php-w15-lastnine-109.md) | Provider-free forms, [Earlier](php-w15-openid-installed-2026-12-12.json) |
| `pagination_protection` | 2 | Same | Exact | [alpha.109](php-w15-lastnine-109.md) | Parameter cap, [Earlier](php-w15-pagination-protection-installed-2026-12-12.json) |
| `password_censor` | 11 | Same | Exact | [alpha.109](php-w15-lastnine-109.md) | Explicit tags, [Earlier](php-w15-password-censor-installed-2026-12-12.json) |
| `pdf_viewer` | 403 | Same | Exact | [alpha.109](php-w15-media-109.md) | Server rendering, [Earlier](php-w15-pdf-viewer-installed-2026-12-12.json) |
| `pointstore_to_main` | 3 | Same | Exact | [alpha.109](php-w15-shop-109.md) | #193, [Earlier](php-w15-pointstore-main-installed-2026-12-12.json) |
| `psds` | 16 | Same | Exact | [alpha.109](php-w15-seeds-109.md) | Image types, [Earlier](php-w15-psds-installed-2026-12-12.json) |
| `purrrr` | 83 | Same | Exact | [alpha.109](php-w15-seeds-109.md) | 40 seeded boxes, [Earlier](php-w15-purrrr-installed-2026-12-12.json) |
| `referrals` | 17 | Same | Exact | [alpha.109](php-w15-shop-109.md) | #198, [Earlier](php-w15-referrals-installed-2026-12-13.json) |
| `related_members` | 3 | Same | Exact | [alpha.109](php-w15-seeds-109.md) | [Viewer and cache candidate](php-w15-related-109.md), #81, [Earlier](https://github.com/jlverhagen/composrcms-v10-extended/issues/81) |
| `remote_content_grabber` | 2 | Same | Exact | [alpha.109](php-w15-reports-109.md) | Offline saved rewrites #200, [Earlier](php-w15-remote-content-grabber-installed-2026-12-13.json) |
| `reported_content` | 5 | Same | Exact | [alpha.109](php-w15-reports-109.md) | Synthetic report threshold #202, [Earlier](php-w15-resume-2026-12-06.md#reported-content---bounded-installed-acceptance-complete-2026-12-13) |
| `shoutr` | 7 | Same | Exact | [alpha.109](php-w15-shout-109.md) | Core polling fix in alpha.32, #204, [Earlier](php-w15-resume-2026-12-06.md#shoutr---bounded-installed-acceptance-complete-2026-12-13) |
| `show_group_avatars` | 2 | Same | Exact | [alpha.109](php-w15-groups-109.md) | #206, [Earlier](php-w15-resume-2026-12-06.md#show-group-avatars---installed-php-checks-complete-2026-12-13) |
| `simplified_emails` | 3 | Same | Exact | [alpha.109](php-w15-news-109.md) | Loopback MIME, [Earlier](php-w15-resume-2026-12-06.md#simplified-emails---installed-rendering-complete-2026-12-13) |
| `sortable_tables` | 13 | Changed | Exact | [alpha.109](php-w15-installed-31-2026-12-14.md) |  |
| `static_export` | 4 | Same | Exact | [alpha.109](php-w15-reports-109.md) | Two-file archives #210, [Earlier](php-w15-resume-2026-12-06.md#static-export---bounded-installed-checks-2026-12-13) |
| `stealr` | 7 | Same | Unregistered | [alpha.109](php-w15-rewards-109.md) | Private only #212, [Earlier](php-w15-resume-2026-12-06.md#stealr---isolated-installed-selection-checks-2026-12-13) |
| `tag_cloud` | 3 | Same | Exact | [alpha.109](php-w15-discovery-109.md) | Guest and admin tags, [Earlier](php-w15-blocks-2026-12-14.md) |
| `tester` | 18 | Same | Unregistered | [alpha.109](php-w15-devtools-109.md) | Null assignments #215, [Earlier](php-w15-resume-2026-12-06.md#tester---installed-php-85-fix-and-replay-2026-12-13) |
| `testing_platform` | 463 | Same | Unregistered | [alpha.109](php-w15-devtools-109.md) | Four selected suites, [Earlier](php-w15-resume-2026-12-06.md#testing-platform---selected-installed-suites-2026-12-13) |
| `theme_debug` | 5 | Same | Unregistered | [alpha.109](php-w15-devtools-109.md) | CSS analysis and picker #75, [Earlier](php-w15-resume-2026-12-06.md#theme-debug---installed-read-only-css-analysis-2026-12-13) |
| `thumbnail_editor` | 9 | Same | Unregistered | [alpha.109](php-w15-images-109.md) | Source changes #217, [Earlier](php-w15-resume-2026-12-06.md#thumbnail-editor---installed-gd-compatibility-2026-12-13) |
| `top_posters` | 2 | Same | Exact | [alpha.109](php-w15-discovery-109.md) | Ranking only #80, [Earlier](php-w15-blocks-2026-12-14.md) |
| `translation` | 5 | Same | Unregistered | [alpha.109](php-w15-languages-109.md) | Offline cache #221, [Earlier](php-w15-resume-2026-12-06.md#translation---installed-offline-acceptance-2026-12-13) |
| `transliteration` | 179 | Same | Unregistered | [alpha.109](php-w15-languages-109.md) | Private fallback, [Earlier](php-w15-resume-2026-12-06.md#transliteration---installed-icu-and-fallback-acceptance-2026-12-13) |
| `trickstr` | 17 | Same | Exact | [alpha.109](php-w15-community-109.md) | Fresh and repeat replies, [Earlier](php-w15-resume-2026-12-06.md#trickstr---lazy-mysqli-connection-fix-2026-12-13) |
| `twitter_support` | 10 | Same | Unregistered | [alpha.109](php-w15-syncdav-109.md) | Offline setup only, [Earlier](php-w15-resume-2026-12-06.md#twitter-support---installed-setup-and-tls-verification-2026-12-13) |
| `under18s` | 2 | Same | Unregistered | [alpha.109](php-w15-syncdav-109.md) | Synthetic membership #227, [Earlier](php-w15-resume-2026-12-06.md#under18s---installed-conversr-membership-checks-2026-12-13) |
| `unslider` | 17 | Same | Unregistered | [alpha.109](php-w15-mixed-109.md) | Combined page, [Earlier](php-w15-resume-2026-12-06.md#unslider---installed-block-and-comcode-rendering-2026-12-13) |
| `user_mappr` | 10 | Same | Unregistered | [alpha.109](php-w15-maps-109.md) | Shared override preserved, [Earlier](php-w15-resume-2026-12-06.md#user-mappr---installed-guest-map-and-profile-fields-2026-12-13) |
| `user_simple_csv_sync` | 9 | Same | Unregistered | [alpha.109](php-w15-syncdav-109.md) | Private import and export #84, [Earlier](php-w15-resume-2026-12-06.md#user-simple-csv-sync---installed-import-and-export-fixes-2026-12-13) |
| `usergroup_field_match` | 2 | Same | Unregistered | [alpha.109](php-w15-groups-109.md) | #235, [Earlier](php-w15-resume-2026-12-06.md#usergroup-field-match---installed-conversr-checks-2026-12-13) |
| `usergroup_intersection` | 2 | Same | Unregistered | [alpha.109](php-w15-groups-109.md) | #237, [Earlier](php-w15-resume-2026-12-06.md#usergroup-intersection---installed-conversr-checks-2026-12-13) |
| `webdav` | 170 | Same | Unregistered | [alpha.109](php-w15-syncdav-109.md) | Read-only root requests, [Earlier](php-w15-resume-2026-12-06.md#webdav---installed-root-requests-and-missing-user-agent-2026-12-13) |
| `wordpress_style_page_children` | 2 | Same | Unregistered | [alpha.109](php-w15-pages-109.md) | Reordered previews, [Earlier](php-w15-resume-2026-12-06.md#wordpress-style-page-children-world-regions-and-youtube-channel---2026-12-13) |
| `world_regions` | 9 | Same | Unregistered | [alpha.109](php-w15-pages-109.md) | Saved profile fields, [Earlier](php-w15-resume-2026-12-06.md#wordpress-style-page-children-world-regions-and-youtube-channel---2026-12-13) |
| `youtube_channel_integration_block` | 12 | Same | Unregistered | [alpha.109](php-w15-discovery-109.md) | Offline empty playlist, [Earlier](php-w15-resume-2026-12-06.md#wordpress-style-page-children-world-regions-and-youtube-channel---2026-12-13) |

## Reproduction

Run the comparison with the prior cached package directory, new release directory, signed canonical addons.json and an output JSON path. Expected comparison SHA-256 is 1f700fc1bf53c01596159a9406555b08336df4792a09d31b1fa949fe864dc163. Use the registration check only with the corresponding private installed31 backup directory and site root.

Use Python 3.11 with assertions enabled. Run [the generator](probes/w15-coverage-109.py) with the probes directory and an empty private directory. Its root pair is early31. Each subdirectory supplies another fixture and driver. Prepare fresh GROUP-NN-SUFFIX copies from stopped fresh-roles-NN-quick-w16 copies using the [isolation procedure](php-w15-early-2026-12-14.md#private-installs). Supply the alpha.109 release files under signed/ for each driver, the sibling Hub pin 120fdeff and private site/check.php from fixture.php. Use only private sockets and disabled networking, OPcache and mail. No existing Composer manifest, lockfile or vendor directory is permitted in the Composer copy.

The [verifier](probes/w15-verify-109.py) accepts the active workspace and private coverage109 directory. Results per clone are in the workspace under its name. Driver logs are in coverage109 for early31, coverage109/final/pair31 for the standalone emoticons run and coverage109/GROUP otherwise. Suffixes are cpf109 for early31, pub109b for pair31 and pub109 otherwise. Preserve all original and corrected copies.
