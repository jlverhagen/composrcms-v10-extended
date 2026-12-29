<?php
namespace Extended\TranslationPreview;

if (PHP_SAPI !== 'cli') {
    exit;
}

// Fixed regular-file subset of ustar. No extensions, links or filesystem metadata.
function member(string $path, string $data): string
{
    check(strlen($path) <= 100, 'Archive path too long');
    $header = pack('a100a8a8a8a12a12a8a1a100a6a2', $path, '0000644', '0000000', '0000000',
        sprintf('%011o', strlen($data)), '00000000000', '        ', '0', '', 'ustar', '00');
    $header = str_pad($header, 512, "\0");
    $checksum = array_sum(unpack('C*', $header));
    $header = substr_replace($header, sprintf("%06o\0 ", $checksum), 148, 8);
    return $header . $data . str_repeat("\0", (512 - strlen($data) % 512) % 512);
}

function registry(string $addon, array $paths): string
{
    // Only validated identifiers and canonical CMS paths enter generated code.
    $list = var_export($paths, true);
    return <<<PHP
<?php
class Hook_addon_registry_{$addon}
{
    public function get_chmod_array(\$runtime = false) { return []; }
    public function get_version() { return 10.0; }
    public function get_category() { return 'Translations'; }
    public function get_author() { return ''; }
    public function get_copyright_attribution() { return []; }
    public function get_licence() { return ''; }
    public function get_description() { return 'Private translation package'; }
    public function get_applicable_tutorials() { return []; }
    public function get_dependencies() { return ['requires' => [], 'recommends' => [], 'conflicts_with' => []]; }
    public function get_default_icon() { return 'themes/default/images/icons/48x48/menu/adminzone/style/language/language.png'; }
    public function get_file_list() { return $list; }
}

PHP;
}

function package_translations(array $args): array
{
    check(count($args) >= 5, 'Expected package-plan CORE STAGE ID ...');
    [, $op, $core, $stage] = $args;
    validate_roots($core, $stage);
    $approval = null;
    if ($op === 'package') {
        $approval = array_pop($args);
        check(array_pop($args) === '--confirm', 'Package approval required');
    }
    $ids = array_slice($args, 4);
    check(count($ids) >= 1 && count($ids) <= 128, 'Select one to 128 imports');
    $lock = fopen($core, 'r');
    $stageLock = fopen($stage, 'r');
    check(flock($lock, LOCK_EX | LOCK_NB) && flock($stageLock, LOCK_EX | LOCK_NB), 'Busy');
    $files = $hashes = [];
    $total = 0;
    $language = null;
    foreach ($ids as $id) {
        check(preg_match('/^[0-9a-f]{64}$/D', $id) === 1, 'Invalid ID');
        $name = ".translation-$id.json";
        $marker = "$stage/$name.rolled-back";
        check(!file_exists($marker) && !is_link($marker), 'Rolled back');
        $raw = read_input($stage, $name, true, true, $hashes);
        check(hash('sha256', $raw) === $id, 'Journal changed');
        $record = json_decode($raw, true, 16, JSON_THROW_ON_ERROR);
        $report = $record['report'];
        $path = $report['target'];
        check($record['roots'] === [$core, $stage] && $report['format'] === 2 && $record['before'] === null
            && $report['sha256'][$path] === null && !isset($files[$path]), 'Only distinct new files can be packaged');
        check(preg_match('~^(lang_custom|pages/comcode_custom)/([A-Z]{2,3}(?:_[A-Z]{2})?)/(404|[a-z][a-z0-9_]{0,79})\.(ini|txt)$~D', $path, $m)
            && ($m[1] === 'lang_custom') === ($m[4] === 'ini') && $m[2] !== 'EN', 'Invalid path');
        $language ??= $m[2];
        check($language === $m[2], 'Mixed languages');
        $data = read_input($core, $path, true, false, $hashes);
        $total += strlen($data);
        check($total <= 8388608 && hash('sha256', $data) === $report['output_sha256'], 'Changed or oversized payload');
        $files[$path] = $data;
    }
    $addon = 'language_' . $language;
    $suffix = "hooks/systems/addon_registry/$addon.php";
    foreach (['sources', 'sources_custom'] as $base) {
        check(read_input($core, "$base/$suffix", false, false, $hashes) === null, 'Existing language registry');
    }
    $hook = "sources_custom/$suffix";
    ksort($files, SORT_STRING);
    $files[$hook] = registry($addon, array_merge([$hook], array_keys($files)));
    $files['addon.inf'] = '';
    foreach (['name' => $addon, 'author' => '', 'organisation' => '', 'version' => '10',
        'category' => 'Translations', 'copyright_attribution' => '', 'licence' => '',
        'description' => 'Private translation package', 'incompatibilities' => '', 'dependencies' => ''] as $key => $value) {
        $files['addon.inf'] .= $key . '="' . $value . "\"\n";
    }
    $tar = '';
    $manifest = [];
    foreach ($files as $path => $data) {
        $tar .= member($path, $data);
        $manifest[$path] = hash('sha256', $data);
    }
    $tar .= str_repeat("\0", 1024);
    $digest = hash('sha256', $tar);
    $file = "$addon-$digest.tar";
    if ($op === 'package') {
        check($approval === $digest, 'Package changed');
        umask(0077);
        $output = "$stage/$file";
        if (file_exists($output)) {
            check(realpath($output) === $output && is_file($output) && (fileperms($output) & 077) === 0 &&
                stat($output)['nlink'] === 1 && hash_file('sha256', $output) === $digest, 'Existing package conflict');
        } else {
            publish($output, $tar, 0600, null);
        }
    }
    return ['mode' => $op, 'filename' => $file, 'sha256' => $digest, 'members' => $manifest];
}
