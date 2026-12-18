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

## December 18, 2026 - native playback and packaged installation

Core ba6c43a9e963b042149667a0df1fffe35353b4f1. The December 17 changes above were retested from local addon packages. No release, shared scheduler, live page or user content changed.

### Native players

Starting native audio or video in the visible slide stops automatic progression. Use Play to restart the slideshow explicitly. Inactive slides and destruction pause native players. Returning to a slide does not restart its player. Player controls are excluded from the gesture recognizer and cancelled touches release tracking. In browsers supporting CSS :has(), slides with players reserve 54 pixels for the pagination row when dots are enabled. Cross-origin iframe playback is outside this control. Site-authored embeds are preserved.

Chrome on the private loopback fixture reproduced hidden playback and pagination overlap before the fix. The final fixture passed all nine checks in both the browser's reduced-motion setting and a test-only motion-enabled mode. It uses a canvas video stream, muted Web Audio and synthetic DOM touch events. It checks control clearance, playback, slide retention, hidden and returning media, a seek gesture, cancellation, horizontal navigation and destruction. A preliminary fixed-delay check observed the swipe before the animation frame delivered the event. The final test waits for the event with a timeout. This is not physical touchscreen evidence.

To replay, run [the loopback server](probes/unslider-loopback.py) with Python 3.11, the staged Core root and an unused stop-file path. Open the root on localhost port 18884, run the checks, then reload with #motion and repeat. The [fixture](probes/unslider-media.html) uses the bundled jQuery, plugin and a local CSS adaptation for box sizing and direction. The server allows four fixed paths, has no external media dependencies, and stops on creation of the stop file or after ten minutes.

### Installation and CMS

- PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed 457 isolated and 666 Tempcode assertions (4,492 total). Feed the isolated render_cases array to the Tempcode probe.
- Four local Hub TAR builds matched SHA-256 `02da1fee85217837ca4735f76c5cd98d4b2e055eef58b57afd328d4ab5429c2b`. Four fresh private installations compared all 17 payload files byte for byte. Each installation rendered all six stock Comcode slides with the bundled backgrounds and no remote embeds. A pilot counted nested list items. The final check counts the direct slide children with XPath.
- Use [the package driver](probes/unslider-package.py) and [its fixture](probes/unslider-package.php) only on disposable FPM copies matching the guards. Stage out82 through out85 under the build directory. Supply the copy directory, two-digit PHP version and Core root. Keep networking, outbound mail and scheduler disabled and use a private database socket.
- Eight install and sample requests plus the 36 role, zone, draft, permission change and cache requests above passed on those same installed copies. The role runner copied only its test entry point. No addon overlay. FPM logs were empty, CMS logs retained their 17-byte headers and the private databases shut down cleanly.

Remaining acceptance requires physical touch hardware and the next signed catalogue. Verify the published signature, package digest and installed files, then repeat the stock slide and permission checks. On a touchscreen check vertical scrolling, a horizontal swipe in both directions, cancellation, native seeking and independent instances. No remote player API was exercised.
