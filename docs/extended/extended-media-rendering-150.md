# Extended Media Rendering (#150)

Core f9cadfb9e8d50241b8790b8470e75940db77ecd2 retires the CNN Flash hook, template and language files. The addon remains registered. CNN was its only extra renderer. All 20 stock renderer hooks remain in Core.

Hub f7986cf388b20004247d48997b83c73917695494 retains the addon in the reviewed inventory. Its TAR contains the registry hook and addon.inf.

## Private verification

| PHP | Registry checks | Fresh install | Follow-up requests |
| --- | --- | --- | --- |
| 8.2.36 | 15 passed | Passed | 2 passed |
| 8.3.37 | 15 passed | Passed | 2 passed |
| 8.4.28 | 15 passed | Passed | 2 passed |
| 8.5.13 | 15 passed | Passed | 2 passed |

- Linted the registry and all three changed probes on each PHP version.
- Ran `docs/extended/probes/extended-media-rendering-isolated.php` against an archive of the Core commit. Built the addon with the Hub builder using the Core commit timestamp as SOURCE_DATE_EPOCH. All four TARs were byte-identical.
- Used separate disposable CMS copies with private database sockets, disabled mail, isolated networking and no cron hooks. The initial closed-site guard stopped testing before installation. Closed the disposable sites and reran with the guard intact.
- Confirmed no prior registration, installed each TAR through install_addon and verified the database entry and installed registry bytes.
- Ran `docs/extended/probes/extended-media-installed.php` twice per copy in separate FastCGI requests. The CNN hook was absent. Asking for video_cnn with a local MP4 returned the same renderer list as automatic detection, including video_websafe.
- Stopped all private PHP and database processes. No external playback, remote CNN link behavior or upgrade of existing installations was tested.

## Release scope

This change affects newly built packages. Previously published archives and existing installations can still contain the retired renderer. No shared files or stored media tags were changed.
