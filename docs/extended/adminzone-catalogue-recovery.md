# Admin Zone recovery after a catalogue file change

Core 2026.12.1-alpha.39 changed sources_custom/extended_addon_browser.php. A host-managed PHP auto_prepend_file still pinned the seven catalogue files to alpha.38. It returned HTTP 503 before authentication for every Admin Zone request. The published installer does not manage this host file.

## Host deployment

Back up the prepend, manifest and Core loader outside the document root. Deploy the updated sources/global.php loader together with the example below on hosts using this seven-file pilot. Replace the sample document root with the real canonical path. Keep the prepend and SHA-256 list outside the document root, readable by PHP and writable only by the operator. Preserve existing trusted keys, configuration and high-water state. Hosts without the prepend need no PHP configuration change.

For each upgrade, verify the published package and compare all seven installed files with that trusted artifact. Use the Hub catalogue_enforcement.py procedure to prepare the manifest from approved files. Replace it atomically after verification. Never automatically trust hashes computed from an unverified installation. If files differ unexpectedly, keep the catalogue disabled, investigate and restore approved files. For rollback restore the matching verified loader, guard and manifest together. An older prepend can reintroduce a lockout if its manifest is stale.

The prepend blocks direct catalogue requests on failure and marks the catalogue unavailable. Core's require_code checks that flag before loading the affected module and helpers. Normal Admin Zone authentication and permissions still apply. Installing only the loader cannot recover a host whose old prepend exits before Core runs.

## Regression checks and alpha.39 acceptance

On an isolated copy use the host prepend with PHP CGI on 8.2, 8.3, 8.4 and 8.5. For each runtime test a stale checksum, missing manifest, malformed manifest and valid manifest. In all 16 cases the signed-in dashboard loaded. With invalid state the catalogue GET and POST were blocked and internal loading refused. With a valid manifest the catalogue was available. The disposable database was stopped.

On the closed shared installation all seven files matched the published release. The signed-in dashboard showed alpha.39 and both signed pilot catalogues listed 101 addons. The Health Check selection page loaded. The 6,265-entry integrity inventory matched the release. Absent paths were accounted for by 37 uninstalled packages. Normalized access files, the release version stamp and runtime log were accounted for. The loader hotfix is a deliberate difference from alpha.39 until included in a later release. The whitelist and Data Mappr override were unchanged and NuSearch remained paused.

Both addons remained registered at v10. All 72 Health Check files matched Hub alpha.131, with 11 changes in alpha.136. Both Custom Ratings files already matched both releases. No shared addon changes were made.

## Example host prepend

```php
<?php
// Host-managed PHP prepend. Keep outside the document root.
$extendedRoot = '/srv/example/public_html';
$extendedState = __DIR__;
define('EXTENDED_CATALOGUE_HIGH_WATER_PATH', $extendedState . '/catalogue-high-water.json');
$extendedScript = realpath($_SERVER['SCRIPT_FILENAME'] ?? '');
if (is_string($extendedScript) && str_starts_with($extendedScript, $extendedRoot . '/adminzone/')) {
    $extendedHashes = @file($extendedState . '/enforcement.sha256', FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $extendedValid = is_array($extendedHashes) && count($extendedHashes) === 7;
    $extendedSeen = array();
    foreach ($extendedHashes ?: [] as $extendedLine) {
        if (!preg_match('/^([a-f0-9]{64})  ([a-zA-Z0-9_\/.]+)$/D', $extendedLine, $extendedMatch)
            || isset($extendedSeen[$extendedMatch[2]])
            || @hash_file('sha256', $extendedRoot . '/' . $extendedMatch[2]) !== $extendedMatch[1]) {
            $extendedValid = false;
            break;
        }
        $extendedSeen[$extendedMatch[2]] = true;
    }
    if (!$extendedValid) {
        define('EXTENDED_CATALOGUE_UNAVAILABLE', true);
        define('EXTENDED_REMOTE_ADDON_DOWNLOADS', false);
        error_log('Extended addon catalogue disabled: verify enforcement.sha256 and the seven guarded files.');
        // Also protect direct requests during upgrades which replace the CMS loader.
        if (stripos(rawurldecode(explode('?', $_SERVER['REQUEST_URI'] ?? '')[0]), 'admin_extended_addons') !== false
            || stripos((string)json_encode($_GET['page'] ?? ''), 'admin_extended_addons') !== false) {
            http_response_code(503);
            exit('Extended addon catalogue unavailable. Verify the catalogue files against the approved release. Other Admin Zone tools remain available.');
        }
        unset($extendedRoot, $extendedState, $extendedScript, $extendedHashes, $extendedValid, $extendedLine, $extendedMatch, $extendedSeen);
        return;
    }
}
unset($extendedRoot, $extendedState, $extendedScript, $extendedHashes, $extendedValid, $extendedLine, $extendedMatch, $extendedSeen);

if (!defined('EXTENDED_BROWSER_CONFIG_PATH')) define('EXTENDED_BROWSER_CONFIG_PATH', __DIR__ . '/browser-pilot.json');
define('EXTENDED_LOCAL_ADDON_DIRECTORY', __DIR__ . '/pilot-addon-review');
define('EXTENDED_REMOTE_ADDON_DOWNLOADS', true);
```
