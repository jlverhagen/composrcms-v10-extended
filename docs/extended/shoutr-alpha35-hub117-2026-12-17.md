# Shoutr #204 release verification, 2026-12-17

[Core alpha.35](https://github.com/jlverhagen/composrcms-v10-extended/releases/tag/2026.12.1-alpha.35) and [Hub alpha.117](https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/tag/addons-2026.12.1-alpha.117) passed private package acceptance.

## Publication

- [Core build](https://github.com/jlverhagen/composrcms-v10-extended/actions/runs/50128392698) used merge e2ce683d9c715745d8ae73090e710c7b202a558d. Its tree matched reviewed c847212128362747bdbf5cc858f3866f4584af9f. All six public assets matched the private build and mirror after a mirror sync resolved an initial 404.
- [Hub build](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50128523955) used b91a86acd1d603db94a5dd103884d7780b7842c0 and pinned the reviewed Core commit. Automatic run 118 was cancelled before it could publish alpha.118. The [full validation rerun](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50129285292) passed without publishing.
- Verified 105 Hub assets and matched 4,791 archive members by content against the private build. All 101 mirrored TARs matched GitHub. The only Shoutr payload change since alpha.116 was shoutbox.js. The alpha.117 Shoutr TAR SHA-256 was `578b0ceea28604fde3a975feb0278295d17a7b5d1cda5fba469d09682f60e8e6`.
- [Canonical renewal](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50130339401) advanced both Hub branches to 8e4d9a8620725f21c2d0ab64fed9b9d5f01308e6. Only the manifest and signature changed. Public canonical and both pilot feeds matched the signing snapshots.

## Private acceptance

Repeated on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13.

- Applied the published Core upgrade from alpha.34 and compared the four changed forum drivers. Tested both fresh Shoutr installation and an alpha.116 upgrade with seeded chat data and controls. All 12 paths passed, all seven Shoutr files matched, and the copies were stopped with no PHP log errors.
- Each installed CMS accepted 101 addons from each of the three signed sources and rejected four invalid cases per source. All 12 positive and 48 negative cases passed.
- The forum adapter probe reported zero failures on each extracted Core using simulated providers. The Node client probe passed 95 assertions using the verified Hub theme files and synthetic DOM, timers and AJAX.

The shared site stayed closed on Core alpha.34 and Shoutr alpha.116. The chat database dump and chat files matched the backup. No shared upgrade was performed.

Keep #204 open for actual screen-reader speech, live forum provider integration and HTTPS cookie behaviour. Track SMF identity separately in #280.
