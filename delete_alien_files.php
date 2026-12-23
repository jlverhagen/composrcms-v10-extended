<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    meta_toolkit
 */

// Compare a local installation with path lists from independently verified
// Core and Hub archives. No CMS bootstrap, configuration reads or commands.
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Command-line preview only.');
}
if (empty($argv[1])) {
    fwrite(STDERR, "Usage: php delete_alien_files.php core-paths.txt [addon-paths.txt ...]\nSupply one relative package path per line. No files are deleted.\n");
    exit(2);
}

$known = array();
foreach (array_slice($argv, 1) as $manifest) {
    if (is_link($manifest) || !is_file($manifest) || !is_readable($manifest)) {
        fwrite(STDERR, "A local readable path list is required.\n");
        exit(2);
    }
    $list = new SplFileObject($manifest, 'rb');
    $count = 0;
    foreach ($list as $line) {
        if ($line === false) {
            continue;
        }
        $path = rtrim($line, "\r\n");
        if (($path === '') || str_ends_with($path, '/')) {
            continue;
        }
        if (str_starts_with($path, './')) {
            $path = substr($path, 2);
        }
        if (preg_match('~(^|/)(?:\\.{1,2})?(/|$)|[[:cntrl:]]~', $path) || (strpos($path, '\\') !== false) || (strpos($path, ':') !== false)) {
            fwrite(STDERR, "Invalid package path. Preview cancelled.\n");
            exit(2);
        }
        $known[$path] = true;
        $count++;
    }
    if ($count === 0) {
        fwrite(STDERR, "Empty package path list. Preview cancelled.\n");
        exit(2);
    }
}

echo "Read-only inventory. Unlisted files may be required. Preserve all files pending review.\n";
meta_preview_directory(__DIR__, '', $known);

function meta_preview_directory($base, $prefix, $known)
{
    $entries = @scandir($base);
    if ($entries === false) {
        echo 'Unreadable directory ', json_encode($prefix, JSON_INVALID_UTF8_SUBSTITUTE), "\n";
        return;
    }
    foreach ($entries as $entry) {
        if (($entry === '.') || ($entry === '..')) {
            continue;
        }
        $path = $prefix . $entry;
        $full = $base . '/' . $entry;
        if (is_link($full)) {
            $label = 'Skipped link';
        } elseif (($entry[0] === '.') || str_ends_with($entry, '_custom') || in_array($entry, array('_config.php', 'uploads', 'themes', 'caches', 'exports', 'imports', 'safe_mode_temp', 'backups', 'filedump', 'archive', 'temp', 'releases'), true)) {
            $label = 'Preserved';
        } elseif (is_dir($full)) {
            meta_preview_directory($full, $path . '/', $known);
            continue;
        } elseif (isset($known[$path])) {
            continue;
        } else {
            $label = 'Unlisted';
        }
        echo $label, ' ', json_encode($path, JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE), "\n";
    }
}
