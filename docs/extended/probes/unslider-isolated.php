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
class Tempcode {}
function require_code($s){ck($s==='site','page services');}
function get_member(){return $GLOBALS['fixture_viewer']??1;}
function get_comcode_zone($name,$error){return ($name==='_unslider_missing')?null:(($name==='_unslider_private')?'staff':'');}
function has_zone_access($viewer,$zone){return $viewer===2||$zone!=='staff';}
function has_page_access($viewer,$name,$zone,$now){return $now&&($viewer===2||!in_array($name,['_unslider_members','theme___unslider_alias']));}
function _request_page($name,$zone){
    if($name==='_unslider_redirect')return ['REDIRECT',[]];
    return ['COMCODE_CUSTOM',$zone,($name==='_unslider_alias')?'theme__'.$name:$name];
}
function addon_installed($name){return $name==='unvalidated';}
function has_privilege($viewer,$name){return $viewer===2;}
class SlideDB {
    public function query_select_value_if_there($table,$field,$where){return $where['the_page']==='_unslider_draft'?0:null;}
}
$GLOBALS['SITE_DB']=new SlideDB();
function do_template($n,$p){ck($n==='BLOCK_MAIN_UNSLIDER','template contract');return $p;}
foreach(array('I_UNDERSTAND_SQL_INJECTION'=>1,'I_UNDERSTAND_XSS'=>2,'I_UNDERSTAND_PATH_INJECTION'=>4)as$k=>$v){define(__NAMESPACE__.'\\'.$k,$v);}
source($root.'/sources_custom/blocks/main_unslider.php');source($root.'/sources_custom/hooks/systems/addon_registry/unslider.php');
tc('registry/language/images',function()use($root){$r=new Hook_addon_registry_unslider();ck(count($r->get_file_list())===17&&count(array_unique($r->get_file_list()))===17,'unique payloads');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'payload exists');if(substr($p,-4)==='.jpg'){$h=getimagesize($root.'/'.$p);ck($h[0]>0&&$h[1]>0&&$h[2]===IMAGETYPE_JPEG,'native JPEG header');}}$lang=parse_ini_file($root.'/lang_custom/EN/unslider.ini',true,INI_SCANNER_RAW);foreach((new Block_main_unslider())->info()['parameters']as$key){ck(isset($lang['strings']['BLOCK_main_unslider_PARAM_'.$key]),'language help '.$key);}ck((new Block_main_unslider())->caching_environment()===array('cache_on'=>'null','ttl'=>0),'cache contract');});
foreach(array(array('','',true),array('100%','',true),array('auto','',true),array('50%','50%',true),array('320','320px',false),array('0','0px',false),array('-5','',true),array(' 1.5rem ','1.5rem',false),array('20px; color: blue','',true),array('40em','40em',false))as$v){tc('width '.$v[0],function()use($v){$p=(new Block_main_unslider())->run(array('width'=>$v[0],'slider_id'=>'fixture-slider'));ck($p['WIDTH']===$v[1]&&$p['FLUID']===$v[2],'dimension normalization');$GLOBALS['render_cases'][]=$p;});}
foreach(array(array('auto',''),array('240','240px'),array('100%','100%'),array('',''))as$v){tc('height '.$v[0],function()use($v){$p=(new Block_main_unslider())->run(array('height'=>$v[0],'slider_id'=>'fixture-slider'));ck($p['HEIGHT']===$v[1],'height contract');$GLOBALS['render_cases'][]=$p;});}
foreach(array('0','',null,'-10','3000','abc')as$v){tc('delay '.json_encode($v),function()use($v){$p=(new Block_main_unslider())->run(array('delay'=>$v,'slider_id'=>'fixture-slider'));$expected=$v===null?'3000':((int)$v===0?'':(string)(int)$v);ck($p['DELAY']===$expected,'native integer delay semantics');$GLOBALS['render_cases'][]=$p;});}
foreach(array('a,b','a,a,b','a, b','',null,'0,1')as$pages){foreach(array('','#123456','#f00,#0f0','red,,blue')as$colors){foreach(array(false,true)as$keys){tc('render map '.json_encode(array($pages,$colors,$keys)),function()use($pages,$colors,$keys){$map=array('pages'=>$pages,'bgcolor'=>$colors,'keypresses'=>$keys?'1':'0','buttons'=>$keys?'0':'1','slider_id'=>'fixture-slider');$p=(new Block_main_unslider())->run($map);if($pages===''){ck($p instanceof Tempcode,'empty block');return;}ck($p['KEYPRESSES']===$keys&&is_array($p['BGCOLORS']),'parameter types');$expected=array_values(array_filter(array_map('trim',$p['PAGES']),'strlen'));ck(array_column($p['SLIDES'],'SLIDE_PAGE')===$expected,'ordered nonblank pages');if($pages==='a,a,b'&&$colors==='#f00,#0f0'){ck(array_column($p['SLIDES'],'SLIDE_COLOR')===array('f00','0f0',''),'repeated slide colours');}$GLOBALS['render_cases'][]=$p;});}}}
tc('viewer changes and validation',function(){
    $block=new Block_main_unslider();
    $map=['pages'=>'a,private,members,missing,draft,redirect,zone:other,b,alias,a','bgcolor'=>'#aaa,#bbb,#ccc,,,,,#12345678,,#abc;'];
    foreach([2,1,2,1] as $viewer){
        $GLOBALS['fixture_viewer']=$viewer;
        $p=$block->run($map);
        ck($p['PAGES']===($viewer===2?['a','private','members','draft','b','alias','a']:['a','b','a']),'per-viewer pages');
        ck(array_column($p['SLIDES'],'SLIDE_PAGE')===$p['PAGES'],'slide list matches');
        if($viewer===1){
            ck(array_column($p['SLIDES'],'SLIDE_COLOR')===['aaa','12345678',''],'colours retain position');
            ck(array_keys($p['BGCOLORS'])===['a','b'],'legacy map filtered');
            ck($block->run(['pages'=>'private,members,draft']) instanceof Tempcode,'deny all');
        }
    }
});
tc('stock slides have no external media',function()use($root){
    for($i=1;$i<=6;$i++){
        $source=file_get_contents($root.'/pages/comcode_custom/EN/_unslider_slide'.$i.'.txt');
        ck(!preg_match('~//|<iframe|\\[media~i',$source),'local example '.$i);
    }
});
tc('null options use defaults',function(){ck((new Block_main_unslider())->run(array('width'=>null,'height'=>null,'pages'=>null))===(new Block_main_unslider())->run(array()),'isset defaults');});
echo json_encode(array('php'=>PHP_VERSION,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'render_cases'=>$render_cases,'limits'=>'Actual block/registry with captured language/CSS/template services, native PHP strings/arrays/INI/image headers. Native Core Tempcode is tested in a separate process with pre-populated synthetic page cache. No actual page loading/permissions/Comcode/SQL/install/CMS/FPM/browser/gesture/media/security or visual acceptance; ordered repeated slides and blank suffix handling #229.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
