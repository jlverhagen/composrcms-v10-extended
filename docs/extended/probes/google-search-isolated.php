<?php
/** Direct-source CLI checks with named language/configuration/Tempcode adapters. */
if (PHP_SAPI !== 'cli') { exit(2); }
error_reporting(E_ALL);
set_error_handler(function ($n,$s,$f,$l) { if (error_reporting() & $n) { throw new ErrorException($s,0,$n,$f,$l); } return false; });
$root=$argv[1]??dirname(__DIR__,3);$checks=0;$cases=0;$timeout=null;
function ck($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}++$checks;}
class Tempcode { public $name;public $params;public function __construct($n,$p=array()){$this->name=$n;$this->params=$p;} }
function cms_version_number(){return 10.0;}
function get_value($n){global $timeout;ck($n==='no_block_timeout','configuration key');return $timeout;}
function require_lang($n){ck($n==='google_search','language dependency');}
function do_lang_tempcode($n,...$a){return new Tempcode($n,$a);}
function do_template($n,$p){return new Tempcode($n,$p);}
function i_solemnly_declare($v){}
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);
foreach(array('sources_custom/hooks/systems/addon_registry/google_search.php','sources_custom/blocks/side_google_search.php','sources_custom/blocks/main_google_results.php') as $f){require $root.'/'.$f;}
$registry=new Hook_addon_registry_google_search();
foreach(get_class_methods($registry) as $m){ck($registry->$m()!==null,'registry '.$m);}
ck(count($registry->get_file_list())===8,'payload count');foreach($registry->get_file_list() as $f){ck(is_file($root.'/'.$f),'payload exists');}
$side=new Block_side_google_search();$main=new Block_main_google_results();
ck($side->info()['parameters']===array('param','page_name'),'side parameters');ck($main->info()['parameters']===array(),'main parameters');
foreach(array(null,'0','1','') as $timeout){
    foreach(array(array(),array('param'=>''),array('param'=>null),array('param'=>'0'),array('param'=>'fixture:abc'),array('param'=>'fixture\'"&<>'),array('param'=>'fixture','page_name'=>''),array('param'=>'fixture','page_name'=>'google_search'),array('param'=>'fixture','page_name'=>'custom-results'),array('param'=>'fixture','page_name'=>null),array('param'=>'fixture','page_name'=>'0')) as $map){
        ++$cases;$result=$side->run($map);$expected=!empty($map['page_name'])?$map['page_name']:'_google_search';
        if(empty($map['param'])){ck($result->name==='NO_PARAMETER_SENT','missing ID');ck($result->params===array('param'),'missing ID argument');}
        else{ck($result->name==='BLOCK_SIDE_GOOGLE_SEARCH','side template');ck($result->params['PAGE_NAME']===$expected,'results page');ck($result->params['ID']===$map['param'],'original ID for custom templates');ck($result->params['ID_URL']===rawurlencode($map['param']),'encoded cx');ck($result->params['TITLE']->name==='BLOCK_GOOGLE_TITLE','title');}
        $cache=$side->caching_environment();$key=eval('return '.$cache['cache_on'].';');ck($key===array($expected,array_key_exists('param',$map)?$map['param']:''),'cache key expression');ck($cache['ttl']===($timeout==='1'?60*60*24*365*5:300),'side TTL');
        $result=$main->run($map);ck($result->name==='BLOCK_MAIN_GOOGLE_SEARCH_RESULTS','main template');ck(count($result->params)===1 && isset($result->params['_GUID']),'main parameters');$cache=$main->caching_environment();ck(eval('return '.$cache['cache_on'].';')===array(),'main cache');ck($cache['ttl']===($timeout==='1'?60*60*24*365*5:300),'main TTL');
    }
}
$side_tpl=file_get_contents($root.'/themes/default/templates_custom/BLOCK_SIDE_GOOGLE_SEARCH.tpl');$main_tpl=file_get_contents($root.'/themes/default/templates_custom/BLOCK_MAIN_GOOGLE_SEARCH_RESULTS.tpl');
ck(strpos($side_tpl,'data-resultsUrl="{$PAGE_LINK*,_SELF:{PAGE_NAME}}"')!==false,'results route');
ck(substr_count($side_tpl,'<script')===1 && strpos($side_tpl,'https://cse.google.com/cse.js?cx={ID_URL*}')!==false,'single CSE loader');
ck(strpos($side_tpl,'gcse-searchbox-only')!==false && strpos($main_tpl,'gcse-searchresults-only')!==false,'two-page elements');
foreach(array($side_tpl,$main_tpl) as $tpl){ck(strpos($tpl,'data-queryParameterName="q"')!==false,'shared URL query');}
ck(strpos($main_tpl,'$_POST')===false,'cache-independent markup');
$lang=file_get_contents($root.'/lang_custom/EN/google_search.ini');
ck(strpos($lang,'BLOCK_side_google_search_TITLE=')!==false && strpos($lang,'main_google_results block')!==false,'block metadata');
ck(strpos($registry->get_description(),'[block="xxx"]side_google_search[/block]')!==false,'engine ID example');
$page=file_get_contents($root.'/pages/comcode_custom/EN/_google_search.txt');ck(strpos($page,'[block]main_google_results[/block]')!==false,'default results page');
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'diagnostics'=>array(),'limits'=>'Direct-source registry/block/cache expressions use named configuration/language/Tempcode adapters. Template/page inspection is static; no native CMS/bootstrap/compiler/install/FPM/browser/Google client or provider/authorization acceptance; no HTTP requests or site writes.'))."\n";
