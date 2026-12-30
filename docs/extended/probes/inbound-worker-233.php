<?php
// CLI only. Installed on a dedicated synthetic worker copy by the test runner.
use Extended\InboundMembers\Review;
if (PHP_SAPI !== 'cli' || !defined('PRIVATE_233') || PRIVATE_233 !== true || get_option('site_closed') !== '1'
    || !is_file(__DIR__.'/worker-only.flag')) {
    exit(2);
}
require __DIR__.'/worker-service.php';
$GLOBALS['MEMBER_CACHED'] = 2;
$m = static fn() => $db->query_select('f_members',['*'],['id'=>5])[0];
$last = static fn() => $db->query_select(Review::TABLE,['*'],['ir_member'=>5],'ORDER BY ir_revision DESC',1)[0];
$GLOBALS['SITE_INFO']['inbound_members'] = ['source'=>'lab','links'=>[['001',5,$m()['m_join_time']]]];
function boundary233($phase) {
    if (getenv('STOP233') === $phase) {
        fwrite(STDOUT, "BARRIER\n");
        if (trim(fgets(STDIN)) !== 'continue') exit(3);
    }
}
$op = $argv[1];
try {
    if ($op === 'preview') {
        $count = Review::preview("lab|".$argv[2]."|1\n001|Europe/London");
        echo array_search(1,$count,true)."\n";
    } elseif ($op === 'status') {
        $row = $last();
        echo $row['ir_state'].' '.$m()['m_timezone_offset'].' '.$row['ir_revision']."\n";
    } elseif ($op === 'resolve') {
        $before = $m();
        $held = $last();
        $state = Review::decide($held['ir_id'], 'resolve', $argv[3] === 'yes', $argv[2]);
        $row = $last();
        if ($before !== $m() || $row['ir_observed'] !== $argv[2] || $row['ir_resolver'] !== 2
            || !$row['ir_resolved'] || $row['ir_interrupted'] !== $held['ir_state']) exit(5);
        echo $state."\n";
    } elseif ($op === 'restore-preview') {
        $count = Review::preview("lab|".$argv[2]."|1\n001|UTC");
        echo array_search(1,$count,true)."\n";
    } else {
        echo Review::decide($last()['ir_id'],$op,true)."\n";
    }
} catch (DomainException $e) {
    echo $e->getMessage()."\n";
}
