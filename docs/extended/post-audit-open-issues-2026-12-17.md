# Open work after the PHP 8.2–8.5 audit

December 17, 2026 | Core c9197d2dd | Hub main and installer audit 8e4d9a8

The GitHub open-issue inventory contains 84 Core and 2 Hub issues, excluding pull requests. The PHP compatibility tracker [#36](https://github.com/jlverhagen/composrcms-v10-extended/issues/36) is closed. The remaining tickets cover functional acceptance, policy, integration and replacement decisions. This review uses issue descriptions and the latest available discussion. The proposed actions below do not represent completed tests or new release requirements.

## Recommended sequence

1. Finish the group avatar follow-up, then replay #80 and #81 together using the current signed versions. Inventory the shared fixtures again before any changes.
2. Prioritize default dashboard traffic (#275), scheduled hook recovery (#61), purchase requests (#263) and chat recipient identity (#280). Keep #204 closed. The rename failure concerns chat history and may affect multiple providers.
3. Pair search work (#60 and #65) and group membership checks (#235 and #237). Schedule provider-dependent and payment testing separately.
4. Verify Hub packaging and current exclusions in the next consolidated build. Keep #73 and #74 together while nested CSV remains excluded. Closed #84, #152, #207 and #277 do not require another compatibility pass solely because related functional tickets remain open.

## Group avatars, Core #206

The [candidate](https://github.com/jlverhagen/composrcms-v10-extended/commit/c9197d2dddf0fc543faa50432e74fe28f241e6f4) was exercised on isolated alpha.36 copies with private MariaDB sockets. No shared-site changes or signed publication took place.

**Page cache.** Each version rendered the same Comcode page with a hidden group selected by numeric ID in five separate FastCGI requests. The cache table went from zero matching rows to one and retained one row. In order, a member of the group saw the expected member, a guest and a profile-enabled outsider did not, then the member and administrator saw the expected member. All 20 observations agreed. This covers the Comcode cache row and output under the tested configuration. Static guest HTML, proxies, cache invalidation after a membership change and multilingual names still need separate checks.

**Browser.** Chrome replayed the generated two-member markup with the compiled theme JavaScript and CSS, standard startup call, and local placeholder images. The username links displayed the correct cards on keyboard focus and mouse hover. Blur and mouse departure dismissed the cards. Image links were independently focusable and did not open cards. Escape left the focused card visible. Verify dismissal and positioning on a full CMS page before closing. External images, touch interaction and full site navigation were outside this replay.

**Large group.** A disposable fixture added 205 synthetic rows to the existing team and removed the inserted IDs in a finally block. Each runtime requested 1, 25, 100, 200, 999 and 200 members in one request with block caching disabled. All 24 output counts matched the cap. Timings are individual block evaluations in milliseconds. The first 200 evaluation follows the smaller runs and already benefits from request-local reuse.

| PHP | First 200 | Requested 999, returned 200 | Repeated 200 |
| --- | ---: | ---: | ---: |
| 8.2.36 | 101.12 | 41.95 | 39.60 |
| 8.3.37 | 107.10 | 43.37 | 45.76 |
| 8.4.28 | 114.55 | 48.58 | 47.92 |
| 8.5.13 | 106.47 | 42.97 | 43.16 |

MariaDB global Questions deltas, subtracting one monitoring query, were 13, 75, 228, 303, 3 and 3 in that order for each version. The 200-card HTML was 431,900 bytes. These are isolated statement counts and timings, not production throughput. Profile the first render in independent requests, evaluate batching member lookups or loading details on demand, and repeat the permission matrix before changing how details are delivered. A signed Hub replay remains outstanding.

## Shared-site replay and functional acceptance (10)

| Issue | Proposed next action |
| --- | --- |
| [#1 Missing theme image warnings after cache clear when realtime_rain or awards is absent](https://github.com/jlverhagen/composrcms-v10-extended/issues/1) | Recover the exact public awarded-page trigger. The alpha.25 retest did not reproduce it. |
| [#80 W15: Validate top posters after excluding members without posts](https://github.com/jlverhagen/composrcms-v10-extended/issues/80) | Compare the installed block to the current signed version. Replay both pages and verify forum visibility before fixture cleanup. |
| [#81 W15: related_members profile workflow and stale block cache](https://github.com/jlverhagen/composrcms-v10-extended/issues/81) | Compare the profile hook to the signed version. Replay field 39 with both fixture values and verify invalidation before cleanup. |
| [#108 Commandr saved-state cookies can exceed aggregate request-header budget](https://github.com/jlverhagen/composrcms-v10-extended/issues/108) | Bound saved-state cookie size and repeat long Commandr sessions. Clearing the cookies only restored access. |
| [#150 Repair or remove CNN renderer without excluding extended_media_rendering](https://github.com/jlverhagen/composrcms-v10-extended/issues/150) | Fix or retire the CNN renderer alone. Retain the parent addon. |
| [#184 Review nusearch prototype integration, permissions and index lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/184) | Exercise index lifecycle and permission filtering on a disposable copy before enabling a full run. |
| [#193 Pointstore to eCommerce: review payment fulfillment, permissions and lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/193) | Verify successful fulfillment and duplicate callbacks with test transactions. Catalogue filtering alone passed. |
| [#206 Group avatars: review visibility, tooltip integration and query limits](https://github.com/jlverhagen/composrcms-v10-extended/issues/206) | See the measurements below. Address dismissal and cold query volume, then repeat with a signed package. |
| [#272 OpenID legacy provider integration: decide migration scope and complete callback/frontend acceptance](https://github.com/jlverhagen/composrcms-v10-extended/issues/272) | Decide provider migration scope and test an ordinary callback and frontend flow. |
| [#280 Chat history: preserve private recipient identity across member renames](https://github.com/jlverhagen/composrcms-v10-extended/issues/280) | Specify stable recipient IDs and a conservative legacy fallback. Test renames and reused names across providers. |

## Access, privacy and data handling (24)

| Issue | Proposed next action |
| --- | --- |
| [#75 Theme debug page changes permissions for all non-default themes](https://github.com/jlverhagen/composrcms-v10-extended/issues/75) | Prevent theme debugging from changing unrelated permissions. Compare access before and after. |
| [#85 locations_catalogues: use HTTPS for geocoding requests carrying API keys](https://github.com/jlverhagen/composrcms-v10-extended/issues/85) | Require HTTPS and test the geocoding failure path without disclosing API keys. |
| [#89 multi_domain_login: review session transport and cookie-setting authorization](https://github.com/jlverhagen/composrcms-v10-extended/issues/89) | Define trusted domains and server-side checks for session transfer before enabling mappings. |
| [#92 gallery_syndication: legacy Vimeo OAuth and API endpoints use HTTP](https://github.com/jlverhagen/composrcms-v10-extended/issues/92) | Decide whether the Vimeo provider is still supported and replace obsolete HTTP endpoints. |
| [#94 image_syndication: HTTP OAuth transport and unrestricted response unserialization](https://github.com/jlverhagen/composrcms-v10-extended/issues/94) | Replace unsafe response decoding and require secure provider transport before live use. |
| [#116 browser_detect: review HTML summary escaping before displaying it](https://github.com/jlverhagen/composrcms-v10-extended/issues/116) | Check summary escaping in the rendered browser report. |
| [#120 calculatr: review JavaScript and HTML output encoding of block parameters](https://github.com/jlverhagen/composrcms-v10-extended/issues/120) | Verify block parameters in both HTML and JavaScript contexts. |
| [#133 composr_tutorials: review tutorial_box name/path boundary](https://github.com/jlverhagen/composrcms-v10-extended/issues/133) | Constrain tutorial references to supported names and paths. |
| [#141 data_mappr query grouping: review forced markers and privacy precedence](https://github.com/jlverhagen/composrcms-v10-extended/issues/141) | Define privacy precedence for forced map markers and grouped results. |
| [#145 Review downloads_carousel validation and category visibility filtering](https://github.com/jlverhagen/composrcms-v10-extended/issues/145) | Compare carousel categories and validation state with normal download access. |
| [#151 Review external_db_login identity and password bridge before production use](https://github.com/jlverhagen/composrcms-v10-extended/issues/151) | Validate provider identity matching and password handling separately from closed #152. |
| [#167 Review IOTD upload paths and feedback integration](https://github.com/jlverhagen/composrcms-v10-extended/issues/167) | Review image upload destinations, ownership and feedback paths. |
| [#176 Review member filedumps access policy, storage identity and filesystem containment](https://github.com/jlverhagen/composrcms-v10-extended/issues/176) | Check filedump ownership and access across rename, download and removal. |
| [#188 Review password_censor retention, detection and encryption lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/188) | Set retention and encryption policy and test record disposal. |
| [#190 PDF viewer: modernize bundled PDF.js and review document delivery controls](https://github.com/jlverhagen/composrcms-v10-extended/issues/190) | Update PDF.js and test document access and delivery. |
| [#200 Remote content grabber: clarify dry run and harden downloads, filenames and rewrites](https://github.com/jlverhagen/composrcms-v10-extended/issues/200) | Define dry-run guarantees and check download and rewrite destinations. |
| [#202 Reported content: review moderation authorization, report identity and unvalidation lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/202) | Verify moderator permissions, report identity and unvalidation effects with disposable content. |
| [#210 Static export: redesign configuration changes, guest sessions and export/mailer safety](https://github.com/jlverhagen/composrcms-v10-extended/issues/210) | Test guest exports and restore configuration on interruption. Keep outbound mail disabled during tests. |
| [#217 Thumbnail editor: replace legacy editing flow and review source mutations and access boundaries](https://github.com/jlverhagen/composrcms-v10-extended/issues/217) | Define who may edit thumbnails and preserve source images. |
| [#221 Translation: review privacy, HTML output and cache/provider lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/221) | Document provider data sharing and verify HTML handling and cache separation. |
| [#227 Under18s example: configurable group binding, age boundary and membership lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/227) | Replace hard-coded group assumptions and test age transitions. |
| [#231 User Mappr: coordinate privacy/consent, write endpoint and map integration lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/231) | Require coordinate consent and verify update permissions and map display. |
| [#263 Disastr Point Store purchases use state-changing GET requests; review CSRF protection](https://github.com/jlverhagen/composrcms-v10-extended/issues/263) | Move purchases to confirmed POST requests with CSRF protection and repeat-submission checks. |
| [#275 Remove unsolicited legacy dashboard requests and review external site monitoring](https://github.com/jlverhagen/composrcms-v10-extended/issues/275) | Remove unsolicited default dashboard requests and verify with isolated outbound logging. |

## Core operations, search and distribution (13)

| Issue | Proposed next action |
| --- | --- |
| [#9 Offer to close an open site before file upgrades](https://github.com/jlverhagen/composrcms-v10-extended/issues/9) | Offer site closure before extraction and verify both open and already-closed upgrades. |
| [#60 Search should find rendered Unicode text across mixed HTML entity encodings](https://github.com/jlverhagen/composrcms-v10-extended/issues/60) | Test Unicode and entity equivalents together with #65 and existing permissions. |
| [#61 Investigate cron hook failure recovery and lock cleanup](https://github.com/jlverhagen/composrcms-v10-extended/issues/61) | Check hook failure handling, lock cleanup and the next scheduled run. |
| [#63 Evaluate a staged move to InnoDB for new and existing installations](https://github.com/jlverhagen/composrcms-v10-extended/issues/63) | Measure a reversible engine migration on disposable restores before selecting defaults. |
| [#64 Investigate stats-table growth and crawler-driven logging load](https://github.com/jlverhagen/composrcms-v10-extended/issues/64) | Measure crawler-driven growth and define retention and aggregation limits. |
| [#65 Correct overlapping search result counts and pagination](https://github.com/jlverhagen/composrcms-v10-extended/issues/65) | Compare result totals with distinct visible entries across page boundaries. |
| [#66 Investigate CKEditor plugin-conflict warning](https://github.com/jlverhagen/composrcms-v10-extended/issues/66) | Reproduce the editor warning and isolate the conflicting plugins. |
| [#161 Modernize Health Check for Extended updates, signed addon catalogues and retired service checks](https://github.com/jlverhagen/composrcms-v10-extended/issues/161) | Cover Extended update and signed catalogue health. Retire obsolete service checks. |
| [#164 Bundle additional starter install profiles with descriptions and screenshots](https://github.com/jlverhagen/composrcms-v10-extended/issues/164) | Add starter profile descriptions, previews and reproducible installation tests. |
| [#170 Refresh Spanish and Tamil translations for Extended and define maintenance workflow](https://github.com/jlverhagen/composrcms-v10-extended/issues/170) | Set translation ownership and check placeholders and coverage for Spanish and Tamil. |
| [#180 Modernize Meta Toolkit destructive tools, headless installs and Extended build integration](https://github.com/jlverhagen/composrcms-v10-extended/issues/180) | Separate destructive toolkit actions from headless checks and document build integration. |
| [#186 Review pagination_protection scope and configurable limits](https://github.com/jlverhagen/composrcms-v10-extended/issues/186) | Set configurable pagination limits and verify normal browsing remains usable. |
| [#254 Composer addon: preserve site-owned manifest and document autoload lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/254) | Test preservation of a site-owned manifest and autoload regeneration across upgrades. |

## Addon behavior, user interface and lifecycle (24)

| Issue | Proposed next action |
| --- | --- |
| [#138 crosswordr legacy client is incomplete: missing XML/HTTP helpers](https://github.com/jlverhagen/composrcms-v10-extended/issues/138) | Restore supported client helpers or document the crossword client as incomplete. |
| [#140 custom_ratings demo configuration is reset by stock feedback initializer](https://github.com/jlverhagen/composrcms-v10-extended/issues/140) | Preserve custom rating options through feedback initialization. |
| [#153 Review Giftr purchase eligibility and point-price validation](https://github.com/jlverhagen/composrcms-v10-extended/issues/153) | Check gift eligibility and point-price validation at purchase time. |
| [#157 Verify google_search client initialization and block metadata](https://github.com/jlverhagen/composrcms-v10-extended/issues/157) | Test browser initialization and correct block metadata. |
| [#159 Review group_points one-off bonuses and configuration integrity](https://github.com/jlverhagen/composrcms-v10-extended/issues/159) | Reconcile one-time group bonuses and invalid configuration. |
| [#173 Modernize MediaElement frontend and review legacy plugin fallbacks](https://github.com/jlverhagen/composrcms-v10-extended/issues/173) | Modernize playback and remove obsolete fallbacks after browser tests. |
| [#174 Review member comments notification choices and forum lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/174) | Verify notification preferences across forum creation and removal. |
| [#178 Review Mentorr eligibility, reward duration and assignment lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/178) | Test mentor assignment, reward duration and expiration. |
| [#182 Review newsletter_no_members subscription policy and cron catch-up](https://github.com/jlverhagen/composrcms-v10-extended/issues/182) | Define subscriber consent and bound cron catch-up. |
| [#196 Purrrr: review seed install/uninstall lifecycle and image provenance](https://github.com/jlverhagen/composrcms-v10-extended/issues/196) | Verify seed provenance and preserve user content on reinstall. |
| [#198 Referrals: review qualification, counts, payment triggers and reporting lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/198) | Reconcile referral qualification, reporting and once-only payment. |
| [#208 Simplified emails: document remaining CSS and verify mail client/accessibility integration](https://github.com/jlverhagen/composrcms-v10-extended/issues/208) | Document CSS limits and test accessible mail rendering in representative clients. |
| [#212 Stealr: review points economy, victim selection and weekly transfer lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/212) | Define transfer rules and test weekly processing and atomic updates. |
| [#215 Tester: review assignment authorization, inherited rows and statistics correctness](https://github.com/jlverhagen/composrcms-v10-extended/issues/215) | Test inherited assignments, permissions and statistics totals. |
| [#223 Transliteration: reconcile legacy mapping/rule contracts, provenance and moniker lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/223) | Document rule provenance and test existing monikers across mapping changes. |
| [#229 Unslider: keyboard/swipe wiring, slide identity and frontend lifecycle modernization](https://github.com/jlverhagen/composrcms-v10-extended/issues/229) | Verify keyboard and swipe controls with multiple sliders and stable slide identities. |
| [#235 Review Usergroup Field Match configuration, cache and membership lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/235) | Test field changes against cached and effective group membership. |
| [#237 Review Usergroup Intersection example configuration and membership consistency](https://github.com/jlverhagen/composrcms-v10-extended/issues/237) | Check intersection configuration and membership after group changes. |
| [#241 Review WordPress-style child-page preview template behavior](https://github.com/jlverhagen/composrcms-v10-extended/issues/241) | Compare child preview output with expected template rendering. |
| [#245 Review World Regions data, selection and address-field lifecycle](https://github.com/jlverhagen/composrcms-v10-extended/issues/245) | Preserve existing addresses and selections during region-data updates. |
| [#247 Modernize YouTube Channel block transport, cache and rendering](https://github.com/jlverhagen/composrcms-v10-extended/issues/247) | Check provider transport, cache expiry and empty-channel rendering. |
| [#252 Community Billboard: queue status, expiry, pricing and purchase transaction hardening](https://github.com/jlverhagen/composrcms-v10-extended/issues/252) | Verify queue status, expiry and price consistency through a test purchase. |
| [#258 Bankr: reconcile promised deposit interest with payout policy and review payout atomicity](https://github.com/jlverhagen/composrcms-v10-extended/issues/258) | Resolve the promised interest rate and test atomic payouts. |
| [#259 Banner Click Points: reconcile click identity and repeat-reward policy](https://github.com/jlverhagen/composrcms-v10-extended/issues/259) | Define repeat-click eligibility and verify reward deduplication. |

## Deferred, excluded or replacement work (13)

| Issue | Proposed next action |
| --- | --- |
| [#72 Rewrite spreadsheet support before reintroducing it to Extended](https://github.com/jlverhagen/composrcms-v10-extended/issues/72) | Keep Spreadsheet excluded pending a supported rewrite and acceptance tests. |
| [#73 Nested CSV addon: full-row queries emit array conversion warnings](https://github.com/jlverhagen/composrcms-v10-extended/issues/73) | Pair the full-row CSV regression with #74 if support resumes. Preserve the isolated fix. |
| [#74 Nested CSV profile-field syntax is incompatible with list rendering](https://github.com/jlverhagen/composrcms-v10-extended/issues/74) | Verify exclusion in built artifacts and the signed catalogue. Preserve existing installations and data. |
| [#129 W15 composr_mobile_sdk: defer broken notification dispatch and PHP8 sort callback](https://github.com/jlverhagen/composrcms-v10-extended/issues/129) | Keep SDK publication deferred pending notification dispatch and sorting fixes and provider tests. |
| [#130 Retire legacy composr_release_build; optional Extended release dashboard specification](https://github.com/jlverhagen/composrcms-v10-extended/issues/130) | The build pipeline supersedes the old addon. Only consider a read-only dashboard if needed. |
| [#155 Replace excluded git_status with an Extended-aware read-only Git viewer](https://github.com/jlverhagen/composrcms-v10-extended/issues/155) | Scope an optional read-only viewer separately from the excluded Git addon. |
| [#214 Replace retired stress_test with a disposable-instance data generator](https://github.com/jlverhagen/composrcms-v10-extended/issues/214) | Design a disposable-only generator if performance fixtures require one. |
| [#219 Replace retired transcoder with an authenticated, data-preserving job worker](https://github.com/jlverhagen/composrcms-v10-extended/issues/219) | Define authenticated job ownership and data preservation before replacing the transcoder. |
| [#220 Replace retired Transifex integration with supported APIv3 or tx CLI workflow](https://github.com/jlverhagen/composrcms-v10-extended/issues/220) | Choose a supported translation API or CLI before reintroduction. |
| [#225 Replace owner-excluded Twitter feed block with a supported X integration](https://github.com/jlverhagen/composrcms-v10-extended/issues/225) | Confirm demand and provider access before building a replacement. |
| [#233 Replace owner-excluded User Sync with supported account synchronization](https://github.com/jlverhagen/composrcms-v10-extended/issues/233) | Define supported account synchronization and conflict handling before reintroduction. |
| [#239 Replace owner-excluded Yahoo YQL Weather addon with a supported weather integration](https://github.com/jlverhagen/composrcms-v10-extended/issues/239) | Select a maintained weather provider before considering a replacement. |
| [#243 Repair or replace owner-excluded Workflows approval and gallery integration](https://github.com/jlverhagen/composrcms-v10-extended/issues/243) | Specify approval and gallery behavior before restoring workflow support. |

## Hub release automation (2)

| Issue | Proposed next action |
| --- | --- |
| [#61 Make addon TAR member timestamps reproducible across fresh checkouts](https://github.com/jlverhagen/composrcms-v10-extended-hub/issues/61) | Normalize TAR member timestamps and compare hashes from independent checkouts. |
| [#119 Avoid addon prereleases for limitation-only reviewed manifest updates](https://github.com/jlverhagen/composrcms-v10-extended-hub/issues/119) | Skip publication when only review limitations change. Retain catalogue validation. |
