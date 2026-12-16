<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['health_check','mentorr','meta_toolkit','installprofile_generator','session','health','preflight','accept','repeat','cold','warm','inspect'],true)) exit('isolation');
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
    if (!in_array($phase,['session','health','preflight','accept','repeat','cold','warm','inspect'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['health_check','mentorr','meta_toolkit','installprofile_generator'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        if ($phase==='session') {
            foreach (['users_inactive_occasionals','cns_members','cns_members_action','cns_members_action2'] as $code) require_code($code);
            foreach (['last_insult_time','last_disastr_time','last_downloads_followup_email_send'] as $key) set_value($key,'2147483647');
            $names=[7=>'w15_bankr_1205',8=>'w15_bantr_1206'];
            for ($id=1+$db->query_select_value('f_members','MAX(id)');$id<=8;$id++) {
                $member=cns_make_member($names[$id]??'W15Role'.$id,bin2hex(random_bytes(20)),'role'.$id.'@example.invalid',[],null,null,null,[],allow_emails:0,allow_emails_from_staff:0);
                early($member===$id,'member id '.$member);
            }
            foreach (['meta-toolkit-live-20261209'] as $folder) mkdir($dir.'/w15-'.$folder,0700);
            create_session($admin,1);
        } else {
            early(get_member()===$admin,'admin');

            if ($phase==='health') {
                $result=(function() use ($dir){
                    $db=$GLOBALS['SITE_DB'];
                    $f=$GLOBALS['FORUM_DB'];
                    $before=$f->query_select('f_members',['id','m_validated','m_primary_group'],null,'ORDER BY id');
                    $checks=[];
                    $check=function($ok,$name)use(&$checks){early($ok,$name);$checks[$name]=true;};
                    $check(addon_installed('health_check'),'addon_installed');$check(get_option('site_closed')==='1','site_closed');foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$check(get_value($k)==='2147483647','paused_'.$k);
                    require_code('health_check');require_code('form_templates');require_code('notifications');require_code('hooks/systems/notifications/health_check');require_code('hooks/systems/page_groupings/health_check');require_once get_custom_file_base().'/adminzone/pages/modules_custom/admin_health_check.php';
                    $check(get_option('hc_cron_sections_to_run')==='','automatic_selection_empty');$check(get_option('hc_cron_notify_regardless')==='0','automatic_unconditional_notifications_off');$check(!is_file(get_custom_file_base().'/data_custom/health_check.log'),'health_log_not_enabled');
                    $reporting=error_reporting(E_ALL);set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});$old_method=$_SERVER['REQUEST_METHOD'];$old_post=$_POST;$old_get=$_GET;
                    try{
                        $hooks=find_all_hooks('systems','health_checks');$check(count($hooks)===22,'native_22_categories');$sections=find_health_check_categories_and_sections();$count=array_sum(array_map('count',$sections));$check($count===80,'native_80_sections');$html=create_selection_list_health_check_sections(array())->evaluate();$check(substr_count($html,'<option')===80,'native_selection_80_options');
                        foreach(array_keys($hooks)as$h){require_code('hooks/systems/health_checks/'.$h);$class='Hook_health_check_'.$h;$ob=new $class();$check(is_subclass_of($ob,'Hook_Health_Check'),'native_parent_'.$h);foreach(array(CHECK_CONTEXT__INSTALL,CHECK_CONTEXT__TEST_SITE,CHECK_CONTEXT__LIVE_SITE)as$c){$r=(new $class())->run(array(),$c,true,false,null);$check(is_array($r)&&count($r)===2&&$r[1]===array(),'native_empty_'.$h.'_'.$c);}}
                        $has=false;$empty=run_health_check($has,array(),true,true,true,false,null);$check($empty===array()&&!$has,'native_engine_empty_no_failure');$html=do_template('HEALTH_CHECK_RESULTS',array('CATEGORIES'=>$empty))->evaluate();$check(strpos($html,escape_html(do_lang('NO_HEALTH_ISSUES_FOUND')))!==false,'native_empty_results_template');
                        $selected=array('Installation environment \\ PCRE settings','Installation environment \\ Database Unicode settings','Server performance \\ Disk space','Server performance \\ RAM');$has=false;$r=run_health_check($has,$selected,true,true,false,false,null);$states=array();foreach($r as$category=>$c){foreach($c['SECTIONS']as$section=>$s){$states[$category.' \\ '.$section]=array_count_values(array_column($s['RESULTS'],'RESULT'));}}$check(count($states)===4,'native_four_selected_readonly_sections');foreach($selected as$s)$check(isset($states[$s]),'native_selected_'.$s);$html=do_template('HEALTH_CHECK_RESULTS',array('CATEGORIES'=>$r))->evaluate();$check(strlen($html)>100,'native_selected_results_template');file_put_contents($dir.'/selected-results-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'.html',$html);
                        $_SERVER['REQUEST_METHOD']='GET';$_POST=array();$_GET['type']='browse';$m=new Module_admin_health_check();$check($m->pre_run()===null,'native_admin_pre_run');$check($m->info()['version']===1,'native_admin_version');$check(isset($m->get_entry_points()['browse']),'native_admin_entry');$html=$m->run()->evaluate();$check(strpos($html,'name="sections_to_run[]"')!==false,'native_admin_selection_field');$check(substr_count($html,'<option')===80,'native_admin_80_choices');
                        $configs=find_all_hooks('systems','config');$n=0;foreach(array_keys($configs)as$h){if(strpos($h,'hc_')!==0)continue;require_code('hooks/systems/config/'.$h);$class='Hook_config_'.$h;$o=new $class();$details=$o->get_details();$check(is_array($details)&&$details['addon']==='health_check','native_config_'.$h);++$n;}$check($n===31,'native_31_config_hooks');$check(isset((new Hook_notification_health_check())->list_handled_codes()['health_check']),'native_notification_metadata');$check(count((new Hook_page_groupings_health_check())->run())===1,'native_page_grouping');
                        $check($before===$f->query_select('f_members',['id','m_validated','m_primary_group'],null,'ORDER BY id'),'members preserved');
                        $check(get_option('hc_cron_sections_to_run')==='','cron empty');
                        return ['checks'=>$checks];
                    } finally {
                        $_SERVER['REQUEST_METHOD']=$old_method;
                        $_POST=$old_post;
                        $_GET=$old_get;
                        restore_error_handler();
                        error_reporting($reporting);
                    }
                })();
            } elseif (in_array($phase,['cold','warm','inspect'],true)) {
                early(addon_installed('installprofile_generator'),'installed');
                foreach (['zones','zones2','comcode_compiler','config2','tar','site'] as $dep) require_code($dep);
                if ($phase==='cold') {
                    set_option('forum_posts_per_page','37');
                    $page=get_custom_file_base().'/pages/comcode_custom/'.get_site_default_lang().'/start.txt';
                    if (is_file($page)) early(copy($page,$dir.'/original-start.txt'),'backup');
                    early(file_put_contents($page,'[block max="7"]main_news[/block]')>0,'page');
                }
                if ($phase==='inspect') {
                    early(!HHVM && ($GLOBALS['SITE_INFO']['prefer_direct_code_call'] ?? '0')!=='1','parse only');
                    $methods=['info','get_addon_list','field_defaults','default_blocks','block_options','install_code'];
                    $bits=extract_module_functions($dir.'/generated.php',$methods);
                    foreach ($methods as $i=>$method) early(is_string($bits[$i]),$method);
                    early(str_contains($bits[0],'My Custom installprofile'),'title');
                    early(str_contains($bits[1],'installprofile_generator'),'addon');
                    early(str_contains($bits[2],'guest_zone_access'),'settings');
                    early(str_contains($bits[3],'main_news') && str_contains($bits[4],'"max"=>"7"'),'blocks');
                    early(str_contains($bits[5],'set_option("forum_posts_per_page", "37")'),'option');
                    early(!str_contains($bits[5],'set_option("site_closed"'),'closed excluded');
                } else {
                    require __DIR__.'/adminzone/pages/minimodules_custom/installprofile_generator.php';
                    early(false,'missing exit');
                }
            } else {
                if ($phase==='preflight') {
                    require_code('points');
                    foreach ($db->query_select('f_members',['id']) as $row) {
                        total_points($row['id']);
                        available_points($row['id']);
                        get_gift_points_used($row['id']);
                    }
                }

                $GLOBALS['W15_META_TOOLKIT_PHASE']=$phase;
                $result=require $dir.'/meta-toolkit-installed.php';
            }
            if ($phase!=='inspect') {
                early(!empty($result['checks']) && !in_array(false,$result['checks'],true),'assertions');
                echo 'checks '.count($result['checks']).' ';
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
