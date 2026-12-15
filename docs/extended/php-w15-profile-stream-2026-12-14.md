# Install Profile Generator #166, December 14 Central

All three installed payloads matched Core e155642f and the stopped private snapshot. This extends the [December 8 owned-data checks](php-w15-installprofile-generator-installed-2026-12-08.json) to the native FastCGI attachment response. No shared export. Keep #166 open for browser and hardened export acceptance after #165. Additional profiles, descriptions and screenshots belong to #164.

| Private PHP-FPM | Valid downloads | Regular TAR members | Unchanged table checksums |
| --- | ---: | ---: | ---: |
| 8.2.36 | 4 | 8 | 11 |
| 8.3.37 | 4 | 8 | 11 |
| 8.4.28 | 4 | 8 | 11 |
| 8.5.13 | 4 | 8 | 11 |

Each response carried the expected attachment filename and binary content type. Each body was 5,120 bytes with exactly the generated profile PHP and addon.inf, followed by the TAR terminator. The synthetic settings hook, changed option, skipped default and excluded site_closed option behaved as expected. The custom start page overrode the core block parameter. Repeat member contents matched byte for byte. All four accepted MariaDB runs shut down normally. Network isolation produced MariaDB address discovery warnings. No new PHP diagnostics or stack traces were observed. All seven shared log windows remained unchanged. The retained file comparison showed only the 13 known line-ending differences and the newer block fixtures passed.

## Reproduction and limits

Use fresh private copies as in [the provider replay](php-w15-provider-2026-12-14.md), named profile-82 through profile-85. Use only the [stream probe](probes/installprofile-stream.php) as site/check.php in each copy. Keep the isolated socket, disabled networking and mail, closed site and alpha.30 overlays. Send four separate direct FastCGI GET requests to the private socket with HTTP_HOST=w15.invalid, no cookies, page=installprofile_generator and W15_PHASE set in order to empty, core, custom and repeat. Save each raw response privately as VERSION-PHASE.out. Run python3.11 probes/verify-installprofile-stream.py PHASE VERSION-PHASE.out with assertions enabled. Compare the ten provider replay table checksums plus config before and after.

The pinned installed source executes in a fixture namespace. Synthetic data replaces page roots, addon lists, options, settings hook discovery and config selection. Native CMS hook extraction, parsing, header emission, TAR streaming and terminal exit run unmodified. No browser session, public HTTP request, real profile download or Setup Wizard application. Do not export shared settings while #165 remains unresolved.

## Operator note

The first 8.4 shutdown and two incomplete 8.5 preparations encountered the composr quota. Exclude those attempts. Both versions passed from fresh copies. All copies and evidence were retained. Only single-link regular files in stopped private profile copies were reassigned to root for quota accounting. Ownership lists are retained privately. Respect the renamed first 8.4 and incomplete 8.5 directories when mapping the original lists. Use fresh copies for replays. No quota settings changed. Both user and group had about 1 GiB available afterward. Check both limits before further runs and keep only one writable copy charged to composr at a time.
