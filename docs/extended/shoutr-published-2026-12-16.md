# Shoutr #204 - signed package acceptance, 2026-12-16

[Hub PR #124](https://github.com/jlverhagen/composrcms-v10-extended-hub/pull/124) published [addons-2026.12.1-alpha.114](https://github.com/jlverhagen/composrcms-v10-extended-hub/releases/tag/addons-2026.12.1-alpha.114) from Hub 3079f4bcc33241b953b6cf0df75533d7df89f315 and reviewed Core 638698c76a8efe2764777db632c9513f4fd58ae9. The [canonical publication](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/49974531056) advanced main and the Hub audit branch to 06296cb31e0e59bca737f471e67515763c9bfdb9.

## Release verification

- All 105 release assets passed size and SHA-256 checks against GitHub. SHA256SUMS covered the other 104 assets. The public mirror served identical bytes for all 101 TARs.
- The local candidate used alpha.113 URLs. After accounting for the published tag, build times, archive digests and TAR header differences, all 4,791 members matched the candidate, including 101 addon.inf files. PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 each read 101 addons and 4,690 payload files.
- Both pilots and the canonical Hub catalogue passed the CMS loader on all four runtimes. Each run accepted 101 expected hashes and URLs and rejected a missing key allowance, expiry, changed bytes and a mismatched source ID. All 48 negative cases passed.
- Shoutr TAR SHA-256 was `5a9556dabf36b81c4ea6d8b5f2414c8ab2740b45403dcf235eee3ae94d347de8`. The canonical manifest SHA-256 was `91edd5586a64461d781a82c3454dc5c006593d0c06c6176ab426c78d84973e01`.

## Private CMS replay

On each runtime, a fresh installation and a native upgrade from the retained alpha.112 Shoutr package passed on separate Core alpha.33 copies. All seven installed files matched the published TAR. The upgrades preserved the seeded room and message history and rendered the updated block. All eight copies stopped without remaining sockets, PID files or PHP diagnostics.

The shared CMS installation was unchanged. Keep #204 open. This replay covers package installation and upgrade. It does not establish full interactive browser, assistive technology or provider-specific behavior with the published package. See [full-page checks](shoutr-full-page-2026-12-16.md) and [member and motion checks](shoutr-member-motion-2026-12-16.md) for earlier fixture coverage.
