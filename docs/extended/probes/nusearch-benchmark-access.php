<?php
// Offline fixture. Stop before warmup, SQL or indexing. One actor per process.
if (PHP_SAPI !== 'cli') {
    exit(2);
}
$actor = $argv[1];
$requested = intval($argv[2]);
$FORUM_DRIVER = new class {
    public function is_super_admin($member) { return $member === 2; }
};
function get_member() { return array('guest' => 1, 'admin' => 2, 'member' => 3)[$GLOBALS['actor']]; }
function access_denied($reason) { throw new RuntimeException($reason); }
function addon_installed($name) { return true; }
function get_param_string($key, $default) { return $default; }
function get_param_integer($key, $default) {
    if ($key === 'iterations') {
        return $GLOBALS['requested'];
    }
    if ($key === 'problematic_only') {
        throw new RuntimeException('stop before warmup');
    }
    return $default;
}
$source = file_get_contents(dirname(__DIR__, 3) . '/data_custom/search_test.php');
$entry = explode("require(\$FILE_BASE . '/sources/global.php');", $source, 2)[1];
$entry = str_replace('$problematic_only =', '$GLOBALS["observed"] = $iterations; $problematic_only =', $entry);
try {
    eval($entry);
    exit(1);
} catch (RuntimeException $e) {
    $expected = ($actor === 'admin') ? 'stop before warmup' : 'ADMIN_ONLY';
    if ($e->getMessage() !== $expected) {
        throw $e;
    }
}
if (($actor === 'admin') && ($observed !== intval($argv[3]))) {
    exit(1);
}
echo "PASS $actor\n";
