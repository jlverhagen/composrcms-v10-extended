<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['downloads_carousel','downloads_followup_email','seed','view','one','two','repeat','again'],true)) exit('isolation');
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
    if (!in_array($phase,['seed','view','one','two','repeat','again'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['downloads_carousel','downloads_followup_email'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }



        foreach (['lang3','permissions2','points','downloads','images','hooks/systems/cron/downloads_followup_email'] as $code) require_code($code);
        require_lang('downloads');
        $check=static fn($ok,$message)=>early($ok,$message);
        $file=$dir.'/downloads.json';
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        $key='last_downloads_followup_email_send';
        $snapshot=static function () use ($db) {
            $out=[];
            foreach (['digestives_tin','digestives_consumed','mail_queue','download_logging','gifts','chargelog'] as $table) {
                if (!$db->table_exists($table)) continue;
                $rows=array_map('serialize',$db->query_select($table,['*']));
                sort($rows);
                $out[$table]=hash('sha256',serialize($rows));
            }
            return $out;
        };
        if ($phase==='seed') {
            early(!$db->query_select('download_logging',['id']),'empty history');
            $state=[];
            $folder=__DIR__.'/data_custom/w15_carousel_1207';
            early(mkdir($folder),'folder');
            copy(__DIR__.'/data/images/advertise_here.png',$folder.'/first.png');
            copy(__DIR__.'/data/images/donate.png',$folder.'/second.png');
            file_put_contents($folder.'/file.txt',str_repeat('x',29));
    foreach(array('public','private','empty','missing_image','second_picture')as$k)if(!isset($state['categories'][$k])){$row=array('rep_image'=>'','parent_id'=>db_get_first_id(),'add_date'=>time(),'notes'=>'Owned W15 carousel fixture');$row+=insert_lang('category','W15 Carousel '.$k,2);$row+=insert_lang_comcode('description','Owned harmless carousel audit fixture.',2);$state['categories'][$k]=$db->query_insert('download_categories',$row,true);if($k!=='private')set_global_category_access('downloads',$state['categories'][$k]);}
    foreach(array('valid'=>'public','draft'=>'public','restricted'=>'private','no_image'=>'missing_image','pic2'=>'second_picture')as$k=>$cat)if(!isset($state['downloads'][$k])){
        $row=array('category_id'=>$state['categories'][$cat],'url'=>'data_custom/w15_carousel_1207/file.txt','author'=>'W15 owned fixture','num_downloads'=>0,'out_mode_id'=>null,'add_date'=>time(),'edit_date'=>null,'validated'=>$k==='draft'?0:1,'default_pic'=>$k==='pic2'?2:1,'file_size'=>29,'allow_rating'=>0,'allow_comments'=>0,'allow_trackbacks'=>0,'notes'=>'W15 owned fixture only','download_views'=>0,'download_cost'=>0,'download_submitter_gets_points'=>0,'submitter'=>$admin,'original_filename'=>'w15-carousel.txt','rep_image'=>'','download_licence'=>null,'download_data_mash'=>'','url_redirect'=>'');$row+=insert_lang('name','W15 Carousel '.$k,2);$row+=insert_lang_comcode('description','Harmless owned '.$k.' carousel fixture.',3);$row+=insert_lang_comcode('additional_details','',3);$state['downloads'][$k]=$db->query_insert('download_downloads',$row,true);
    }
    foreach($state['downloads']as$k=>$id){$g='download_'.strval($id);if(!in_array($g,$state['galleries']??array(),true)){$check((int)$db->query_select_value('galleries','COUNT(*)',array('name'=>$g))===0,'prep_unique_gallery_'.$k);$row=array('name'=>$g,'add_date'=>time(),'rep_image'=>'','parent_id'=>get_option('download_gallery_root'),'watermark_top_left'=>'','watermark_top_right'=>'','watermark_bottom_left'=>'','watermark_bottom_right'=>'','accept_images'=>1,'accept_videos'=>0,'allow_rating'=>0,'allow_comments'=>0,'notes'=>'Owned W15 carousel fixture','is_member_synched'=>0,'flow_mode_interface'=>0,'gallery_views'=>0,'g_owner'=>$admin);$row+=insert_lang_comcode('description','Owned W15 fixture.',2);$row+=insert_lang_comcode('fullname','W15 Carousel '.$k,1);$db->query_insert('galleries',$row);$state['galleries'][]=$g;}
        if($k==='no_image')continue;foreach(range(1,$k==='pic2'?2:1)as$n){$key=$k.'_'.$n;if(isset($state['images'][$key]))continue;$u='data_custom/w15_carousel_1207/'.($n===2?'second.png':'first.png');$row=array('cat'=>$g,'url'=>$u,'thumb_url'=>$u,'allow_rating'=>0,'allow_comments'=>0,'allow_trackbacks'=>0,'notes'=>'Owned W15 carousel fixture','submitter'=>$admin,'validated'=>1,'add_date'=>time(),'edit_date'=>null,'image_views'=>0);$row+=insert_lang('title','W15 Carousel '.$key,2);$row+=insert_lang_comcode('description','Owned harmless local image.',3);$state['images'][$key]=$db->query_insert('images',$row,true);}
    }
            $ids=$state['downloads'];
            $state['time']=time();
            foreach ([[$ids['valid'],2,$admin],[$ids['pic2'],36,$admin],[$ids['no_image'],54,$admin],[2147483000,1,$admin],[$ids['pic2'],1,1]] as [$id,$hours,$member]) {
                $db->query_insert('download_logging',['id'=>$id,'member_id'=>$member,'ip'=>'192.0.2.147','date_and_time'=>$state['time']-$hours*3600]);
            }
            $state['prior']=$snapshot();
            set_value($key,'2147483647');
            file_put_contents($file,json_encode($state));
        } else {
            $state=json_decode(file_get_contents($file),true);
            early($snapshot()===$state['prior'],'before');
            if (in_array($phase,['view','again'])) {
                early(is_guest(),'guest');
                $cases=[];
        $can_list=has_actual_page_access(get_member(),'downloads',get_module_zone('downloads'));
        foreach(array('public','private','empty','missing_image','second_picture')as$k){$html=do_block('main_downloads_carousel',array('id'=>strval($state['categories'][$k]),'cache'=>'0'))->evaluate();file_put_contents($dir.'/'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.$k.'.html',$html);$cases[$k]=array('bytes'=>strlen($html),'sha256'=>hash('sha256',$html),'carousel'=>strpos($html,'class="carousel"')!==false,'valid'=>strpos($html,'W15 Carousel valid')!==false,'draft'=>strpos($html,'W15 Carousel draft')!==false,'restricted'=>strpos($html,'W15 Carousel restricted')!==false,'first_image'=>strpos($html,'first.png')!==false,'second_image'=>strpos($html,'second.png')!==false);$check(strlen($html)>0,'native_render_'.$k);if(!$can_list||in_array($k,array('private','empty','missing_image'),true)){$check(!$cases[$k]['carousel']&&strpos($html,do_lang('NO_ENTRIES'))!==false,'native_empty_'.$k);}else{$check($cases[$k]['carousel'],'native_carousel_'.$k);}}
        $check($cases['public']['valid']===$can_list,'valid');
        $check(!$cases['public']['draft']&&!$cases['private']['restricted'],'guest_visibility_145');
        $check($cases['second_picture']['second_image']===$can_list&&!$cases['second_picture']['first_image'],'native_second_picture_offset');
            } else {
                early($GLOBALS['NOTIFICATIONS_ON']===false,'offline');
                if ($phase!=='repeat') set_value($key,strval($state['time']-3600*($phase==='one'?26:72)));
                $last=get_value($key);
                $GLOBALS['LAST_NOTIFICATION_TEMPLATE_CALL']=null;
                $start=time();
                (new Hook_cron_downloads_followup_email())->run();
                $call=$GLOBALS['LAST_NOTIFICATION_TEMPLATE_CALL'];
                early($GLOBALS['NOTIFICATIONS_ON']===false,'disabled');
                $stamp=$db->query_select_value('values','the_value',['the_name'=>$key]);
                if ($phase==='repeat') {
                    early($call===null && $stamp===$last && abs(time()-(int)$stamp)<120,'interval');
                } else {
                    early((int)$stamp>=$start && (int)$stamp<=time(),'watermark');
                    early($call[0]==='DOWNLOADS_FOLLOWUP_EMAIL' && $call[1]['MEMBER_ID']===(string)$admin && $call[1]['DOWNLOAD_COUNT']===($phase==='one'?'1':'2'),'template');
                    $message=static_evaluate_tempcode(do_notification_template($call[0],$call[1]));
                    early(str_contains($message,'W15 Carousel valid') && str_contains($message,'W15 Carousel pic2')===($phase==='two') && !str_contains($message,'W15 Carousel no_image'),'list');
                }
            }
            early($snapshot()===$state['prior'],'after');
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
