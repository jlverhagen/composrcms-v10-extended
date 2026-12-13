<?php
header('Content-Type: text/xml; charset=utf-8');header("Content-Security-Policy: default-src 'none'");$_COOKIE['w15_probe_padding']=str_repeat('x',5000);
$phase=$GLOBALS['W15_STATIC']??'pre';
$checks=[];
$ck=function($ok,$key)use(&$checks){
    $checks[$key]=(bool)$ok;
    if(!$ok)throw new RuntimeException($key);
};
try {
    $db=$GLOBALS['SITE_DB'];
    $ck(PHP_SAPI==='fpm-fcgi'&&$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()),'native_admin');
    $ck(addon_installed('staff_messaging')===($phase!=='pre')&&addon_installed('static_export')===($phase!=='pre'),'addons');
    $preserve=function(){
        $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';
        $g=require __DIR__.'/preservation.php';
        return $g['snapshot_keys']===76&&!in_array(false,$g['checks'],true);
    };
    $ck(get_option('site_closed')==='1','closed');
    if($phase==='diagnose'){
        $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='diagnose';
        $diag=require __DIR__.'/preservation.php';
        throw new RuntimeException('Diagnostic keys '.implode(',',$diag['changed_keys']));
    }
    $ck($preserve(),'before76');
    $snapshot=function()use($db){
        $a=[];
        foreach(['f_groups','f_group_members','chat_events','chat_friends','chat_messages','chat_rooms','chat_sound_effects','reported_content','logged_mail_messages','task_queue'] as $t){
            $rows=array_map('serialize',$db->query_select($t,['*']));
            sort($rows);
            $a[$t]=hash('sha256',serialize($rows));
        }
        $members=$db->query_select('f_members',['id','m_username','m_avatar_url','m_join_time','m_primary_group','m_validated_email_confirm_code','m_validated'],[],'ORDER BY id');
        $a['avatars']=hash('sha256',serialize($members));
        return $a;
    };
    $base=$snapshot();
    $file=__DIR__.'/static-baseline.json';
    if($phase==='pre'){
        $ck(!file_exists($file)&&file_put_contents($file,json_encode($base))!==false,'baseline');
    }
    $ck(json_decode(file_get_contents($file),true)===$base,'protected_before');
    $count=0;
    $GLOBALS['SITE_INFO']['no_email_output']='1';
    if($phase!=='pre')require __DIR__.'/render.php';
    $ck($base===$snapshot(),'protected_after');
    $ck($preserve(),'after76');
    $r=['php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'variants'=>$count];
}catch(Throwable$e){$r=array('php'=>PHP_VERSION,'phase'=>$phase,'error'=>get_class($e),'message'=>$e->getMessage(),'checks'=>$checks);}
$f=__DIR__.'/'.$phase.'-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($r,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));
ob_clean();echo '<?xml version="1.0" encoding="utf-8"?><response><result><command>Static export native checkpoint</command><stdcommand></stdcommand><stdhtml><div xmlns="http://www.w3.org/1999/xhtml"><p>'.htmlspecialchars(json_encode($r),ENT_QUOTES|ENT_XML1,'UTF-8').'</p></div></stdhtml><stdout></stdout><stderr></stderr><stdnotifications><div xmlns="http://www.w3.org/1999/xhtml"></div></stdnotifications></result></response>';exit();
