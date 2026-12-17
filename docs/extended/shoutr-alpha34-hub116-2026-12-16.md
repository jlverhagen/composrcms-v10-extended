# Shoutr #204 - consolidated alpha.34 and alpha.116 acceptance

December 16, 2026. [Core alpha.34](https://github.com/jlverhagen/composrcms-v10-extended/releases/tag/2026.12.1-alpha.34) shipped from ccd5f2751fb9923b4b8561c84ce6d91952ec28aa after PR #281. Its tree matches reviewed source e32bac8644860ad3efe63c08716f77f10022e9da. [Hub alpha.116](https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/tag/addons-2026.12.1-alpha.116) shipped from 73018ed9db73526559d83b9795b9fadb0c2a195c after Hub PR #125. Both Hub branches reached e786418b18dd3fb70f47b133963376ee0f5a891f for the signed canonical catalogue.

## Publication

- [Core workflow](https://github.com/jlverhagen/composrcms-v10-extended/actions/runs/49980649260). The pinned builder and independent extraction, archive and package checks passed on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. All six public assets matched the private build and mirror. SHA256SUMS digest was `700322fb3f8bcf08bde1404c29463daa58188a47890d7a8db87da348a026a5fb`.
- [Hub workflow](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/49980666254). All 105 assets passed GitHub size and digest checks. All 101 TARs matched the public mirror byte for byte. The candidate comparison accounted for the run number, build timestamps and archive headers. All 4,791 TAR members matched, including 4,690 payload files. Shoutr TAR digest was `32d8a1f9498b9dc8b86b8db26641c1434771e593c7de07c395a5eaa3b6ef977d`.
- [Signed catalogue workflow](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/49981482248). The canonical manifest and signature matched the independently verified snapshot. The CMS accepted the expected 101 entries on both pilots and the canonical source on each runtime. All 48 negative cases rejected missing trust, expiry, changed bytes or wrong source identity.

## Published package replay

Four private alpha.33 installations used the native direct extraction path with the published 6,265-entry CMS. The preliminary queued extraction fixture left the old files pending, so only direct runs with both installed chat files verified byte for byte counted. This did not exercise the shared browser upgrader.

Each runtime passed a fresh Shoutr install and an alpha.114 to alpha.116 native addon upgrade. All seven files matched. Existing room and message rows survived. Subsequent disposable copies used installed runtime files without source overlays.

- All 72 sender, recipient, renamed-author and missing-author response checks passed across the installed block, native shoutbox and polling endpoint.
- With max 2, both renderers returned the two expected messages once and in order after seven and 107 hidden rows. At 157 hidden rows the 156-row limit applied. The wider view retained the visible tail. No other recipient's marker appeared.
- All four ordinary-member polling replays passed room restrictions, single delivery and restored closure.
- Desktop Chrome on PHP 8.2 through the private loopback bridge showed the two allowed blocks and retained history. Keyboard motion opt-in synchronized and survived reload. The separate sender's live marker reached both status regions. Opting out and submitting from the second form displayed the new message twice but changed the member's ordinary row counts from [0, 0] to [1, 0].

The private sites returned to closed state. No new test worker sockets, PID files, nonempty PHP diagnostic logs or loopback listener remained. The shared CMS installation was unchanged.

## Remaining scope

[Recipient identity after a rename](https://github.com/jlverhagen/composrcms-v10-extended/issues/280) remains separate. The [bounded history policy](shoutr-filtered-history-2026-12-16.md) still permits a short view after a long hidden run. #204 remains open for broader integration and accessibility review. The bridge used pre-established CNS sessions. Other providers, interactive login, invalid-token behavior, real screen-reader announcements and animation quality were outside this pass.
