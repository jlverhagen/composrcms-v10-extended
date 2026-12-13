<?php
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
$phase=$GLOBALS['W15_SHOUTR']??'pre';
$checks=[];
$ck=function($ok,$key)use(&$checks){
    $checks[$key]=(bool)$ok;
    if(!$ok)throw new RuntimeException($key);
};
try {
    $db=$GLOBALS['SITE_DB'];
    $ck(PHP_SAPI==='fpm-fcgi'&&$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()),'native_admin');
    $ck(addon_installed('chat')&&addon_installed('shoutr')===($phase!=='pre'),'addons');
    $ck(!isset($_POST['shoutbox_message']),'no_post');
    $preserve=function(){
        $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';
        $g=require __DIR__.'/preservation.php';
        return $g['snapshot_keys']===76&&!in_array(false,$g['checks'],true);
    };
    $ck($preserve(),'before76');
    $snapshot=function()use($db){
        $a=[];
        foreach(['chat_active','chat_blocking','chat_events','chat_friends','chat_messages','chat_rooms','chat_sound_effects','reported_content','logged_mail_messages','task_queue'] as $t){
            $rows=array_map('serialize',$db->query_select($t,['*']));
            sort($rows);
            $a[$t]=hash('sha256',serialize($rows));
        }
        return $a;
    };
    $base=$snapshot();
    $file=__DIR__.'/chat-baseline.json';
    if($phase==='pre'){
        $ck(!file_exists($file)&&file_put_contents($file,json_encode($base))!==false,'baseline');
    }
    $ck(json_decode(file_get_contents($file),true)===$base,'ten_tables_before');
    $id=$db->query_select_value_if_there('chat_rooms','MIN(id)',['is_im'=>0]);
    $ck($id!==null,'public_room_exists');
    $ck($db->query_select_value_if_there('chat_rooms','id',['id'=>2147483602])===null,'missing_room_absent');
    if($phase!=='pre')require __DIR__.'/render.php';
    $ck($base===$snapshot(),'ten_tables_after');
    $ck($preserve(),'after76');
    $r=['php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'messages_in_room'=>$db->query_select_value('chat_messages','COUNT(*)',['room_id'=>$id])];
}catch(Throwable$e){$r=array('php'=>PHP_VERSION,'phase'=>$phase,'error'=>get_class($e),'message'=>$e->getMessage(),'checks'=>$checks);}
$f=__DIR__.'/'.$phase.'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Shoutr native checkpoint</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
