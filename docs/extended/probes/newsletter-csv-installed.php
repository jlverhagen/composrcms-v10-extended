<?php
/** Native empty/header import and request-local owned block-list checks only. */
return (function () {
    $phase=$GLOBALS['W15_NEWSLETTER_CSV_PHASE']??'preflight';$checks=array();$isolated=array();$cases=0;
    $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Newsletter CSV: '.$name);};
    $dir=__DIR__;$site=get_file_base();$db=$GLOBALS['SITE_DB'];
    $ck(get_option('site_closed')==='1'&&get_site_default_lang()==='EN'&&!multi_lang_content(),'resting_site');
    foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
    require_code('newsletter');require_code('global4');require_code('extended_version');require_lang('newsletter');require_lang('cns');
    require_code('hooks/systems/tasks/import_newsletter_subscribers');
    $default=json_decode(file_get_contents($dir.'/native-interest-levels-row.json'),true,512,JSON_THROW_ON_ERROR);
    $ck($default===$db->query_select('config',array('*'),array('c_name'=>'interest_levels'))&&count($default)===1&&$default[0]['c_value']==='0','native_default_row_preserved_before');
    $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';
    $before=require $dir.'/csv-preservation.php';
    $ck(!empty($before['checks'])&&!in_array(false,$before['checks'],true),'prior_76_keys_preserved_before');
    $storedStats=get_option('stats_when_closed');
    if($phase==='preflight')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'version'=>extended_distribution_version(),'stats_when_closed'=>$storedStats,'scope'=>'Pre-upgrade readonly preparation only.');
    $ck(extended_distribution_version()==='2026.12.1-alpha.28','installed_alpha28');
    foreach(array('sources/hooks/systems/tasks/import_newsletter_subscribers.php'=>'e91b0ef3bda7deee7e9155ed8306e34e8060dec181dec5bb33c0e2edd6c16bc9','adminzone/pages/modules/admin_newsletter.php'=>'0b7420187a33654a6a7677b96c90c9dbaa409edfbe637413d4e4076e94276400','sources/newsletter.php'=>'769faa40f9fb4107c7f3d5254b9c2a0c9e9e9fb20148ac951c8cebe2e9ab21ec')as$p=>$hash)$ck(hash_file('sha256',$site.'/'.$p)===$hash,'installed_source_'.basename($p));
    $oldHooks=$GLOBALS['UPON_QUERY_HOOKS_CACHE'];$oldInfo=$GLOBALS['SITE_INFO'];$oldMass=get_mass_import_mode();$oldFiles=$_FILES;$oldConfig=$GLOBALS['CONFIG_OPTIONS_CACHE'];$oldReport=error_reporting(E_ALL);
    if(!class_exists('W15NewsletterCsvReadGuard',false)){class W15NewsletterCsvReadGuard{public $blocked=0;public $reads=0;public function run_pre($ob,$q,$max,$start,$fail,$insert){if(!preg_match('/^\s*\(?\s*(SELECT|SHOW)\b/i',$q)){++$this->blocked;throw new RuntimeException('CSV read-only guard blocked an unexpected SQL write');}++$this->reads;}}}
    $guard=new W15NewsletterCsvReadGuard();$GLOBALS['UPON_QUERY_HOOKS_CACHE']=($oldHooks??array())+array('w15_newsletter_csv_guard'=>$guard);
    set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
    try {
        // Request-local closed-site logging policy keeps the native import's
        // log_it call away from action logs/autosaves/notifications. DB unchanged.
        $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');
        $ck(get_option('stats_when_closed')==='0','request_local_no_effect_logging_policy');
        $id=$db->query_select_value('newsletters','MIN(id)');$ck($id!==null,'native_newsletter_exists');
        foreach(array('empty','blank','comma-header','semicolon-header')as$name){
            $master=$dir.'/csv/input-masters/'.$name.'.csv';$input=$dir.'/csv/consumed-'.$phase.'-'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.$name.'.csv';
            $ck(!file_exists($input),'new_ephemeral_input_'.$name);copy($master,$input);
            $result=(new Hook_task_import_newsletter_subscribers())->run('EN',$id,1,$input);
            $ck(is_array($result)&&$result[0]==='text/html'&&!file_exists($input),'native_import_'.$name);++$cases;
        }
        $expected=json_decode(file_get_contents($dir.'/csv/expected-blocks.json'),true,512,JSON_THROW_ON_ERROR);
        foreach($expected as$name=>$map){
            $GLOBALS['SITE_INFO']['custom_file_base']=$dir.'/csv/block-cases/'.$name;
            try{$actual=newsletter_block_list();}finally{$GLOBALS['SITE_INFO']=$oldInfo;}
            // JSON represents an empty PHP map as an object in the fixture writer.
            $ck($actual===$map,'native_block_list_'.$name);++$cases;
        }
        // Exact installed admin CSV reader fragment. No upload/controller/mail call.
        $source=file_get_contents($site.'/adminzone/pages/modules/admin_newsletter.php');
        $start=strpos($source,'$__csv_data = array();');$end=strpos($source,"$"."extra_post_data['csv_data'] = serialize($"."__csv_data);",$start);
        $ck($start!==false&&$end!==false,'installed_admin_fragment_boundaries');
        $fragment=substr($source,$start,$end-$start);
        foreach(array('empty','blank','comma-header','semicolon-header')as$name){
            $_FILES=array('file'=>array('tmp_name'=>$dir.'/csv/input-masters/'.$name.'.csv'));
            eval($fragment);
            $want=($name==='empty')?array():(($name==='blank')?array(array(null)):array(array('email','forename','surname')));
            $isolated[$name]=($__csv_data===$want);if(!$isolated[$name])throw new RuntimeException('Installed admin fragment mismatch: '.$name);
        }
        $ck($GLOBALS['SITE_INFO']===$oldInfo,'custom_base_restored');$ck($guard->blocked===0,'zero_sql_write_attempts');
    } finally {
        $GLOBALS['SITE_INFO']=$oldInfo;$GLOBALS['UPON_QUERY_HOOKS_CACHE']=$oldHooks;set_mass_import_mode($oldMass);$_FILES=$oldFiles;$GLOBALS['CONFIG_OPTIONS_CACHE']=$oldConfig;restore_error_handler();error_reporting($oldReport);
    }
    $after=require $dir.'/csv-preservation.php';
    $ck(!empty($after['checks'])&&!in_array(false,$after['checks'],true),'prior_76_keys_preserved_after');
    $ck($default===$db->query_select('config',array('*'),array('c_name'=>'interest_levels')),'native_default_row_preserved_after');
    return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'native_csv_cases'=>$cases,'isolated_installed_admin_fragment'=>$isolated,'sql_write_attempts'=>$guard->blocked,'stored_stats_when_closed'=>$storedStats,'scope'=>'Actual installed task empty/header imports and actual block-list function with request-local private custom-base fixtures and closed-site no-effect logging policy. Real SELECT/SHOW only; no subscription/member writes or mail. Admin reader fragment is isolated installed-source execution, not native upload/controller/preview/send acceptance. Original master files retained; task consumes only temporary copies.');
})();
