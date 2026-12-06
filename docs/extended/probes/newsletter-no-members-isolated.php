<?php
/** Actual cron/registry source with captured DB effects, never a site bootstrap. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root=$argv[1];$checks=0;$cases=0;$failures=array();$records=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function ck($ok,$s){++$GLOBALS['checks'];if(!$ok){throw new RuntimeException($s);}}
function tc($s,$fn){++$GLOBALS['cases'];try{$fn();}catch(Throwable $e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function cms_version_number(){return 10.0;}
function get_forum_type(){return $GLOBALS['forum'];}
function addon_installed($id){ck(in_array($id,array('newsletter','unvalidated')),'dependency query');return $id==='newsletter'?$GLOBALS['newsletter']:$GLOBALS['validation'];}
function get_param_integer($key,$default){ck($key==='backlog'&&$default===0,'backlog adapter');return $GLOBALS['backlog'];}
function get_table_prefix(){return 'site_';}
// SQLite-compatible escaping adapter; actual Core SQL comparison method below.
function db_escape_string($s){return str_replace("'","''",$s);}
require $root.'/sources/database/shared/mysql.php';
$GLOBALS['DB_STATIC_OBJECT']=new Database_super_mysql();
$s=file_get_contents($root.'/sources/database.php');preg_match('/function db_string_equal_to\(.*?\n\}/s',$s,$m);ck(isset($m[0]),'actual Core dispatcher source');eval($m[0]);
class NewsletterFixtureDB {
    private $kind;public function __construct($kind){$this->kind=$kind;}
    public function get_table_prefix(){return $this->kind==='forum'?'forum_':'site_';}
    public function query($sql,...$args){$GLOBALS['queries'][]=array('kind'=>$this->kind,'sql'=>$sql,'args'=>$args);return $this->kind==='forum'?$GLOBALS['rows']:null;}
}
require $root.'/sources_custom/hooks/systems/addon_registry/newsletter_no_members.php';
require $root.'/sources_custom/hooks/systems/cron/newsletter_no_members.php';
function reset_fixture(){ $GLOBALS['forum']='cns';$GLOBALS['newsletter']=true;$GLOBALS['validation']=false;$GLOBALS['backlog']=0;$GLOBALS['rows']=array();$GLOBALS['queries']=array();$GLOBALS['SITE_DB']=new NewsletterFixtureDB('site');$GLOBALS['FORUM_DB']=new NewsletterFixtureDB('forum'); }
tc('registry',function()use($root){$r=new Hook_addon_registry_newsletter_no_members();$files=$r->get_file_list();ck(count($files)===2&&count(array_unique($files))===2,'two unique payloads');foreach($files as $f){ck(is_file($root.'/'.$f),'file exists');}ck($r->get_version()===10.0,'version');ck($r->get_dependencies()['requires']===array('Conversr','newsletter'),'current dependency names');foreach(array('get_category','get_author','get_licence','get_description','get_default_icon')as $m){ck($r->$m()!=='','metadata');}ck($r->get_chmod_array()===array()&&$r->get_applicable_tutorials()===array()&&$r->get_copyright_attribution()===array(),'registry arrays');});
foreach(array('none','phpbb3')as $forum){tc('external forum '.$forum,function()use($forum){reset_fixture();$GLOBALS['forum']=$forum;unset($GLOBALS['FORUM_DB']);(new Hook_cron_newsletter_no_members())->run();ck($GLOBALS['queries']===array(),'external forum no queries');});}
tc('missing newsletter',function(){reset_fixture();$GLOBALS['newsletter']=false;unset($GLOBALS['SITE_DB']);(new Hook_cron_newsletter_no_members())->run();ck($GLOBALS['queries']===array(),'missing newsletter no queries');});
$datasets=array(array(),array('recent@example.invalid'),array("o'hara@example.invalid"),array('Café@example.invalid','x+tag@example.invalid'),array('duplicate@example.invalid','duplicate@example.invalid'),array(''));
foreach(array(false,true)as $validation){foreach(array(0,1)as $backlog){foreach($datasets as $emails){tc('captured '.json_encode(array($validation,$backlog,$emails)),function()use($validation,$backlog,$emails){reset_fixture();$GLOBALS['validation']=$validation;$GLOBALS['backlog']=$backlog;$GLOBALS['rows']=array_map(function($s){return array('m_email_address'=>$s);},$emails);$before=time();(new Hook_cron_newsletter_no_members())->run();$after=time();$q=$GLOBALS['queries'];ck(count($q)===(count($emails)>0?2:1),'query count');ck($q[0]['kind']==='forum'&&strpos($q[0]['sql'],'SELECT m_email_address FROM forum_f_members WHERE ')===0,'forum prefix/select');ck(strpos($q[0]['sql'],"m_validated_email_confirm_code=''")!==false,'confirmed email predicate');ck((strpos($q[0]['sql'],' AND m_validated=1')!==false)===$validation,'validation gate');ck((strpos($q[0]['sql'],' AND m_join_time>')!==false)===($backlog!==1),'daily/backlog gate');if($backlog!==1){preg_match('/m_join_time>([0-9]+)/',$q[0]['sql'],$m);ck((int)$m[1]>=$before-86400&&(int)$m[1]<=$after-86400,'one day window');}if($emails!==array()){ck($q[1]['kind']==='site'&&strpos($q[1]['sql'],'DELETE FROM site_newsletter_subscribe WHERE ')===0,'subscription-only delete');ck($q[1]['args']===array(null,null,false,true),'core query arguments');ck(substr_count($q[1]['sql'],'email=')===count($emails),'one predicate per returned row');}$GLOBALS['records'][]=array('validation'=>$validation,'backlog'=>$backlog,'emails'=>$emails,'queries'=>$q,'before'=>$before,'after'=>$after);});}}}
tc('repeat captures stable predicates',function(){reset_fixture();$GLOBALS['rows']=array(array('m_email_address'=>'repeat@example.invalid'));$h=new Hook_cron_newsletter_no_members();$h->run();$h->run();ck($GLOBALS['queries'][1]===$GLOBALS['queries'][3],'repeated delete statement stable');});
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'failures'=>$failures,'sql_records'=>$records,'limits'=>'Actual addon registry/cron and actual Core comparison dispatcher/MySQL comparison method, with SQLite-compatible quoting and named DB/forum/addon/parameter fixtures. DB calls captured; no CMS bootstrap/real database/member/subscription/cron/mail/install/FPM/browser/security acceptance. Captured SQL is separately evaluated against owned Python SQLite fixtures, not MySQL.'))."\n";exit($failures?1:0);
