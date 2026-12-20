# Optional theme images after a cache clear (#1)

19 December 2026. The current templates passed the reported scenarios. No further runtime change was needed.

## Reproduction

Use an unserved disposable Core alpha.40 copy with its own MariaDB socket, network isolation and an authenticated administrator. Keep the SSL addon absent in the fixture so that `sources/tempcode_compiler.php` can compile static IMG expressions. This test used PHP CGI 8.2, 8.3, 8.4 and 8.5. The shared installation and its cache were left alone.

1. Compare the packaged templates against a control that substitutes only the following three files from tag `2026.11.1-alpha.12` in the same alpha.40 runtime.
   - `themes/default/templates/SCREEN_TITLE.tpl`
   - `themes/default/templates/GLOBAL_HTML_WRAP.tpl`
   - `themes/admin/templates/GLOBAL_HTML_WRAP.tpl`
2. Simulate absent awards and realtime_rain by withholding both registry hooks and the three images. Confirm both addon checks return false. Before each route clear persistent cache, theme image mappings and compiled templates using the CMS cache routines. Request the route once, then immediately repeat without clearing.
3. Check `site/index.php?page=news` for the News archive and `adminzone/index.php?page=admin-extended-addons` for the Extended addon repositories heading. A live feed is unnecessary. Inspect the rendered output for missing images and PHP diagnostics.
4. With current templates, restore hooks and images. Confirm both addon checks return true. Repeat with the toolbar button at its default of zero, then set `bottom_show_realtime_rain_button` to one in the disposable database and repeat. Render SCREEN_TITLE separately with a synthetic nonempty AWARDS entry twice per runtime.

## Results

| Templates and fixture | Full responses | Responses with missing-image warnings |
| --- | ---: | ---: |
| alpha.12 control, assets absent | 16 | 11 |
| alpha.40, assets absent | 16 | 0 |
| alpha.40, assets restored, button off | 16 | 0 |
| alpha.40, assets restored, button on | 16 | 0 |

All eight first requests in the historical control reproduced warnings. News showed `awarded` and both `realtime_rain_on` sizes. Admin showed both rain sizes. Admin refresh cleared the warnings on all four versions. News refresh retained them on 8.2–8.4 and cleared them on 8.5. The original public URL was unspecified, so News serves as a reproducible example.

All 64 full responses contained the expected page markers. With the button enabled all 16 current responses included both the 24x24 src and 48x48 2x srcset. With the button disabled none did. All eight current award-title checks emitted awarded.png. No PHP warning, fatal, deprecation or stack trace markers were found in the inspected responses.

## Interpretation

The [alpha.12 to alpha.13 template changes](https://github.com/jlverhagen/composrcms-v10-extended/compare/2026.11.1-alpha.12...2026.11.1-alpha.13) added optional image lookups and nonempty guards. An outer conditional alone can still allow static image resolution during template compilation. The fourth IMG parameter requests silent lookup in `ecv_IMG`. All three guarded templates remain unchanged through alpha.40. This also explains why the [alpha.25 Admin retest](php-w11-missing-images-2026-11-28.json) could not reproduce the original report.

Scope covers the stock templates and simulated addon states. It excludes third-party overrides, full addon installation and removal, and any claim that the refresh pattern is identical on every page.
