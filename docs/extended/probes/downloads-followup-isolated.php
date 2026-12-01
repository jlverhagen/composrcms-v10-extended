<?php
/** CLI fixtures only; outgoing notices, database writes and preferences never leave memory. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root=$argv[1]??dirname(__DIR__,3); $mode=$argv[2]??'fixed'; $checks=0; $cases=0; $observed=array();
error_reporting(E_ALL); set_error_handler(function($n,$s,$f,$l) { if(error_reporting()&$n) { throw new ErrorException($s,0,$n,$f,$l); } return false; });
function df_check($ok,$label) { global $checks; if(!$ok) { throw new RuntimeException($label); } ++$checks; }
function df_boundary($name,$callback,$class,$part) { global $mode,$observed,$cases; $error=null; try { $callback(); } catch(Throwable $e) { $error=$e; } if($mode==='baseline') { df_check($error!==null&&is_a($error,$class)&&strpos($error->getMessage(),$part)!==false,$name); $observed[$name]=get_class($error).': '.$error->getMessage(); } else { if($error!==null) { throw $error; } df_check(true,$name); } ++$cases; }
function cms_version_number() { return 10.0; }
function require_lang($name) {}
function require_code($name) {
    $GLOBALS['ff']['loaded'][]=$name;
    if($name==='notifications'&&!function_exists('do_notification_template')) {
        eval('function do_notification_template($name,$params) { $GLOBALS["ff"]["mail_templates"][]=array($name,$params); return new Tempcode("Fixture notice"); } function notifications_enabled(...$args) { return true; } function dispatch_notification(...$args) { $GLOBALS["ff"]["sent"][]=$args; }');
    }
}
function addon_installed($name) { return $GLOBALS['ff']['installed']; }
function get_value($name) { return $GLOBALS['ff'][$name==='downloads_followup_email_debug'?'debug':'last']; }
function set_value($name,$value) { $GLOBALS['ff']['saved'][]=array($name,$value); }
function float_to_raw_string($n) { return strval($n); }
function php_function_allowed($name) { return false; }
function find_template_place($name,...$args) { return !empty($GLOBALS['ff']['custom'][$name])?'fixture.tpl':null; }
function get_lang($id) { return 'EN'; }
function get_module_zone($name) { return 'site'; }
function db_get_first_id() { return 0; }
function get_param_integer($name,$default,...$args) { return $GLOBALS['ff']['root']??$default; }
function build_url($params,$zone) { $GLOBALS['ff']['urls'][]=$params; return new Tempcode('https://fixture.invalid/?'.http_build_query($params)); }
function static_evaluate_tempcode($value) { return $value->evaluate(); }
function get_translated_text($id) { return 'Fixture download '.$id; }
function do_template($name,$params) {
    if(substr($name,-7)==='_CUSTOM'&&!isset($GLOBALS['ff']['custom'][$name])) { throw new DomainException('missing-template-'.$name); }
    $GLOBALS['ff']['list_templates'][]=array($name,$params); return new Tempcode('Fixture download item');
}
function get_site_name() { return 'Fixture site'; }
function do_lang($name,...$args) { $GLOBALS['ff']['language'][]=array($name,$args); return $name; }
function get_option($name) { return '10'; }
function get_downloads_tree(...$args) { $GLOBALS['ff']['trees'][]=$args; return array(array('id'=>3,'title'=>'Three'),array('id'=>4,'title'=>'Four')); }
class Tempcode { private $text; public function __construct($text='') { $this->text=$text; } public function attach($other) { $this->text.=$other->evaluate(); } public function evaluate() { return $this->text; } }
class FollowupDB {
    public function get_table_prefix() { return 'fixture_'; }
    public function query($sql) { $GLOBALS['ff']['sql'][]=$sql; return strpos($sql,'SELECT DISTINCT')===0?$GLOBALS['ff']['members']:$GLOBALS['ff']['logs']; }
    public function query_select($table,$fields,$where,...$args) { return in_array($where['id'],$GLOBALS['ff']['missing'],true)?array():array(array('name'=>$where['id'],'original_filename'=>'fixture.zip')); }
    public function query_select_value_if_there(...$args) { return $GLOBALS['ff']['categories']; }
}
class FollowupForum { public function get_username($id) { return in_array($id,$GLOBALS['ff']['deleted'],true)?null:'Fixture member '.$id; } }
class Hook_Notification {
    public function create_category_tree($code,$id) { return array(array('id'=>'fallback','title'=>'Existing subscriptions')); }
    protected function _all_members_who_have_enabled(...$args) { $GLOBALS['ff']['preference_args']=$args; return array(array(42=>1),false); }
    protected function _all_members_who_have_enabled_with_page_access(...$args) { $GLOBALS['ff']['page_args']=$args; return $args[0]; }
}
function df_reset($extra=array()) {
    $GLOBALS['ff']=$extra+array('installed'=>true,'last'=>null,'debug'=>null,'custom'=>array(),'members'=>array(array('member_id'=>42)),'logs'=>array(array('id'=>7)),'missing'=>array(),'deleted'=>array(),'root'=>0,'categories'=>2,'loaded'=>array(),'sql'=>array(),'saved'=>array(),'urls'=>array(),'sent'=>array(),'mail_templates'=>array(),'list_templates'=>array(),'language'=>array(),'trees'=>array());
    $GLOBALS['SITE_DB']=new FollowupDB(); $GLOBALS['FORUM_DRIVER']=new FollowupForum();
}
function df_run($cron) { ob_start(); try { $cron->run(); return ob_get_contents(); } finally { ob_end_clean(); } }
define('A_FROM_SYSTEM_PRIVILEGED',-1); define('A_INSTANT_EMAIL',1);
df_reset(); require $root.'/sources_custom/hooks/systems/addon_registry/downloads_followup_email.php'; require $root.'/sources_custom/hooks/systems/cron/downloads_followup_email.php'; require $root.'/sources_custom/hooks/systems/notifications/downloads_followup_email.php';
$r=new Hook_addon_registry_downloads_followup_email(); df_check(count($r->get_file_list())===6,'six payloads'); foreach($r->get_file_list() as $file) { df_check(is_file($root.'/'.$file),'payload exists'); }
df_check($r->get_dependencies()['requires']===array('downloads')&&$r->get_version()===10.0,'dependency/version'); df_check($r->get_chmod_array()===array()&&$r->get_chmod_array(true)===array(),'chmod');
foreach(array('get_category','get_author','get_description','get_licence','get_default_icon') as $method) { df_check(is_string($r->$method())&&$r->$method()!=='','registry text'); }
df_check($r->get_applicable_tutorials()===array()&&$r->get_copyright_attribution()===array(),'registry arrays');
$cron=new Hook_cron_downloads_followup_email();
df_reset(); df_boundary('notification-helper-loader',function()use($cron){df_run($cron);},'Error','do_notification_template');
require_code('notifications');
df_reset(array('missing'=>array(7))); df_boundary('missing-download-row',function()use($cron){df_run($cron);},'ErrorException','Undefined array key');
if($mode==='fixed') { df_check($GLOBALS['ff']['sent']===array(),'no empty notice for missing records'); }
df_reset(array('custom'=>array('DOWNLOADS_FOLLOWUP_EMAIL_CUSTOM'=>true))); df_boundary('main-custom-only',function()use($cron){df_run($cron);},'DomainException','missing-template');
if($mode==='baseline') { echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'checks'=>$checks,'cases'=>$cases,'diagnostics'=>$observed),JSON_UNESCAPED_SLASHES)."\n"; exit; }
foreach(array(array('installed'=>false),array('last'=>strval(time())),array('last'=>strval(time()-3600),'debug'=>'1')) as $extra) { df_reset($extra); df_run($cron); df_check($GLOBALS['ff']['sent']===array()&&$GLOBALS['ff']['saved']===array(),'early guards'); ++$cases; }
foreach(array(null,'0','1','2','invalid') as $debug) { foreach(array(null,strval(time()-72*3600),strval(time()-24*3600-10)) as $last) { foreach(array(1,2) as $count) {
    $logs=array(array('id'=>7)); if($count===2) { $logs[]=array('id'=>8); }
    df_reset(array('debug'=>$debug,'last'=>$last,'logs'=>$logs,'root'=>9)); $output=df_run($cron);
    df_check(count($GLOBALS['ff']['sent'])===1&&$GLOBALS['ff']['sent'][0][4]===array(42),'captured recipient');
    df_check(count($GLOBALS['ff']['list_templates'])===$count&&$GLOBALS['ff']['mail_templates'][0][1]['DOWNLOAD_COUNT']===strval($count),'list count');
    df_check(count($GLOBALS['ff']['saved'])===1&&abs(intval($GLOBALS['ff']['saved'][0][1])-time())<10,'watermark');
    df_check($GLOBALS['ff']['language'][0][1][2]===($count>1?'s':''),'subject plurality');
    df_check(($output!=='')===in_array($debug,array('1','2'),true),'debug output');
    df_check($GLOBALS['ff']['urls'][0]['root']===9,'explicit root');
    $cutoff=intval(substr($GLOBALS['ff']['sql'][0],strrpos($GLOBALS['ff']['sql'][0],'>')+1)); df_check($cutoff>=time()-48*3600-10,'48 hour floor'); ++$cases;
}}}
foreach(array(false,true) as $main) { foreach(array(false,true) as $list) { $custom=array(); if($main) { $custom['DOWNLOADS_FOLLOWUP_EMAIL_CUSTOM']=true; } if($list) { $custom['DOWNLOADS_FOLLOWUP_EMAIL_DOWNLOAD_LIST_CUSTOM']=true; }
    df_reset(array('custom'=>$custom)); df_run($cron);
    df_check($GLOBALS['ff']['mail_templates'][0][0]===('DOWNLOADS_FOLLOWUP_EMAIL'.($main?'_CUSTOM':'')),'mail fallback');
    df_check($GLOBALS['ff']['list_templates'][0][0]===('DOWNLOADS_FOLLOWUP_EMAIL_DOWNLOAD_LIST'.($list?'_CUSTOM':'')),'independent list fallback'); ++$cases;
}}
foreach(array(array('members'=>array()),array('deleted'=>array(42)),array('logs'=>array()),array('missing'=>array(7))) as $extra) { df_reset($extra); df_run($cron); df_check($GLOBALS['ff']['sent']===array()&&count($GLOBALS['ff']['saved'])===1,'no stale/deleted/empty notices'); ++$cases; }
df_reset(array('logs'=>array(array('id'=>7),array('id'=>8)),'missing'=>array(7))); df_run($cron); df_check($GLOBALS['ff']['mail_templates'][0][1]['DOWNLOAD_COUNT']==='1'&&count($GLOBALS['ff']['sent'])===1,'mixed missing/present'); ++$cases;
df_reset(array('last'=>strval(time()-60),'debug'=>'2')); df_run($cron); df_check(count($GLOBALS['ff']['sent'])===1,'short debug interval'); ++$cases;
$hook=new Hook_notification_downloads_followup_email(); df_reset(); df_check($hook->supports_categories('downloads_followup_email')&&$hook->get_initial_setting('downloads_followup_email')===A_INSTANT_EMAIL,'notification metadata'); df_check(isset($hook->list_handled_codes()['downloads_followup_email']),'handled code');
foreach(array(null,'3','4') as $id) { df_reset(); $tree=$hook->create_category_tree('downloads_followup_email',$id); df_check(count($tree)===($id===null?2:1),'category exclusion'); df_check($GLOBALS['ff']['trees'][0][5]===($id===null?0:1),'tree depth'); ++$cases; }
df_reset(array('categories'=>11)); df_check($hook->create_category_tree('downloads_followup_email',null)[0]['id']==='fallback','large tree fallback'); ++$cases;
df_reset(); df_check($hook->list_members_who_have_enabled('downloads_followup_email',null,array(42),0,300)===array(array(42=>1),false),'member filter adapter'); ++$cases;
echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'checks'=>$checks,'cases'=>$cases,'payload_files'=>6,'diagnostics'=>array(),'delivery'=>'captured in memory; no messages sent'),JSON_UNESCAPED_SLASHES)."\n";
