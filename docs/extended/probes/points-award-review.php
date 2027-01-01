<?php
/** Offline operator tool. Run outside the web root with a backed-up, quiescent site. */
if (PHP_SAPI !== 'cli' || !isset($argv[4])) {
    exit(2);
}
$FILE_BASE = realpath($argv[1]);
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
if (!$FILE_BASE || !is_file($FILE_BASE . '/_config.php') || !chdir($FILE_BASE)) {
    exit(2);
}
$_SERVER['SCRIPT_NAME'] = '/index.php';
require $FILE_BASE . '/sources/global.php';
require_code('points2');

$table = $argv[2];
$member = intval($argv[3]);
$source = $argv[4];
$decision = $argv[5] ?? 'inspect';
$expected = $argv[6] ?? '';
if (!in_array($table, ['bank_payouts', 'banner_rewards'], true) || $member <= 0 || $source === '') {
    exit(2);
}

$ok = points_award_locked($member, static function () use ($table, $member, $source, $decision, $expected) {
    $db = $GLOBALS['SITE_DB'];
    $key = ['a_member' => $member, 'a_source' => $source];
    $row = $db->query_select($table, ['*'], $key, '', 1)[0] ?? null;
    if (!$row || $row['a_state'] !== 'pending') {
        return false;
    }
    $current = points_award_balance($member);
    $token = hash('sha256', serialize([get_file_base(), $table, $row, $current]));
    if ($decision === 'inspect') {
        echo json_encode(['claim' => $row, 'current' => $current, 'review' => $token], JSON_THROW_ON_ERROR) . PHP_EOL;
        return true;
    }
    if ($expected !== $token || !in_array($decision, ['paid', 'retry'], true)) {
        return false;
    }
    // Never release an ambiguous claim solely because of an equal balance.
    // The operator must independently reconcile the gift log and account first.
    if ($decision === 'retry' && $current !== intval($row['a_before'])) {
        return false;
    }
    if (intval($db->query_update($table, ['a_state' => $decision], $row, '', 1, null, true)) !== 1) {
        return false;
    }
    echo "Recorded " . $decision . ". No points transferred." . PHP_EOL;
    return true;
});
if (!$ok) {
    fwrite(STDERR, "Review refused. Inspect the current pending record and reconcile it first.\n");
    exit(1);
}
