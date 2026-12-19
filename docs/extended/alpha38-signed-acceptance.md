# Core alpha.38 and Hub alpha.131 private acceptance

2026-12-18 | Core #193

[Core 2026.12.1-alpha.38](https://github.com/jlverhagen/composrcms-v10-extended/actions/runs/50432340190) used reviewed commit b8cb18e28ce8d35bc2b9237713acb0509ba8cfbc. All five checksums matched the private build. Package verification passed with 6,266 full files and 6,265 upgrade and integrity entries on PHP 8.2 through 8.5.

[Hub addons-2026.12.1-alpha.131](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50432467147) passed all 104 checksum entries. All 101 mirrored archives matched GitHub. The released Core verifier accepted the signed GitHub and mirror pilots and the [published canonical catalogue](https://github.com/jlverhagen/composrcms-v10-extended-hub/actions/runs/50433814504) on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13 using the existing trusted key. Each catalogue matched all 101 package hashes and release paths. Both Hub branches reached c6915148aa1d427cbcae50752cbfb5848bbdcc8f. A download timeout required a temporary retry. The standard renewal service subsequently succeeded without configuration changes.

## Installed Pointstore

The native addon installer registered the released pointstore_to_main TAR on a disposable fresh Core installation. Its three installed files matched the archive. TAR SHA-256 was `00d646a722ea76dcef540b547766227c2c33296245c4add4f754733270133a41`.

The [installed probe](probes/pointstore-193-installed.py) passed with persistent file caching across separate CGI requests. All 24 warm reads passed across purchase, attributable refund, repurchase, partial refund and expiry. Four full refunds removed access and four partial refunds retained access until expiry and remained queued. All 24 Admin Zone views passed across the four PHP versions, including review filtering, pagination and empty results.

Synthetic transactions only. The private database was stopped. Shared-site upgrade and installed acceptance remain pending. NuSearch was left untouched.
