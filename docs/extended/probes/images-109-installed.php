<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['iotds','thumbnail_editor','seed','save','first','switch','again'],true)) exit('isolation');
$probe = new mysqli('localhost','fixture','','fresh');
if ($probe->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('database');
$probe->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
$db = $GLOBALS['SITE_DB'];
foreach ([$db,$GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath')[0];
    if ($info['dbname'] !== 'fresh' || $info['basepath'] !== $dir.'/db/' || $conn->get_table_prefix() !== 'cms_') exit('database');
}


function early($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
}
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) {
    if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if (!in_array($phase,['seed','save','first','switch','again'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['iotds','thumbnail_editor'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }




        foreach (['users_inactive_occasionals','iotds','iotds2','blocks/main_iotd','images'] as $code) require_code($code);
        require_lang('iotds');
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $file=$dir.'/images.json';
        if ($phase==='seed') {
            early(!$db->query_select('iotd',['id']),'fresh');
            create_session($admin,1);
            $state=[];
        } else {
            early(get_member()===$admin,'admin');
            $state=json_decode(file_get_contents($file),true);
        }
        foreach (['png','jpg'] as $ext) {
            $src='uploads/attachments/w15crop.'.$ext;
            $dest='uploads/attachments_thumbs/w15small.'.$ext;
            if ($phase==='seed') {
                early(!file_exists($src) && !file_exists($dest),'unique');
                $image=imagecreatetruecolor(96,64);
                imagefill($image,0,0,0xff0000);
                imagefilledrectangle($image,48,0,95,63,0x00ff00);
                if ($ext==='png') imagepng($image,$src); else imagejpeg($image,$src,96);
                $state[$ext]['hash']=hash_file('sha256',$src);
            } else {
                if ($phase==='save') $state[$ext]['saved']=hash_file('sha256',$src);
                early(hash_file('sha256',$src)===$state[$ext]['saved'] && array_slice(getimagesize($src),0,2)===[96,64],'source');
                $img=imagecreatefromstring(file_get_contents($dest));
                early(imagesx($img)===16 && imagesy($img)===16,'size');
                $rgb=imagecolorsforindex($img,imagecolorat($img,8,8));
                early($rgb['green']>200 && $rgb['red']<45,'pixel');
                if ($phase==='save') {
                    $state[$ext]['id']=add_iotd($src,'W15 image '.$ext,'Private '.$ext,$dest,0,0,0,0,'Fixture');
                    $state[$ext]['thumb']=hash_file('sha256',$dest);
                }
                early(hash_file('sha256',$dest)===$state[$ext]['thumb'],'thumb');
            }
        }
        if ($phase==='seed' || $phase==='save') file_put_contents($file,json_encode($state));
        if ($phase!=='seed') {
            $expected=in_array($phase,['save','first'])?'png':'jpg';
            $id=$state[$expected]['id'];
            if (in_array($phase,['save','switch'])) set_iotd($id);
            early(array_column($db->query_select('iotd',['id'],['is_current'=>1]),'id')===[$id],'current');
            $block=new Block_main_iotd();
            foreach (['current','random'] as $mode) {
                $out=$block->run(['param'=>$mode,'zone'=>'site'])->evaluate();
                early(str_contains($out,'W15 image ') && str_contains($out,'w15small.'),'block '.$mode);
                if ($mode==='current') early(str_contains($out,'W15 image '.$expected) && str_contains($out,'w15small.'.$expected),'selection');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
