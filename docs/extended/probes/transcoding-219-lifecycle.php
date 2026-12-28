<?php
if (PHP_SAPI!=='cli') exit(1);
$root=getcwd();
if (!str_starts_with(basename($root),'worker219.') || ini_get('mysqli.default_socket')!==$root.'/db.sock' || ini_get('sendmail_path')!=='/bin/false') exit(1);
if (!is_file($root.'/allow-private-matrix')) exit(1);
$FILE_BASE = $root.'/site';
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
chdir($FILE_BASE);
$_SERVER['SCRIPT_NAME']='/index.php';
$_SERVER['REQUEST_URI']='/index.php';
$_SERVER['REMOTE_ADDR']='127.0.0.1';
$_SERVER['REQUEST_METHOD']='GET';
require $FILE_BASE.'/sources/global.php';
if (get_db_site()!=='private219' || get_option('site_closed')!=='1' || get_custom_file_base()!==$root.'/site') exit(1);

require_code('attachments3');
require_code('local_video_jobs');
$db = $GLOBALS['SITE_DB'];
$id = intval($argv[1]);
$phase = $argv[2];
$media = local_video_media('attachments', $id);
local_video_check($db->query_select_value('attachments', 'a_description', array('id' => $id)) === 'keep' && $media['a_member_id'] === 2 &&
    str_ends_with($media['a_url'], '.bin'), 'Not the protected fixture');
$ref = array('a_id' => $id);
if ($phase === 'share') {
    // Isolate this seed from the other records in the test installation.
    $db->query_update('attachment_refs', array('r_referer_id' => 'fixture219a_' . $id),
        $ref + array('r_referer_type' => 'comcode_page', 'r_referer_id' => '1'), '', 1);
    $db->query_insert('attachment_refs', $ref + array('r_referer_type' => 'comcode_page', 'r_referer_id' => 'fixture219b_' . $id));
    local_video_check(intval($db->query_select_value('attachment_refs', 'COUNT(*)', $ref)) === 2, 'Missing references');
} elseif ($phase === 'detach') {
    delete_comcode_attachments('comcode_page', 'fixture219a_' . $id, $db, true);
    local_video_check(intval($db->query_select_value('attachment_refs', 'COUNT(*)', $ref)) === 1 &&
        local_video_media('attachments', $id) === $media && is_file($media['a_url']), 'Shared attachment changed');
} elseif ($phase === 'last') {
    delete_comcode_attachments('comcode_page', 'fixture219b_' . $id, $db, true);
    local_video_check(!$db->query_select('attachment_refs', array('id'), $ref) &&
        !$db->query_select('attachments', array('id'), array('id' => $id)), 'Deletion failed');
    clearstatcache(true);
    local_video_check(!file_exists($media['a_url']), 'Current file retained for review');
    echo "Current file removed\n";
} else {
    exit(1);
}
echo "PASS $id $phase\n";
