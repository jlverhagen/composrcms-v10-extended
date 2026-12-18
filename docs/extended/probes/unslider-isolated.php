<?php
namespace W15Unslider;
/** Actual source, captured resource/template services. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1];$checks=0;$cases=0;$failures=array();$render_cases=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new \ErrorException($s,0,$n,$f,$l);}return false;});
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new \RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(\Throwable$e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function source($p){$s=file_get_contents($p);eval('namespace '.__NAMESPACE__.';'.substr($s,strpos($s,'<?php')+5));}
function cms_version_number(){return 10.0;}function require_lang($s){ck($s==='unslider','language service');}function require_css($s){ck($s==='unslider','CSS service');}function i_solemnly_declare($s){}
function do_template($n,$p){ck($n==='BLOCK_MAIN_UNSLIDER','template contract');return $p;}
foreach(array('I_UNDERSTAND_SQL_INJECTION'=>1,'I_UNDERSTAND_XSS'=>2,'I_UNDERSTAND_PATH_INJECTION'=>4)as$k=>$v){define(__NAMESPACE__.'\\'.$k,$v);}
source($root.'/sources_custom/blocks/main_unslider.php');source($root.'/sources_custom/hooks/systems/addon_registry/unslider.php');
tc('registry/language/images',function()use($root){$r=new Hook_addon_registry_unslider();ck(count($r->get_file_list())===17&&count(array_unique($r->get_file_list()))===17,'unique payloads');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'payload exists');if(substr($p,-4)==='.jpg'){$h=getimagesize($root.'/'.$p);ck($h[0]>0&&$h[1]>0&&$h[2]===IMAGETYPE_JPEG,'native JPEG header');}}$lang=parse_ini_file($root.'/lang_custom/EN/unslider.ini',true,INI_SCANNER_RAW);foreach((new Block_main_unslider())->info()['parameters']as$key){ck(isset($lang['strings']['BLOCK_main_unslider_PARAM_'.$key]),'language help '.$key);}ck((new Block_main_unslider())->caching_environment()===array('cache_on'=>'array($map)','ttl'=>1000),'cache contract');});
foreach(array(array('','',true),array('100%','',true),array('auto','',true),array('50%','50%',true),array('320','320px',false),array('0','0px',false),array('-5','-5px',false),array('40em','40em',false))as$v){tc('width '.$v[0],function()use($v){$p=(new Block_main_unslider())->run(array('width'=>$v[0],'slider_id'=>'fixture-slider'));ck($p['WIDTH']===$v[1]&&$p['FLUID']===$v[2],'dimension normalization');$GLOBALS['render_cases'][]=$p;});}
foreach(array(array('auto',''),array('240','240px'),array('100%','100%'),array('',''))as$v){tc('height '.$v[0],function()use($v){$p=(new Block_main_unslider())->run(array('height'=>$v[0],'slider_id'=>'fixture-slider'));ck($p['HEIGHT']===$v[1],'height contract');$GLOBALS['render_cases'][]=$p;});}
foreach(array('0','',null,'-10','3000','abc')as$v){tc('delay '.json_encode($v),function()use($v){$p=(new Block_main_unslider())->run(array('delay'=>$v,'slider_id'=>'fixture-slider'));$expected=$v===null?'3000':((int)$v===0?'':(string)(int)$v);ck($p['DELAY']===$expected,'native integer delay semantics');$GLOBALS['render_cases'][]=$p;});}
foreach(array('a,b','a,a,b','a, b','',null,'0,1')as$pages){foreach(array('','#123456','#f00,#0f0','red,,blue')as$colors){foreach(array(false,true)as$keys){tc('render map '.json_encode(array($pages,$colors,$keys)),function()use($pages,$colors,$keys){$map=array('pages'=>$pages,'bgcolor'=>$colors,'keypresses'=>$keys?'1':'0','buttons'=>$keys?'0':'1','slider_id'=>'fixture-slider');$p=(new Block_main_unslider())->run($map);ck($p['KEYPRESSES']===$keys&&is_array($p['BGCOLORS']),'parameter types');$expected=array_values(array_filter(array_map('trim',$p['PAGES']),'strlen'));ck(array_column($p['SLIDES'],'SLIDE_PAGE')===$expected,'ordered nonblank pages');if($pages==='a,a,b'&&$colors==='#f00,#0f0'){ck(array_column($p['SLIDES'],'SLIDE_COLOR')===array('f00','0f0',''),'repeated slide colours');}$GLOBALS['render_cases'][]=$p;});}}}
tc('stock slides have no external media',function()use($root){
    for($i=1;$i<=6;$i++){
        $source=file_get_contents($root.'/pages/comcode_custom/EN/_unslider_slide'.$i.'.txt');
        ck(!preg_match('~//|<iframe|\\[media~i',$source),'local example '.$i);
    }
});
tc('null options use defaults',function(){ck((new Block_main_unslider())->run(array('width'=>null,'height'=>null,'pages'=>null))===(new Block_main_unslider())->run(array()),'isset defaults');});
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'render_cases'=>$render_cases,'limits'=>'Actual block/registry with captured language/CSS/template services, native PHP strings/arrays/INI/image headers. Native Core Tempcode is tested in a separate process with pre-populated synthetic page cache. No actual page loading/permissions/Comcode/SQL/install/CMS/FPM/browser/gesture/media/security or visual acceptance; ordered repeated slides and blank suffix handling #229.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
