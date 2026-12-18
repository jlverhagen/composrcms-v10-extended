# Unslider regression checks for #229

Use disposable pages with synthetic content, local jQuery and the bundled Unslider script. Keep external media blocked. The isolated PHP probes use cached synthetic page bodies and do not check access to installed pages.

## Browser checks

1. Place two three-slide blocks on the same page. Use the default ID twice. Set the first to automatic height with a short delay, the second to 400px by 130px with autoplay off. Include a link in each slide. Add a one-slide and an empty block.
2. With motion permitted, pause the first slider. Tab through the visible link and numbered buttons. Inactive slide links should be skipped. Enter and Space should each change only that slider. Check the accessible button names and that exactly one pagination button has `aria-current="true"`. With reduced motion enabled, expect no automatic movement.
3. Change the container width from 520px to 265px and back without resizing the window. Both sliders should fit at 265px. The fixed wrapper should return to 400px. Increase the visible content height in the first block and verify the container follows it. Confirm one horizontal drag moves one slide.
4. Track the intervals matching the configured autoplay delay in the test harness. With the pointer outside the slider, play should start one interval. Calling `$(element).unslider('destroy')` should remove controls, timer and managed slide attributes. Initialize twice with the same options and check for a single timer and control set. Remove the element without calling destroy and check that its interval disappears after DOM mutation delivery. Other sliders should still work.

## Stock samples and upgrades

The old fifth sample embedded YouTube video `I14b-C67EXY`. The sixth referenced Flickr image `4553277701_32fefab169_b_d.jpg`. Neither remote asset was downloaded or redistributed. The replacement pages reuse the addon's wood and sunset backgrounds. Slide 1 no longer claims a particular script size.

On a disposable installation, inspect all six stock pages for third-party requests on initial load and after navigation. Review any existing customized pages separately. These code changes do not migrate site-authored content.

## Slide access and cache regression

The block resolves each unique suffix once per render. It checks zone access, page permissions and any theme-specific target before binding the resolved zone to `LOAD_PAGE`. Missing pages, redirects, non-Comcode targets and unauthorized slides are skipped. Unvalidated pages follow Core's preview privilege. A leading underscore is a naming convention, not an access rule.

The block cache expression returns null even with quick caching requested. Core can still cache the containing Comcode page. Use normal addon installation to clear previous block signatures, compiled templates and page caches. Clear those caches explicitly after any manual file overlay.

Use a fresh, isolated installation with outbound connections, mail and cron disabled. Run each row as a separate PHP-FPM request, keeping the same parent page and cache across roles.

1. Create synthetic public, member and staff Comcode slides plus one slide in the admin zone. Deny guests the member page and deny all ordinary groups the staff page. Keep the admin zone restricted. Add the first three pages to a parent page through the cached block.
2. Render that page as administrator, guest, ordinary member, guest and administrator. Expect three, one, two, one and three visible slides. Separately render the admin-zone slide alone. Only the administrator should see it.
3. Revoke the ordinary member's access to the member page, then restore it. Render after each change. With draft preview disabled for the ordinary member, mark the page unvalidated and then validated. Expect one, two, one and two visible slides for these four requests.
4. In each request also render directly with caching enabled, disabled and enabled again, requesting quick caching. Repeat a public slide and include a missing page. Verify the public slide appears twice and that the restricted counts match the parent. Verify an entirely missing list renders nothing. Check one cached parent entry, zero cached Unslider outputs and a null-returning block signature.
5. Check that `6.5rem`, `12em` and `#fa09` survive. A second declaration after a dimension should cause that dimension to fall back to automatic sizing. Invalid colours should leave that slide's background unspecified.

On December 17, 2026, the isolated and Tempcode probes passed 457 and 666 assertions respectively on each of PHP 8.2–8.5. The separate synthetic installation matrix passed nine requests per version. The updated addon files were staged directly on the test copies. This did not exercise signed-package installation or a reverse proxy cache.
