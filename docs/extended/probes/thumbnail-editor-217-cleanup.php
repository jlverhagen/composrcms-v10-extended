<?php
// Private FastCGI workflow. The existing W15 bootstrap verifies the private socket and datadir.
if (PHP_SAPI !== 'fpm-fcgi' || get_db_site() !== 'w15thumbs' ||
    get_option('site_closed') !== '1' || ini_get('sendmail_path') !== '/bin/false' ||
    ini_get('mysqli.default_socket') !== __DIR__.'/db.sock' || realpath(get_custom_file_base()) !== __DIR__.'/site') {
    exit('fixture only');
}
// Run only in a dedicated disposable batch after both kinds of successful save.
if (!str_starts_with(basename(__DIR__), 'thumb217.') || !is_file(__DIR__.'/allow-fixture-cleanup')) {
    exit('fixture only');
}
require_code('caches3');
require_code('hooks/systems/cleanup/image_thumbs');
$db=$GLOBALS['SITE_DB'];
$hook=object_factory('Hook_cleanup_image_thumbs',true);
if ($hook===null || !is_callable([$hook,'run'])) {exit('FAIL dispatcher');}
$records=function()use($db){
    return $db->query_select('values_elective',['the_name','the_value'],null,"WHERE the_name LIKE 'thumb217%' ORDER BY the_name");
};
$snapshot=function()use($db,$records){
    $all=$records();
    $keys=array_column($all,'the_value','the_name');
    $kept=[];
    $attachments=$db->query_select('attachments',['id','a_thumb_url']);
    foreach ($attachments as $row) {
        $path=rawurldecode($row['a_thumb_url']);
        if (isset($keys['thumb217_'.hash('sha256',$path)])) {
            $kept[$row['id']]=[$path,hash_file('sha256',$path)];
        }
    }
    $dump=[];
    foreach (glob('uploads/auto_thumbs/*') as $path) {
        if (isset($keys['thumb217_'.hash('sha256',$path)])) {
            $dump[$path]=hash_file('sha256',$path);
        }
    }
    if (!$kept || !$dump) {exit('FAIL manual fixtures');}
    return [$all,$kept,$dump];
};
$random=bin2hex(random_bytes(16));
$auto='uploads/auto_thumbs/unmanaged-'.$random.'.png';
$stage='uploads/auto_thumbs/.thumb-'.$random;
foreach ([$auto,$stage] as $file) {
    $h=fopen($file,'xb');fwrite($h,$random);fclose($h);
}
$before=$snapshot();
erase_thumb_cache();
clearstatcache();
if (file_exists($auto) || file_get_contents($stage)!==$random || $snapshot()!==$before) {exit('FAIL selective cleanup');}
unlink($stage);
echo "PASS cleanup ".count($before[0])." records ".count($before[1])." attachments ".count($before[2])." auto\n";
