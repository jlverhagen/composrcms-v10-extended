<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'synd31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['image_syndication','gallery_syndication','cold','warm','large'],true)) exit('isolation');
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
    if (!in_array($phase,['cold','warm','large'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['image_syndication','gallery_syndication'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        require_code('config2');
        require_code('upload_syndication');
        require_code('hooks/systems/upload_syndication/photobucket');
        $photo=new Hook_upload_syndication_photobucket();
        early(!$photo->is_enabled() && !$photo->is_authorised(),'disabled');
        early($photo->get_reference_precedence()===UPLOAD_PRECEDENCE_HIGH && !$photo->happens_always(),'precedence');
        early(get_upload_syndication_json(CMS_UPLOAD_IMAGE)===[null,''],'default');
        set_option('photobucket_client_id','fixture');
        set_option('photobucket_client_secret','fixture');
        early($photo->is_enabled() && !$photo->is_authorised(),'configured');
        foreach ([CMS_UPLOAD_IMAGE,CMS_UPLOAD_VIDEO] as $type) {
            [$json,$filter]=get_upload_syndication_json($type);
            $data=json_decode($json,true,512,JSON_THROW_ON_ERROR);
            early($data['photobucket']===['label'=>'Photobucket','authorised'=>false] && $filter==='','filter'.json_encode([$type,$data,$filter]));
        }
        early(get_upload_syndication_json(CMS_UPLOAD_AUDIO)===[null,''],'audio');
        foreach (['webm','pdf','ogg','ogv'] as $ext) early($photo->syndicate('','','fixture.'.$ext,'','')===null,'unsupported');
        set_option('photobucket_client_id','');
        set_option('photobucket_client_secret','');
        require_code('photobucket/PBAPI/Response/phpserialize');
        $parser=new PBAPI_Response_phpserialize();
        $response=['status'=>'OK','content'=>['album'=>['title'=>'Café']]];
        early($parser->parse(serialize($response),true)===$response['content'],'parse');
        require_code('gallery_syndication');
        require_code('hooks/systems/page_groupings/gallery_syndication');
        $items=(new Hook_page_groupings_gallery_syndication())->run();
        $links=array_column(array_column($items,2),0);
        early(in_array('vimeo_oauth',$links,true) && in_array('youtube_oauth',$links,true),'links');
        $providers=['vimeo'=>new Hook_video_syndication_vimeo(),'youtube'=>new Hook_video_syndication_youtube()];
        $urls=['vimeo'=>'https://vimeo.com/123','youtube'=>'https://www.youtube.com/watch?v=W15Fixture'];
        foreach ($providers as $key=>$provider) {
            early(!$provider->is_active() && $provider->recognises_as_remote($urls[$key]),$key);
            early(!$provider->recognises_as_remote('https://fresh.invalid/local.mp4'),'local');
        }
        require_code('galleries');
        require_code('galleries2');
        require_code('seo2');
        $file=$dir.'/video-id';
        if ($phase==='cold') {
            early(get_local_videos()===[],'empty');
            add_gallery('w15parent','W15 parent','','','root');
            add_gallery('w15child','W15 child','','','w15parent');
            $row=['edit_date'=>null,'add_date'=>1700000000,'allow_rating'=>1,'allow_comments'=>0,
                'allow_trackbacks'=>0,'notes'=>'','submitter'=>get_member(),'url'=>'uploads/galleries/w15.mp4',
                'thumb_url'=>'uploads/galleries/w15.png','cat'=>'w15child','validated'=>1,
                'video_views'=>0,'video_length'=>10,'video_width'=>48,'video_height'=>48];
            $row+=insert_lang('title','W15Video',2);
            $row+=insert_lang_comcode('description','[b]Fixture[/b]',3);
            $id=$db->query_insert('videos',$row,true);
            seo_meta_set_for_explicit('video',strval($id),'example, sample','Fixture');
            file_put_contents($file,strval($id));
        }
        $id=intval(file_get_contents($file));
        $snapshot=fn()=>[$db->query_select('videos',['*']),$db->query_select('video_transcoding',['*'])];
        $before=$snapshot();
        early(count($before[0])===1 && $before[1]===[],'baseline');
        if ($phase==='large') {
            $template=$db->query_select('galleries',['*'],['name'=>'w15child'])[0];
            for ($i=0;$i<500;$i++) {
                $template['name']='w15extra'.strval($i);
                if ($i<2) $template['parent_id']='w15extra'.strval(1-$i);
                else $template['parent_id']='root';
                $db->query_insert('galleries',$template);
            }
            early($db->query_select_value('galleries','COUNT(*)')>=500,'large');
        }
        $video=get_local_videos($id)[$id];
        early($video['title']==='W15Video' && str_contains($video['description'],'Fixture'),'title'.json_encode([$video['title'],$video['description']]));
        early($video['url']===get_custom_base_url().'/uploads/galleries/w15.mp4','url');
        early($video['validated'] && $video['allow_rating'] && !$video['allow_comments'],'flags');
        early(array_values($video['tags'])===['w15parent','w15child','example','sample'],'tags'.json_encode($video['tags']));
        foreach ($providers as $provider) early($provider->get_remote_videos($id)===[],'mapping');
        sync_video_syndication($id);
        require_code('hooks/systems/cron/gallery_syndication');
        $cron=new Hook_cron_gallery_syndication();
        $cron->run();
        $stamp=get_value('last_gallery_syndication');
        early(intval($stamp)>0,'cron');
        $cron->run();
        early(get_value('last_gallery_syndication')===$stamp && $snapshot()===$before,'unchanged');
        $missing=$before[0][0];
        $missing['cat']='w15missing';
        $fallback=_get_local_video($missing);
        early(array_values($fallback['tags'])===['example','sample'],'missing category');
        early(_get_local_video($missing)===$fallback && get_local_videos($id)[$id]===$video,'cached');
        if ($phase==='large') {
            $missing['cat']='w15extra0';
            early(array_values(_get_local_video($missing)['tags'])===['w15extra1','w15extra0','example','sample'],'cycle');
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
