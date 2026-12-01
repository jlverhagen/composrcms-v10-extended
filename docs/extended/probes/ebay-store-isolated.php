<?php
/** CLI direct-source block/registry fixtures; no provider script, network or installation. */
if(PHP_SAPI!=='cli'){exit(2);} $root=$argv[1]??dirname(__DIR__,3); $checks=0; $cases=0;
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function es_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}++$checks;}
function cms_version_number(){return 10.0;}
function require_lang($name){es_check($name==='ebay','language request');}
function get_value($name){es_check($name==='no_block_timeout','cache option');return $GLOBALS['es_timeout'];}
function i_solemnly_declare($bits){}
function do_lang_tempcode($name,...$args){return new Tempcode($name,array('args'=>$args));}
function do_template($name,$params){return new Tempcode($name,$params);}
class Tempcode{public $name;public $params;function __construct($name='',$params=array()){$this->name=$name;$this->params=$params;}}
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);
require $root.'/sources_custom/hooks/systems/addon_registry/ebay_store.php';require $root.'/sources_custom/blocks/main_ebay.php';
$registry=new Hook_addon_registry_ebay_store();$files=$registry->get_file_list();es_check(count($files)===4,'four payloads');foreach($files as $file){es_check(is_file($root.'/'.$file),'payload exists');}
es_check($registry->get_version()===10.0,'version');es_check($registry->get_chmod_array()===array()&&$registry->get_chmod_array(true)===array(),'chmod');
es_check($registry->get_dependencies()===array('requires'=>array('recommend'),'recommends'=>array(),'conflicts_with'=>array()),'current dependency metadata');
foreach(array('get_category','get_author','get_licence','get_description','get_default_icon') as $method){es_check(is_string($registry->$method())&&$registry->$method()!=='','registry text');}
es_check($registry->get_applicable_tutorials()===array()&&$registry->get_copyright_attribution()===array(),'registry arrays');
$block=new Block_main_ebay();es_check($block->info()['parameters']===array('seller','query','max_entries','image_size','domain')&&$block->info()['version']===2,'block metadata');
foreach(array(null,'0','1','other',1) as $value){$GLOBALS['es_timeout']=$value;$cache=$block->caching_environment();es_check($cache['cache_on']==='$map'&&$cache['ttl']===($value==='1'?157680000:15),'cache option strictness');++$cases;}
$missing=$block->run(array());es_check($missing->name==='NO_PARAMETER_SENT'&&$missing->params['args']===array('seller'),'missing seller guard');++$cases;
foreach(array('fixture-seller','',null) as $seller){
 $result=$block->run(array('seller'=>$seller));$p=$result->params;
 es_check($result->name==='BLOCK_MAIN_EBAY'&&$p['SELLER']===$seller,'seller value retained');
 es_check($p['MAX_ENTRIES']==='4'&&$p['IMAGE_SIZE']==='80'&&$p['DOMAIN']==='0'&&$p['QUERY']==='','defaults');
 es_check($p['TITLE'] instanceof Tempcode&&$p['TITLE']->name==='BLOCK_EBAY_TITLE','language title');++$cases;
}
foreach(array(null,'','0','7','-2','12.75','nonnumeric') as $max){foreach(array(null,'','0','96','120.5') as $size){
 $p=$block->run(array('seller'=>'fixture-seller','max_entries'=>$max,'image_size'=>$size,'title'=>'Fixture café <title>'))->params;
 es_check($p['MAX_ENTRIES']===strval($max===null||$max===''?4:intval($max)),'maximum conversion');
 es_check($p['IMAGE_SIZE']===strval($size===null||$size===''?80:intval($size)),'image-size conversion');
 es_check($p['TITLE']==='Fixture café <title>','title handoff');++$cases;
}}
$domains=array('0=eBay US'=>0,'3=eBay UK'=>3,'2=eBay Canada'=>2,'15=eBay Australia'=>15,'23=eBay Belgium'=>23,'77=eBay Germany'=>77,'71=eBay France'=>71,'186=eBay Spain'=>186,'16=eBay Austria'=>16,'101=eBay Italy'=>101,'146=eBay Netherlands'=>146,'205=eBay Ireland'=>205,'193=eBay Switzerland'=>193,'3'=>3,'invalid'=>0,'3=label=extra'=>3);
foreach($domains as $domain=>$expected){$p=$block->run(array('seller'=>'fixture-seller','domain'=>$domain))->params;es_check($p['DOMAIN']===strval($expected),'country parsing');++$cases;}
foreach(array(array(null,''),array('',''),array('red blue','red+blue'),array("a\tb\nc",'a+b+c'),array('café & robots','café+&+robots'),array('0','0')) as $query){
 $p=$block->run(array('seller'=>'fixture-seller','query'=>$query[0],'title'=>''))->params;es_check($p['QUERY']===$query[1],'query whitespace mapping');es_check($p['TITLE'] instanceof Tempcode,'empty title fallback');++$cases;
}
$strings=parse_ini_file($root.'/lang_custom/EN/ebay.ini',true,INI_SCANNER_RAW)['strings'];es_check($strings['BLOCK_EBAY_TITLE']==='eBay','language title');foreach($block->info()['parameters'] as $parameter){es_check(isset($strings['BLOCK_main_ebay_PARAM_'.$parameter]),'documented parameter');}
$template=file_get_contents($root.'/themes/default/templates_custom/BLOCK_MAIN_EBAY.tpl');
es_check(strpos($template,'//www.auctionnudge.com/item_build/js/')!==false,'packaged widget source');
foreach(array('SELLER','DOMAIN','MAX_ENTRIES','IMAGE_SIZE','QUERY') as $parameter){es_check(strpos($template,'{'.$parameter.'*}')!==false,'packaged escaped parameter');}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'payload_files'=>4,'diagnostics'=>array(),'limits'=>'Direct-source registry/block CLI and static template/language inspection with named language/configuration/Tempcode adapters. No actual template compilation/rendering, installed CMS/FPM/browser/JavaScript/Auction Nudge/eBay/provider requests or full security acceptance.'),JSON_UNESCAPED_SLASHES)."\n";
