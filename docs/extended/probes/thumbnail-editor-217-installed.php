<?php
// Private FastCGI workflow. The existing W15 bootstrap verifies the private socket and datadir.
if (PHP_SAPI !== 'fpm-fcgi' || get_db_site() !== 'w15thumbs' || !addon_installed('thumbnail_editor') ||
    get_option('site_closed') !== '1' || ini_get('sendmail_path') !== '/bin/false' ||
    ini_get('mysqli.default_socket') !== __DIR__.'/db.sock' || realpath(get_custom_file_base()) !== __DIR__.'/site') {
    exit('fixture only');
}
$scenario = $_SERVER['W15_CASE'];
if (!in_array($scenario, ['png','jpg','filedump','foreign','stop_before','stop_after','resume_before','resume_after'], true)) {
    exit('unknown case');
}
$GLOBALS['MEMBER_CACHED'] = 2;
if (!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())) {
    exit('missing fixture admin');
}
$is_dump = in_array($scenario, ['filedump','foreign'], true);
$jpeg = $scenario === 'jpg';
$resume = str_starts_with($scenario,'resume_');
$stop = str_starts_with($scenario,'stop_');
$afterRename = str_ends_with($scenario,'_after');
$marker = __DIR__.'/interruption-'.PHP_VERSION.'-'.($afterRename?'after':'before').'.json';
if ($resume) {
    [$name,$initial]=json_decode(file_get_contents($marker),true);
    if (!preg_match('/^fixture217_[0-9a-f]{16}\.png$/D',$name)) {exit('FAIL marker');}
} else {
    $name = 'fixture217_'.bin2hex(random_bytes(8)).($jpeg ? '.jpg' : '.png');
}
$src = ($is_dump ? 'uploads/filedump/' : 'uploads/attachments/').$name;
$dst = $is_dump ? 'uploads/auto_thumbs/16__'.url_to_filename(get_custom_base_url().'/'.$src) : 'uploads/attachments_thumbs/'.$name;
if (!$resume) {
    if (file_exists($src) || file_exists($dst)) {
        exit('fixture exists');
    }
    $write = function ($path,$width,$height) use ($jpeg) {
        $im = imagecreatetruecolor($width,$height);
        imagefill($im,0,0,0xff0000);
        imagefilledrectangle($im,intdiv($width,2),0,$width-1,$height-1,0x00ff00);
        if (!($jpeg ? imagejpeg($im,$path,95) : imagepng($im,$path))) {
            exit('fixture error');
        }
    };
    $write($src,1200,600);
    $write($dst,8,8);
    $db = $GLOBALS['SITE_DB'];
    if ($is_dump) {
        $db->query_insert('filedump', ['path'=>'/','name'=>$name,'description'=>'fixture','the_member'=>$scenario==='foreign'?3:2]);
    } else {
        $db->query_insert('attachments', ['a_add_time'=>time(),'a_last_downloaded_time'=>null,'a_num_downloads'=>0,'a_original_filename'=>$name,'a_thumb_url'=>$dst,'a_description'=>'fixture','a_url'=>$src,'a_file_size'=>filesize($src),'a_member_id'=>2]);
    }
}
$snapshot = function () use ($src,$dst) {
    clearstatcache();
    return [hash_file('sha256',__DIR__.'/site/'.$src), hash_file('sha256',__DIR__.'/site/'.$dst)];
};
$before = $snapshot();
register_shutdown_function(function () use ($before,$scenario,$snapshot) {
    $after = $snapshot();
    echo "\nFILES ".$scenario.' '.($after[0]===$before[0]?'same':'changed').' '.($after[1]===$before[1]?'same':'changed')."\n";
});
$endpoint = file_get_contents(get_file_base().'/data_custom/upload-crop/upload_crop_v1.2.php');
// End only this private request. No interruption switches are installed in the runtime.
$key='thumb217_'.hash('sha256',$dst);
if ($stop) {
    $file=fopen($marker,'xb');
    fwrite($file,json_encode([$name,$before]));
    fclose($file);
    $point='$saved = @rename($path, $destination);';
    if (substr_count($endpoint,$point)!==1) {exit('FAIL checkpoint');}
    $endpoint=str_replace($point,($afterRename?$point:'').'exit("STOPPED");',$endpoint);
}
if ($resume) {
    $state=json_decode($GLOBALS['SITE_DB']->query_select_value_if_there('values_elective','the_value',['the_name'=>$key])??'',true);
    if (!isset($state['stage']) || $initial[0]!==$before[0] || $before[1]!==$state[$afterRename?'pending':'before']) {exit('FAIL interrupted state');}
    $stage=dirname($dst).'/.thumb-'.$state['stage'];
    if (file_exists($stage)===$afterRename) {exit('FAIL stage');}
}
$start = strpos($endpoint,'function thumbnail_editor_number(');
$end = strpos($endpoint,"require_code('attachments');");
if ($start === false || $end === false || $end <= $start) {
    exit('unexpected endpoint');
}
eval(substr($endpoint,$start,$end-$start));
$render = function ($post) use ($endpoint,$end,$src,$dst) {
    $_GET=['file'=>$src,'thumb'=>$dst,'thumb_width'=>'16','thumb_height'=>'8'];
    $_POST=$post;
    $_SERVER['REQUEST_METHOD']=$post?'POST':'GET';
    ob_start();
    eval(substr($endpoint,$end));
    return ob_get_clean();
};
$view=$render([]);
if ($before!==$snapshot() || !str_contains($view,'1200 × 600') || $scenario==='foreign') {
    exit('FAIL view');
}
$fields=['action'=>'preview','x1'=>($resume && $afterRename?'0':'800'),'y1'=>'100','w'=>'200','h'=>'100','csrf_token'=>generate_csrf_token()];
$preview=$render($fields);
if ($before!==$snapshot() || !preg_match('/name="revision" value="([a-f0-9]{64})"/',$preview,$matches)) {
    exit('FAIL preview');
}
$result=$render(['action'=>'save','confirm'=>'1','revision'=>$matches[1]]+$fields);
$after=$snapshot();
if (!str_contains($result,'Thumbnail saved') || $after[0]!==$before[0] || $after[1]===$before[1] ||
    array_slice(getimagesize($dst),0,3)!==[16,8,$jpeg?IMAGETYPE_JPEG:IMAGETYPE_PNG]) {
    exit('FAIL save');
}
$im=imagecreatefromstring(file_get_contents($dst));
$pixel=imagecolorsforindex($im,imagecolorat($im,8,4));
if ($resume) {
    $record=json_decode(thumbnail_editor_state($key),true);
    if (file_exists($stage) || $record!==['version'=>$after[1]]) {exit('FAIL recovery');}
    unlink($marker);
}
if (($resume && $afterRename) ? ($pixel['red']<200 || $pixel['green']>45) : ($pixel['green']<200 || $pixel['red']>45)) {
    exit('FAIL pixel');
}
echo "PASS ".$scenario."\n";
