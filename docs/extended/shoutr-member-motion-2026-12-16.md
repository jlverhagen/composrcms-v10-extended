# Shoutr member and motion checks

Follow-up to [multi-room acceptance](shoutr-multi-room-2026-12-16.md) for Core #204, based on fca997ea.

## Visitor behavior

The newest live batch appears as plain text in the room's status area. A checkbox opts into flying text and screen shakes. It is off by default. Copies of the same room in a document share the setting. Session storage retains it per room in the tab. When storage is unavailable the setting lasts for the current page. The device's reduced-motion preference suppresses both effects.

One live batch can produce one flying message, using the last text message. Only the exact trimmed shake marker triggers a shake. The page accepts at most one shake per 30 seconds across rooms. This is a presentation limit. Posting still uses the site's chat flood interval. Polling still updates presence. Live notices use text and omit markup. The regular CMS history retains its normal rendering.

Custom templates should include the default template's shoutr_live_ and shoutr_motion_ classes with the numeric room suffix, plus the room argument to sb_chat_check. Clear template and JavaScript caches when installing a matching package.

## Verification

- Node 24.24.0 ran 59 assertions in docs/extended/probes/shoutr-client.cjs with synthetic timers, XML nodes, storage and DOM plus the Core AJAX callback selector.
- PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each passed 145 isolated cases and 2,407 assertions in docs/extended/probes/shoutr-isolated.php.
- Four separate private Core alpha.33 installations used the candidate payload with mail disabled and private socket-only databases. A synthetic CNS member in the default group was confirmed signed in and non-admin. A second non-IM room explicitly disallowed that member. Each request rendered the denied block then two copies of the allowed block with caching off. The denied block returned empty. Both allowed blocks rendered the room binding, status and checkbox. The CMS generated the new Shoutr JavaScript on each version.
- Direct FPM requests counted ordinary chat rows by room and author. Viewing and posting to the disallowed room added zero. The allowed submission added one. In an initial PHP 8.2 run two rapid messages were stored one whole second apart. The configured interval was one second. Timed replays on all four versions accepted the first post, blocked a repeat in the same second, then accepted the next second's post. No setting changed.
- All test workers stopped. No PHP diagnostics were observed on the successful matrix. The shared site and SSH tunnel were untouched.

The direct block fixture does not cover full-page form processing or an ordinary member entering a closed site. The client checks do not verify a real browser, assistive technology or the installed polling endpoint as an ordinary member. Replay these paths with the next signed Hub package before closing #204. Alpha.112 predates these changes.
