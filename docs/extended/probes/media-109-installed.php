<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['getid3','mediaelement','pdf_viewer','extended_media_rendering','session','video','audio','render','repeat'],true)) exit('isolation');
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
    if (!in_array($phase,['session','video','audio','render','repeat'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['getid3','mediaelement','pdf_viewer','extended_media_rendering'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }


        foreach (['galleries','galleries2','media_renderer','config2','users_inactive_occasionals'] as $code) require_code($code);
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $local='uploads/website_specific/w15_mediaelement_1209/';
        $url=get_custom_base_url().'/'.$local;
        if ($phase==='session') {
            early(addon_installed('galleries') && addon_installed('unvalidated'),'dependencies');
            set_option('allow_audio_videos','1');
            create_session($admin,1);
        } else {
            early(get_member()===$admin,'session');
            $poster=$local.'poster.png';
            foreach (['video'=>'blue.webm','audio'=>'silence.mp3'] as $kind=>$name) {
                if ($phase===$kind) {
                    $level=error_reporting();
                    [$w,$h,$seconds]=get_video_details(__DIR__.'/'.$local.$name,$name,true);
                    early(error_reporting()===$level && is_int($seconds),'metadata');
                    if ($kind==='video') early($w>0 && $h>0,'size');
                    $id=add_video('W15'.$kind,'root','W15 local '.$kind,$local.$name,$poster,0,0,0,0,'',$seconds,$w??320,$h??30,$admin);
                    file_put_contents($dir.'/'.$kind.'.json',json_encode([$id,$seconds,$w??320,$h??30]));
                }
                if (in_array($phase,['render','repeat'])) {
                    [$id,$seconds,$w,$h]=json_decode(file_get_contents($dir.'/'.$kind.'.json'),true);
                    $row=$db->query_select('videos',['*'],['id'=>$id])[0];
                    early([$row['url'],$row['validated'],$row['video_length'],$row['video_width'],$row['video_height']]===[$local.$name,0,$seconds,$w,$h],'stored '.$kind);
                    $out=show_gallery_video_media($url.$name,$url.'poster.png',$w,$h,$seconds,$admin)->evaluate();
                    early(str_contains($out,'<'.$kind.' ') && str_contains($out,$name) && str_contains($out,'player_'),'player '.$kind);
                }
            }
            if (in_array($phase,['render','repeat'])) {
                require_code('comcode');
                $pdf=comcode_to_tempcode('[media type="pdf" mime_type="application/pdf" width="700" height="600" description="W15 PDF"]'.$url.'owned-two-pages.pdf[/media]')->evaluate();
                early(substr_count($pdf,'<iframe ')===1 && str_contains($pdf,'gallery_pdf') && str_contains($pdf,'owned-two-pages.pdf'),'pdf');
                $cnn='https://edition.cnn.com/2026/video/w15-owned-fixture.html';
                $attrs=['mime_type'=>'video/mp4','width'=>'416','height'=>'234','thumb'=>'0','filename'=>'w15-owned-fixture.html','description'=>'W15 CNN','filesize'=>'0','framed'=>'0'];
                push_media_mode(MEDIA_LOWFI);
                try {
                    $low=render_media_url($cnn,$cnn,$attrs,false,$admin,MEDIA_TYPE_VIDEO,'video_cnn')->evaluate();
                    early(str_contains($low,'w15-owned-fixture.214x122.jpg') && !str_contains($low,'.swf'),'fallback');
                } finally {
                    pop_media_mode();
                }
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
