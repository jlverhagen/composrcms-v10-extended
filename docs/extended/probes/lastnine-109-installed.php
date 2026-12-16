<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['bankr','composr_tutorials','directory_protect','ebay_store','pagination_protection','password_censor','multi_domain_login','openid','external_db_login','guest','setup','display','repeat','points','providers','finish'],true)) exit('isolation');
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
    if (!in_array($phase,['guest','setup','display','repeat','points','providers','finish'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['bankr','composr_tutorials','directory_protect','ebay_store','pagination_protection','password_censor','multi_domain_login','openid','external_db_login'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        $admin=$db->query_select_value('f_members','id',['m_username'=>'W01Admin']);
        if ($phase==='setup') {
            require_code('users_inactive_occasionals');
            foreach (['last_insult_time','last_disastr_time','last_downloads_followup_email_send','last_password_censor_time'] as $key) set_value($key,'2147483647');
            create_session($admin,1);
        } elseif ($phase==='guest' || $phase==='providers') {
            $member=get_member();
            early($phase==='guest'?is_guest($member):$member===$admin,'identity');
            foreach (['hooks/systems/login_providers/external_db','hooks/systems/login_providers/openid','hooks/systems/startup/multi_domain_login','openid'] as $code) require_code($code);
            early(get_value('external_db_login__session_name',null,true)===null,'no remote provider');
            early((new Hook_login_provider_external_db())->try_login($member)===$member,'external fallback');
            foreach ([true,false] as $quick) early((new Hook_login_provider_openid())->try_login($member,$quick)===$member,'openid idle');
            early(empty((new LightOpenID())->getAttributes()),'no attributes');
            ob_start();
            require __DIR__.'/sources_custom/miniblocks/openid.php';
            $html=ob_get_clean();
            early(substr_count($html,'<form ')===2 && str_contains($html,'openid_identifier'),'openid forms');
            $hook=new Hook_startup_multi_domain_login();
            foreach (['','site'] as $path) {
                $url=$hook->session_syndicate_code('fixture.invalid',$path);
                early(parse_url($url,PHP_URL_PATH)===($path===''?'':'/site').'/data_custom/multi_domain_login.php','path');
                parse_str(parse_url($url,PHP_URL_QUERY),$params);
                early($params['guest_session']===strval(intval(is_guest())) && $params['session_id']===get_session_id(),'session mapping');
            }
            early(get_member()===$member,'identity unchanged');
        } else {
            early(get_member()===$admin,'session');
            if ($phase==='display' || $phase==='repeat') {
                foreach (['tutorials','blocks/main_tutorials_carousel','blocks/main_ebay','hooks/systems/startup/param_restrict','password_censor'] as $code) require_code($code);
                early(module_installed('tutorials'),'tutorial module');
                if ($phase==='display') $_GET['keep_tutorial_test']='1';
                $rows=list_tutorials();
                unset($_GET['keep_tutorial_test']);
                early(count($rows)===260 && $rows===list_tutorials(),'cache');
                foreach (['pinned','recent','likes','likes_recent','rating','rating_recent','views','title'] as $order) {
                    $sorted=list_tutorials_by($order);
                    early($order==='pinned'?count($sorted)>0:count($sorted)===260,$order);
                }
                early(count(list_tutorials_by('title','Installation'))>0,'filter');
                early(strlen((new Block_main_tutorials_carousel())->run([])->evaluate())>100,'carousel');
                $block=new Block_main_ebay();
                early(str_contains($block->run([])->evaluate(),'seller'),'seller omitted');
                $html=$block->run(['seller'=>'w15_owned_seller','domain'=>'3=eBay UK'])->evaluate();
                early(str_contains($html,'/SellerID/w15_owned_seller/siteid/3/') && str_contains($html,'/MaxEntries/4/'),'widget');
                $_GET=['max'=>'100','foo_max'=>'101','max_list'=>['120'],'other'=>'300',8=>'50'];
                (new Hook_startup_param_restrict())->run();
                early($_GET===['max'=>'100','foo_max'=>'100','max_list'=>['120'],'other'=>'300',8=>'50'],'pagination');
                $sample='note [self_destruct]demo[/self_destruct] [encrypt]example[/encrypt]';
                foreach ([PASSWORD_CENSOR__INTERACTIVE_SCAN=>'(auto-censored)',PASSWORD_CENSOR__TIMEOUT_SCAN=>'(self-destructed)'] as $mode=>$label)
                    early(_password_censor($sample,$mode)==='note '.$label.' (encrypted)','markup');
                early(_password_censor('ordinary text',1,true)==='ordinary text','plain');
            } elseif ($phase==='points') {
                foreach (['points','points2','hooks/modules/pointstore/bank','hooks/systems/cron/bank'] as $code) require_code($code);
                $bank=new Hook_pointstore_bank();
                $bank->init();
                early(count($bank->info())===1 && str_contains($bank->action()->evaluate(),'amount'),'deposit form');
                $count=fn()=>$db->query_select_value('bank','COUNT(*)');
                early($count()===0,'empty');
                $_POST['amount']='0';
                $bank->action_done()->evaluate();
                early($count()===0,'rejected');
                $_POST['amount']='25';
                $bank->action_done()->evaluate();
                $cron=new Hook_cron_bank();
                $cron->run();
                early($count()===1 && $db->query_select_value('bank','amount',['member_id'=>$admin])===25,'retained');
                $gifts=fn()=>$db->query_select_value('gifts','COUNT(*)',['gift_to'=>$admin]);
                $before=$gifts();
                $db->query_update('bank',['add_time'=>time()-31*86400],['member_id'=>$admin]);
                $cron->run();
                $cron->run();
                early($count()===0 && $gifts()===$before+1,'single payout');
            } else {
                early($db->query_select_value('bank','COUNT(*)')===0,'final');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
