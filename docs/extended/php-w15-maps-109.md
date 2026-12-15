# W15 catalogue and member maps - December 14, 2026 Central

Four private Core alpha.31 restores passed eight FastCGI requests each on PHP 8.2.36, 8.3.37, 8.4.28 and 8.5.13. Each run installed Content OOP API, Data Mappr and User Mappr from the signed alpha.109 set, seeded a synthetic catalogue, then repeated the catalogue and member checks in separate requests.

## Package overlap

The first PHP 8.5 pilot stopped before Data Mappr installation because the restore already contained a different sources_custom/hooks/systems/fields/float.php. The pilot is excluded from the totals. The driver now retains the private original as float.original before installing. All four backups had SHA-256 ab42301043412549831b8c0693ff228a25b72224457e29728a3fc34ebc567e91.

The two map archives agreed on the float hook, Google map key configuration hook and FORM_SCREEN_INPUT_MAP_POSITION template. All 22 payload references matched the installed bytes across 19 distinct paths per copy. No shared site changes were made. Preserve the local override and keep User Mappr recorded as unregistered on the shared site.

## Results and limits

- Content OOP API returned the matching title and both coordinates by ID, repeated the projection and returned no rows for a missing ID.
- Data Mappr rendered the validated point in ordinary, filtered and clustered configurations. Draft and blank locations were absent. The empty selection showed no fixture marker.
- User Mappr checked the two float profile fields, guest output, missing and zero coordinates, group and name filters, clustering and dimensions using temporary member tables. No browser geolocation, coordinate submission, provider requests or client script execution was tested.

All 32 requests returned 200. FastCGI stderr was empty, CMS logs retained their initial bytes and all databases stopped cleanly. No new PHP diagnostics or stack traces appeared.

Use the [private setup](php-w15-points-comments-109.md#reproduction-and-limits) with suffix mapsb, the [PHP fixture](probes/maps-109-installed.php) and [driver](probes/maps-109-installed.py). Use only fresh isolated copies. Run python3.11 probes/verify-points-109.py "$W" maps on retained results.
