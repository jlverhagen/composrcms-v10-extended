# World Regions private acceptance for #245

December 31, 2026. Core 702f5ddf0aa12e9929c56749b8cf10be6c355383, Hub 2ce2a98de8c90461c81d4cc4541c8f499ff626ba. Private unsigned package only.

## Installed lifecycle

On a closed disposable Conversr copy with PHP 8.4, filesystem caching and MyISAM, use a synthetic member with country US and an existing short_text state field. Set the state to Wisconsin with one ASCII space on either side. Create five synthetic images, one untagged and four tagged individually with US, US_WI, US_CA and GB. Enable regional filtering.

- Install the candidate TAR with the Core addon installer. Call install_address_fields and read get_region and sql_region_filter for images in a new process. Repeat after uninstall and reinstall. Registration went from one to zero to one and the override disappeared on removal. The existing field stayed short_text and the value stayed 20576973636F6E73696E20 in hexadecimal.
- In separate requests, padded lowercase ca selected US_CA, ZZ and empty selected US, Alaska selected US_AK, and padded Wisconsin selected US_WI. Each query returned the untagged row and only the exact regional match when present. Alaska returned just the untagged row.
- Remove the candidate and install a private TAR built from Core 9547484c. The stock override retained spaces in the computed region and returned only the untagged row for padded Wisconsin. Install the candidate over that registration. The override matched the candidate byte for byte and returned US_WI, the untagged row and the Wisconsin row. Field type and original bytes survived.

## Authenticated gallery

On the separate closed browser fixture, temporarily replace the verified stock locations override with the installed candidate file. Keep the existing account and add synthetic images as above. Visit the root gallery in one signed-in session.

| Request | Visible synthetic labels |
| --- | --- |
| keep_region=US_WI | All, WI |
| keep_region=us_ca | All, CA |
| keep_country=US with no usable state | All, US |
| keep_country=US&keep_region=US_ZZ | All, US |
| keep_region=GB | All, GB |
| keep_region=US_WI again | All, WI |
| Explicit empty keep_region | All five |

Restored the stock file byte for byte. Archived and reversed the five temporary image rows and four region links. Verified the original image and link counts and no synthetic labels on the authenticated gallery.

Regional targeting is a display preference. The empty override can disable filtering. Content permissions must be enforced independently. These tests cover the gallery listing, not direct item authorization, live IP detection, geographic accuracy, custom override merging or other database engines. No profile migration, UK subdivision targeting or public distribution was performed.

## Final installer review

The original package upgrade replaced an edited locations override on an isolated copy. Core f1384b4d adds a preflight to install and uninstall. Deploy that Core change before relying on this protection. The addon archive alone cannot change older Core installers.

For each registry file, back up the stock bytes, append a synthetic local change, attempt both package upgrade and complete removal, and compare all payload hashes, registration, ownership rows and the synthetic free-text field before and after each refusal. Restore that one test file between cases. Also test another addon owning the location override and a pre-existing unregistered copy on first installation. The expected outcome is a refusal naming the path before any replacement or removal. Review local edits manually and preserve a backup before reconciling ownership. Never silently merge customized PHP.

All nine changed files were preserved in both directions on private MyISAM and InnoDB fixtures. Wrong ownership blocked upgrade and removal. An unregistered stock override blocked installation. After restoring stock ownership and bytes, the legacy upgrade, removal and reinstall passed with identical region results and unchanged field bytes on both engines. The all-InnoDB database was created empty using a disposable schema with 221 InnoDB tables before loading synthetic data. No existing installation was converted.

The guard covers the Core addon installer and complete addon removal. It is a preflight, not a lock against external edits during extraction. Future stock payload changes require review of the accepted hashes. Geographic accuracy, new UK targeting, translation of static labels, profile migration and changes to general Core country detection remain outside this scope.
