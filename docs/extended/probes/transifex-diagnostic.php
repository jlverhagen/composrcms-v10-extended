<?php
namespace W15Transifex;
/** Bounded diagnostics only; HTTP/CMS/files/TAR/project effects are captured. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1];$checks=0;$cases=0;$failures=array();$observed=array();$http=array();$reply='';$status='200';
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
class StopFixture extends \Exception{}
class Tempcode{public $name;public $params;public function __construct($name,$params=array()){$this->name=$name;$this->params=$params;}}
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];$level=ob_get_level();ob_start();try{$f();}catch(\Throwable$e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}finally{while(ob_get_level()>$level){ob_end_clean();}}}
function load_source($path){$s=\file_get_contents($path);eval('namespace '.__NAMESPACE__.';'.substr($s,strpos($s,'<?php')+5));}
function cms_version_number(){return 10.0;}function cms_version(){return 10.0;}
function get_member(){return 2;}function get_charset(){return 'utf-8';}
function get_param_string($k,$d=null){return $GLOBALS['params'][$k]??$d;}function get_param_integer($k,$d=0){return (int)($GLOBALS['params'][$k]??$d);}
function get_value($k,...$args){return $k==='transifex_username'?'synthetic-user':'synthetic-password';}
function warn_exit($m,...$a){throw new StopFixture($m);}
function http_download_file(...$args){$GLOBALS['http'][]=array('url'=>$args[0],'verb'=>$args[17],'auth_kind'=>is_array($args[12])?'username_password_pair':'other','raw_post'=>$args[14],'content_type'=>$args[18]);$GLOBALS['HTTP_MESSAGE']=$GLOBALS['status'];return $GLOBALS['reply'];}
function php_function_allowed($f){return false;}
function fallback_lang(){return 'EN';}
function get_file_base(){return '/fixture';}
function require_code($c){}
function tar_add_file(...$a){$GLOBALS['writes'][]=$a;}
function cms_file_put_contents_safe(...$a){$GLOBALS['writes'][]=$a;}
function is_file($p){return false;}
function i_solemnly_declare($c){}
function get_screen_title(...$a){return new Tempcode('title');}
function cache_and_carry($f,$a,$t){return array($GLOBALS['reply'],$GLOBALS['status']);}
function list_to_map($k,$rows){$out=array();foreach($rows as$r){$out[$r[$k]]=$r;}return $out;}
function lookup_language_full_name($k){return 'Synthetic '.$k;}
function find_script($s){return 'https://fixture.invalid/'.$s.'.php';}
function integer_format($v){return (string)$v;}
function do_template($name,$params){return new Tempcode($name,$params);}
foreach(array('I_UNDERSTAND_SQL_INJECTION'=>1,'I_UNDERSTAND_XSS'=>2,'I_UNDERSTAND_PATH_INJECTION'=>4,'TRANSLATE_CORE'=>'core','TRANSLATE_ADMINISTRATIVE_YES'=>0)as$k=>$v){define($k,$v);}
load_source($root.'/sources_custom/transifex.php');load_source($root.'/sources_custom/hooks/systems/addon_registry/transifex.php');
$_SERVER['argv']=array('fixture','synthetic-user','synthetic-password');$params=array();$EXTRA_LANGUAGE_FILES=array();$LANG_FILES=array();$writes=array();
tc('registry/source endpoint contract',function()use($root){$r=new Hook_addon_registry_transifex();ck(count($r->get_file_list())===6,'six files');foreach($r->get_file_list()as$p){ck(\is_file($root.'/'.$p),'payload exists');}ck($r->get_version()===10.0,'metadata');$s=\file_get_contents($root.'/sources_custom/transifex.php');ck(strpos($s,"'organization' => 'ocproducts'")!==false&&strpos($s,"'team'=> 39268")!==false,'old organization/team hardcoding');});
foreach(array('GET','POST','PUT','DELETE')as$verb){tc('legacy transport '.$verb,function()use($verb){$GLOBALS['reply']='{}';$GLOBALS['status']='200';$r=_transifex('/project/synthetic/',$verb,$verb==='GET'?null:'{"synthetic":true}');$h=$GLOBALS['http'][count($GLOBALS['http'])-1];ck($h['url']==='https://www.transifex.com/api/2/project/synthetic/'&&$h['auth_kind']==='username_password_pair','exact legacy endpoint/auth captured');ck($h['verb']===$verb&&$r===array('{}','200'),'legacy captured transport contract');$GLOBALS['observed'][]=array('kind'=>'legacy_api_v2_transport','verb'=>$verb,'url'=>$h['url'],'auth'=>$h['auth_kind']);});}
foreach(array('EN'=>'en','PT_br'=>'pt_br','ZH-CN'=>'zh','FR'=>'fr')as$in=>$out){tc('language mapping '.$in,function()use($in,$out){ck(convert_lang_code_to_transifex($in)===$out,'native language mapping');});}
tc('null content native diagnostic',function(){try{_transifex_decode_content(null);throw new \RuntimeException('expected null string diagnostic');}catch(\ErrorException$e){ck(strpos($e->getMessage(),'Passing null')!==false,'actual native string diagnostic');$GLOBALS['observed'][]=array('kind'=>'native_null_content','error'=>get_class($e).': '.$e->getMessage());}});
foreach(array('null','{}','not-json')as$body){tc('malformed pull '.json_encode($body),function()use($body){$GLOBALS['reply']=$body;$GLOBALS['status']='200';$GLOBALS['writes']=array();$files=array();try{_pull_ini_file_from_transifex('synthetic',null,'FR','global',$files);throw new \RuntimeException('expected unchecked JSON diagnostic');}catch(\ErrorException$e){ck($GLOBALS['writes']===array(),'failed content before captured write');$GLOBALS['observed'][]=array('kind'=>'unchecked_content_shape','body'=>$body,'error'=>get_class($e).': '.$e->getMessage());}});}
tc('zero segment native diagnostic',function(){$GLOBALS['reply']=json_encode(array('translated_segments'=>0,'total_segments'=>0));$GLOBALS['status']='200';try{pull_lang_from_transifex('synthetic',null,'FR',true,false);throw new \RuntimeException('expected native zero division');}catch(\DivisionByZeroError$e){ck(true,'actual native zero division');$GLOBALS['observed'][]=array('kind'=>'zero_segment_total','error'=>get_class($e).': '.$e->getMessage());}});
tc('CLI defaults differ from entry documentation',function(){$_SERVER['argv']=array('fixture','synthetic-user','synthetic-password');$GLOBALS['params']=array();ck(!_transifex_env_setting('push_cms')&&!_transifex_env_setting('push_ini'),'existing false defaults, not advertised true');$GLOBALS['observed'][]=array('kind'=>'cli_push_flags_default_false');});
tc('minimodule malformed JSON diagnostic',function()use($root){$GLOBALS['reply']='null';$GLOBALS['status']='200';try{load_source($root.'/site/pages/minimodules_custom/transifex.php');throw new \RuntimeException('expected JSON array diagnostic');}catch(\ErrorException$e){ck(strpos($e->getMessage(),'foreach()')!==false,'actual null foreach');$GLOBALS['observed'][]=array('kind'=>'unchecked_language_list','error'=>get_class($e).': '.$e->getMessage());}});
/* Page total calculation is reproduced from the exact expression using token-extracted page
   wrapper and distinct cached list/detail responses; no actual provider calls. */
tc('page zero total expression',function()use($root){$s=\file_get_contents($root.'/site/pages/minimodules_custom/transifex.php');$line=null;foreach(explode("\n",$s)as$l){if(strpos($l,'$percentage = intval(round(')!==false){$line=trim(explode('//',$l)[0]);break;}}ck($line!==null,'exact page expression found');$language_details=array('translated_segments'=>0,'total_segments'=>0);try{eval($line);throw new \RuntimeException('expected native page zero division');}catch(\DivisionByZeroError$e){ck(true,'native page expression failure');$GLOBALS['observed'][]=array('kind'=>'page_zero_segment_total','error'=>get_class($e).': '.$e->getMessage());}});
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'diagnostic_cases'=>$cases,'harness_failures'=>$failures,'observed_unsupported_behaviors'=>$observed,'captured_http_calls'=>count($http),'compatibility_accepted'=>false,'maintenance_decision'=>'pending_owner_case_by_case','limits'=>'Actual addon source/registry/minimodule plus exact page expression; only native PHP regex/string/array/JSON/division. HTTP, synthetic credentials, CMS/cache/translation/files/TAR services isolated. No initializer filesystem scan, real bootstrap/project creation/upload/delete/download/translation overwrite/generated registry/credentials/provider/CMS/FPM/browser/security or full compatibility acceptance. API migration requirement comes from source and official documentation, not a live endpoint request.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
