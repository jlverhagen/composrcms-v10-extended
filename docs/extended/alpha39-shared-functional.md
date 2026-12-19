# Shared alpha.39 functional acceptance and #289 development

December 19, 2026. The shared site remained closed with NuSearch indexing paused. No new application, PHP, PHP-FPM or web server error log entries appeared. Both Custom Ratings files, all 72 Health Check files, the whitelist and Data Mappr override retained their expected checksums. See [signed acceptance](alpha39-signed-acceptance.md) and [Health Check](health-check-161-shared-alpha136.md).

## #140 Custom Ratings

The signed-in administrator opened temporary unvalidated fixtures. Each image criterion (General, Scenery, Quality, Artiness) had five stars with a distinct target. Hovering the third Quality star highlighted only the first three Quality stars. No rating was submitted. The news fixture correctly suppressed reviews with the original empty site comments option. After backing up that row and temporarily enabling comments, the normal article form displayed Informative and Insightful. Selecting two and four stars respectively retained both independent highlights. The administrator discarded the form without posting. The entire configuration row matched the backup after restoration. Both fixture records and two generated URL mappings were removed. No matching notification subscriptions or image votes remained.

On a separate unserved copy the signed alpha.136 addon installed through the native installer. All four PHP versions displayed both named review fields on the canonical article URL. The database was stopped. Review submission, notification delivery and points accounting remain outside this UI test.

## #9 File upgrade

The authenticated menu showed Close the site disabled. Transfer across new/updated files opened the installed File upgrade screen with URL, dry-run and Proceed controls, no closure warning or checkbox. No extraction or dry run was submitted. Direct entry with the encoded alpha.39 URL requested a separate master login. After authentication the URL field matched the full GitHub alpha.39 .cms asset URL exactly. The only checkbox was the unchecked dry-run option. Proceed was left untouched. Open-site behavior and extraction were exercised privately only.

## #65 Search

Signed-in administrator news search for audit, all dates, returned four matches consistently. The original three overlap records are now joined by validated restricted-category ID 16.

| Test | Actual results |
| --- | --- |
| Date descending, page sizes 1, 2 and 5 | 16, 15, 14, 13 in the same order, four total. Followed Next through all four single-item pages. |
| Relevance, sizes 2 and 5 | 13, 14, 15, 16 with four total |
| Title-only fixture | 16, 15, 13, excluding body-only 14 |
| Administrator metadata-only audit | Four |
| Test member with category access, sizes 1 and 5 | 16 and 13 only, excluding both drafts |
| Guest audit, ordinary and metadata-only | 13 only with no extra page |
| Guest restricted-only term | No results or navigation |
| Guest news by relevance, size 1 | 12 then 13, two total, no third page |
| Unmatched administrator term | No results or navigation |

Roles were exercised using the standard request-scoped SU facility. Retain #65 and W07 for the multilingual web controller and remaining driver coverage described in [the test plan](search-65.md).

## #289 Manual Extended release check

Development commit 1fa00883, not deployed to the shared installation. The dashboard uses a protected administrator POST, bypasses rendered block caching for that request and invalidates the version block. The existing release helper uses a one-minute response reuse interval for manual checks and retains the normal 15-minute interval. The displayed time is the response cache timestamp on a hit, or the time of the attempt on a miss. Health Check stays cache-only.

Replayed the installed dashboard through PHP CGI 8.2–8.5 on an unserved synthetic copy with networking disabled. A fixture replaced the outgoing GitHub feed call and counted requests. A current release rendered the button and localized time. A 90-second-old snapshot refreshed on POST. A newer eligible release showed Upgrade to first with the prefilled URL, Check for Update second and the timestamp below it. An immediate repeat reused the response. Normal dashboard navigation reflected the new result. Malformed feed data showed the unavailable message and retained the check button. The test stub was confined to the disposable copy. Repeat against the next consolidated release.
