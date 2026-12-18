# Unslider regression checks for #229

Use disposable pages with synthetic content, local jQuery and the bundled Unslider script. Keep external media blocked. The isolated PHP probes use cached synthetic page bodies and do not check access to installed pages.

## Browser checks

1. Place two three-slide blocks on the same page. Use the default ID twice. Set the first to automatic height with a short delay, the second to 400px by 130px with autoplay off. Include a link in each slide. Add a one-slide and an empty block.
2. With motion permitted, pause the first slider. Tab through the visible link and numbered buttons. Inactive slide links should be skipped. Enter and Space should each change only that slider. Check the accessible button names and that exactly one pagination button has `aria-current="true"`. With reduced motion enabled, expect no automatic movement.
3. Change the container width from 520px to 265px and back without resizing the window. Both sliders should fit at 265px. The fixed wrapper should return to 400px. Increase the visible content height in the first block and verify the container follows it. Confirm one horizontal drag moves one slide.
4. Track the intervals matching the configured autoplay delay in the test harness. With the pointer outside the slider, play should start one interval. Calling `$(element).unslider('destroy')` should remove controls, timer and managed slide attributes. Initialize twice with the same options and check for a single timer and control set. Remove the element without calling destroy and check that its interval disappears after DOM mutation delivery. Other sliders should still work.

## Stock samples and upgrades

The old fifth sample embedded YouTube video `I14b-C67EXY`. The sixth referenced Flickr image `4553277701_32fefab169_b_d.jpg`. Neither remote asset was downloaded or redistributed. The replacement pages reuse the addon's wood and sunset backgrounds. Slide 1 no longer claims a particular script size.

On a disposable installation, inspect all six stock pages for third-party requests on initial load and after navigation. Review any existing customized pages separately. These code changes do not migrate site-authored content. Confirm page permissions and cold and warm cache behavior before closing the installed acceptance work.
