<?php
use Extended\InboundMembers\Review;

if (PHP_SAPI !== 'cli' || !defined('PRIVATE_233') || PRIVATE_233 !== true || get_option('site_closed') !== '1') {
    exit(1);
}
// Run only from an isolated CMS fixture bootstrap. IDs 5 and 6 are disposable.
require_once 'sources_custom/inbound_members.php';
require_once 'adminzone/pages/modules_custom/admin_inbound_members.php';
require_code('csrf_filter');
$db = $GLOBALS['SITE_DB'];
$check = static function ($ok, $label) {
    if (!$ok) {
        throw new RuntimeException($label);
    }
};
$blocked = static function ($work) {
    try {
        $work();
    } catch (DomainException $e) {
        return;
    }
    throw new RuntimeException('Expected refusal');
};
$member = static fn($id) => $db->query_select('f_members', ['*'], ['id'=>$id])[0];
$ticket = static fn($id) => $db->query_select(Review::TABLE, ['ir_id'], ['ir_member'=>$id], 'ORDER BY ir_revision DESC', 1)[0]['ir_id'];
$r = 10 + (int)$db->query_select_value(Review::TABLE, 'MAX(ir_revision)');
$before = $member(5);
$other = $member(6);
$check($before['m_timezone_offset'] === 'UTC' && $other['m_timezone_offset'] === 'UTC', 'Fixture baseline');
$links = [];
foreach (['001'=>5, '1'=>6, 'root'=>2, 'guest'=>1] as $key=>$id) {
    $links[] = [(string)$key, $id, $member($id)['m_join_time']];
}
$config = &$GLOBALS['SITE_INFO']['inbound_members'];
$config = ['source'=>'lab','links'=>$links];
$preview = "lab|$r|5\n001|Europe/London\n1|America/Chicago\nroot|Asia/Tokyo\nguest|Asia/Tokyo\nunknown|UTC";
$GLOBALS['MEMBER_CACHED'] = 5;
$blocked(fn() => Review::preview($preview));
$GLOBALS['MEMBER_CACHED'] = 2;
$check(Review::allowed(), 'Admin');
foreach (["wrong|1|1\n001|UTC", "lab|1|1\n001|bad", "lab|1|2\n001|UTC\n001|UTC", "lab|1|2\n001|UTC"] as $bad) {
    $blocked(fn() => Review::preview($bad));
}
$module = new Module_admin_inbound_members();
$post = static function ($action, $fields) use ($module) {
    $_SERVER['REQUEST_METHOD'] = 'POST';
    $_POST = ['ir_action'=>$action, 'csrf_token'=>generate_csrf_token()] + $fields;
    return $module->run()->evaluate();
};
$html = $post('preview', ['ir_snapshot'=>$preview]);
$check(str_contains($html, 'Pending 2.') && str_contains($html, 'Held 2.') && str_contains($html, 'Unlinked 1.'), 'Review screen '.substr(strip_tags($html),0,125));
$check(Review::preview($preview)['previous'] === 2 && $member(5) === $before && $member(6) === $other, 'Repeat preview');
$a = $ticket(5);
$GLOBALS['MEMBER_CACHED'] = 6;
$blocked(fn() => Review::decide($a, 'apply', true));
$GLOBALS['MEMBER_CACHED'] = 2;
$b = $ticket(6);
$check(str_contains($post('apply', ['ir_ticket'=>$a]), 'Explicit review confirmation required') && $member(5) === $before, 'No confirmation');
$check(Review::decide($b, 'reject', true) === 'rejected' && $member(6) === $other, 'Reject');
$blocked(fn() => Review::decide($b, 'apply', true));
$config['links'][0][2]++;
$blocked(fn() => Review::decide($a, 'apply', true));
$config['links'] = $links;
$check(str_contains($post('apply', ['ir_ticket'=>$a, 'ir_confirm'=>'yes']), 'Review result: applied.'), 'Apply');
$changed = $before;
$changed['m_timezone_offset'] = 'Europe/London';
$check($member(5) === $changed, 'Only time zone changed');
$blocked(fn() => Review::decide($a, 'apply', true));
$db->query_update('f_members', ['m_timezone_offset'=>'Asia/Tokyo'], ['id'=>5]);
$blocked(fn() => Review::decide($a, 'undo', true));
$check($member(5)['m_timezone_offset'] === 'Asia/Tokyo', 'Undo preserved later local edit');
$db->query_update('f_members', ['m_timezone_offset'=>'Europe/London'], ['id'=>5]);
$check(Review::decide($a, 'undo', true) === 'reverted' && $member(5) === $before, 'Restore');
$single = static fn($rev, $zone) => Review::preview("lab|$rev|1\n001|$zone");
$single(++$r, 'Europe/London');
$c = $ticket(5);
$check($single($r, 'Asia/Tokyo')['held'] === 1, 'Conflict');
$blocked(fn() => Review::decide($c, 'apply', true));
$single(++$r, 'Europe/London');
$c = $ticket(5);
$check($single(++$r, 'UTC')['unchanged'] === 1, 'Newer local match');
$blocked(fn() => Review::decide($c, 'apply', true));
$single(++$r, 'Europe/London');
$c = $ticket(5);
$db->query_update('f_members', ['m_timezone_offset'=>'Asia/Tokyo'], ['id'=>5]);
$blocked(fn() => Review::decide($c, 'apply', true));
$check($member(5)['m_timezone_offset'] === 'Asia/Tokyo', 'Local change preserved');
$db->query_update('f_members', ['m_timezone_offset'=>'UTC'], ['id'=>5]);
$db->query_update(Review::TABLE, ['ir_created'=>time()-1900], ['ir_id'=>$c]);
$blocked(fn() => Review::decide($c, 'apply', true));
$config['links'] = [['001', 3, $member(3)['m_join_time']]];
$check($single(++$r, 'Europe/London')['held'] === 1, 'Historical identity');
$config['links'] = $links;
$single(++$r, 'Europe/London');
$c = $ticket(5);
foreach (['applying', 'undoing', 'uncertain'] as $state) {
    $db->query_update(Review::TABLE, ['ir_state'=>$state], ['ir_id'=>$c]);
    $blocked(fn() => Review::decide($c, 'apply', true));
    $check($single(++$r, 'Asia/Tokyo')['held'] === 1, 'Claim on hold');
}
$fields = ['ir_ticket'=>$c,'ir_confirm'=>'yes'];
$check(str_contains($post('resolve', $fields + ['ir_observed'=>'Europe/London']), 'Verify the current time zone'), 'Incorrect observation');
$check(str_contains($post('resolve', $fields + ['ir_observed'=>'UTC']), 'Review result: resolved.'), 'Resolve through module');
$check($member(5) === $before, 'Resolution did not update member');
$blocked(fn() => Review::decide($c, 'resolve', true, 'UTC'));
$history = $db->query_select(Review::TABLE, ['*'], null, 'ORDER BY ir_id');
$module->uninstall();
$module->install();
$check($db->query_select(Review::TABLE, ['*'], null, 'ORDER BY ir_id') === $history, 'History survived');
$check($member(5) === $before && $member(6) === $other, 'Members preserved');
echo PHP_VERSION." PASS review $r\n";
