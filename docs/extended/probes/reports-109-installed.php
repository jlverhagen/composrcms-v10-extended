<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['remote_content_grabber','reported_content','static_export','setup','files','repeat','login','report','verify'],true)) exit('isolation');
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
    if (!in_array($phase,['setup','files','repeat','login','report','verify'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['remote_content_grabber','reported_content','static_export'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        foreach (['cns_reported_posts','staff_messaging'] as $id) early(addon_installed($id),$id);
        require_code('users_inactive_occasionals');
        $state=$dir.'/reports.json';
        if ($phase==='setup') {
            foreach (['last_insult_time','last_disastr_time','last_downloads_followup_email_send'] as $key) set_value($key,'2147483647');
            create_session($admin,1);
        } elseif ($phase==='files' || $phase==='repeat') {
            early(get_member()===$admin,'admin');
            foreach (['remote_content_grabber','static_export','tar'] as $code) require_code($code);
            $base='uploads/catalogues';
            $url='http://example.com/w15-a.txt?test=1';
            $local=get_custom_base_url().'/'.$base.'/w15-a.txt';
            $db->query('CREATE TEMPORARY TABLE cms_w15_links (id INT PRIMARY KEY, body LONGTEXT)');
            $db->query("INSERT INTO cms_w15_links VALUES (1,NULL),(2,'[img]".$url."[/img]'),(3,'<img src=\"".$url."\">'),(4,'unchanged')");
            $opts=['local_save_path'=>$base,'has_subdirs'=>false,'db'=>$db,'table'=>'w15_links','content_field'=>'body','start_from_id'=>2,'end_before_id'=>4];
            $before=$db->query_select('w15_links',['*'],[],'ORDER BY id');
            foreach ([true,false,false] as $test) {
                (new RemoteContentGrabber(['testing_mode'=>$test]+$opts))->run();
                $want=$before;
                if (!$test) {
                    $want[1]['body']='[img]'.$local.'[/img]';
                    $want[2]['body']='<img src="'.$local.'">';
                }
                early($db->query_select('w15_links',['*'],[],'ORDER BY id')===$want,'rewrite');
            }
            $cfg=$db->query_select('config',['*']);
            $GLOBALS['STATIC_EXPORT_TAR']=tar_open($dir.'/'.$phase.'.tar','wb');
            try {
                foreach (['a','b'] as $key) {
                    $file='w15-'.$key.'.txt';
                    $link=get_base_url().'/catalogue_file.php';
                    $args=['',$link,'catalogue_file',$file,$key.'.txt'];
                    $expect='"'.get_base_url().'/catalogue_files/'.md5($file).'__'.$key.'.txt"';
                    foreach (['0','1'] as $mode) {
                        $_GET['save__deps_files']=$mode;
                        early(_static_export_scriptrep_callback($args)===$expect,'archive link');
                    }
                }
            } finally {
                tar_close($GLOBALS['STATIC_EXPORT_TAR']);
            }
            early($cfg===$db->query_select('config',['*']) && !file_exists('exports/static'),'settings');
            if ($phase==='files') {
                foreach (['news','news2','cns_members','cns_members_action','cns_members_action2'] as $code) require_code($code);
                $group=$db->query_select_value('f_members','m_primary_group',['id'=>$admin]);
                $members=[$admin];
                foreach (['Blue','Green'] as $name) $members[]=cns_make_member('Report'.$name,bin2hex(random_bytes(20)),$name.'@example.invalid',[],null,null,null,[],primary_group:$group,allow_emails:0,allow_emails_from_staff:0);
                $news=add_news('Private report sample','Synthetic article',main_news_category:$db->query_select_value('news_categories','MIN(id)'));
                early(get_option('reported_times')==='3' && $db->query_select_value('reported_content','COUNT(*)')===0,'defaults');
                file_put_contents($state,json_encode([$news,$members]));
            }
        } else {
            [$news,$members]=json_decode(file_get_contents($state),true,512,JSON_THROW_ON_ERROR);
            $n=$db->query_select_value('reported_content','COUNT(*)');
            if ($phase==='login') {
                create_session($members[$n],1);
            } elseif ($phase==='report') {
                early(get_member()===$members[$n] && $_POST['content_id']===(string)$news && $_POST['content_type']==='news','reporter');
                require_once __DIR__.'/site/pages/modules_custom/report_content.php';
                $module=new Module_report_content();
                $module->pre_run();
                $result=$module->run();
                early(is_object($result),'redirect');
            } else {
                $rows=$db->query_select('reported_content',['*']);
                early(count(array_unique(array_column($rows,'r_session_id')))===3,'three sessions');
                foreach ($rows as $row) early($row['r_counts']===0 && $row['r_content_id']===(string)$news && $row['r_content_type']==='news','reset');
                $posts=$db->query_select('f_posts',['p_topic_id','p_poster'],['p_title'=>'Private report sample'],'ORDER BY id');
                early(array_column($posts,'p_poster')===$members && count(array_unique(array_column($posts,'p_topic_id')))===1,'report topic');
            }
            if ($phase!=='login') {
                $count=$phase==='report' ? $n+1 : 3;
                early($db->query_select_value('reported_content','COUNT(*)')===$count,'count');
                early($db->query_select_value('news','validated',['id'=>$news])===intval($count<3),'validation');
                echo 'reports '.$count;
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
