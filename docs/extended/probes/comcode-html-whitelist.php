<?php
/** CLI-only whitelist compatibility fixtures. No live whitelist/privilege settings are changed. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1]??dirname(__DIR__,3);$native=($argv[2]??'')==='--native';
$fixture_text="[block]fixture_demo[/block]\n/\\[block=\"\\d+\"\\]fixture_calendar\\[\\/block\\]/\n<span class=\"w15-fixture\">\n</span>\n";
if($native){
 $FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
 $_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
 require $FILE_BASE.'/sources/global.php';require_code('comcode_renderer');require_code('input_filter');
}else{
 function cms_version_number(){return 10.0;}
 function require_code($name){}
 function read_text_file($name,$lang=null,$fallback=false){return wh_fixture_text($name,$lang,$fallback);}
 function has_privilege($member,$name){return false;}
 function init_potential_js_naughty_array(){}
 function hard_filter_input_data__html(&$html){$html=str_replace('plain','filtered',$html);}
 function get_comcode_zone($page,$a,$zone){return $zone;}
 function make_string_tempcode($s){return $s;}
 function override_str_replace_exactly($search,$replace,$subject,$times=1){
  if(substr_count($subject,$search)!==$times){throw new RuntimeException('override anchor mismatch');}
  return str_replace($search,str_replace('<ditto>',$search,$replace),$subject);
 }
}
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function wh_fixture_text($name,$lang=null,$fallback=false){global $fixture_text;return $fixture_text;}
$checks=0;
function wh_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function wh_function($source,$name){
 $tokens=token_get_all($source);$active=false;$seen=false;$level=0;$body='';
 for($i=0;$i<count($tokens);$i++){
  $t=$tokens[$i];
  if(!$active && is_array($t) && $t[0]===T_FUNCTION){
   $j=$i+1;while(isset($tokens[$j])&&is_array($tokens[$j])&&$tokens[$j][0]===T_WHITESPACE){$j++;}
   if(isset($tokens[$j])&&is_array($tokens[$j])&&$tokens[$j][1]===$name){$active=true;}
  }
  if($active){
   $s=is_array($t)?$t[1]:$t;$body.=$s;
   if($t==='{'){$level++;$seen=true;}elseif($t==='}'){$level--;if($seen&&$level===0){return $body;}}
  }
 }
 throw new RuntimeException('function not found '.$name);
}
$generated=sys_get_temp_dir().'/w15-whitelist-'.PHP_VERSION_ID.'-'.getmypid();
if(!mkdir($generated,0700)){throw new RuntimeException('temporary directory');}
foreach(array('comcode_renderer','comcode_compiler') as $module){
 $s=file_get_contents($root.'/sources_custom/'.$module.'.php');
 // Rename only override init symbols so native CMS stock init functions coexist.
 $s=str_replace('init__'.$module,'wh_transform_'.$module,$s);
 file_put_contents($generated.'/'.$module.'.php',$s);require $generated.'/'.$module.'.php';
}
$compiler=wh_transform_comcode_compiler(file_get_contents($root.'/sources/comcode_compiler.php'));
$renderer=wh_transform_comcode_renderer(file_get_contents($root.'/sources/comcode_renderer.php'));
wh_check(strpos($compiler,'obscure_html_callback')!==false,'compiler hook applied');
wh_check(strpos($renderer,'!comcode_white_listed($tag, $marker, $comcode)')!==false,'renderer hook applied');
file_put_contents($generated.'/transformed-compiler.php',$compiler);
file_put_contents($generated.'/transformed-renderer.php',$renderer);
$filter=wh_function($compiler,'filter_html');
$filter=str_replace('function filter_html(','function wh_filter_html(',$filter);
// Named text-file adapter in native mode, never read/write the live whitelist.
if($native){$filter=str_replace('read_text_file(','wh_fixture_text(',$filter);}
file_put_contents($generated.'/selected-filter.php',"<?php\n".$filter."\n");require $generated.'/selected-filter.php';
if(!$native){
 require $root.'/sources_custom/hooks/systems/addon_registry/comcode_html_whitelist.php';
 require $root.'/sources_custom/hooks/systems/page_groupings/comcode_whitelist.php';
 $r=new Hook_addon_registry_comcode_html_whitelist();
 wh_check(count($r->get_file_list())===6,'six payloads');
 foreach($r->get_file_list() as $f){wh_check(is_file($root.'/'.$f),'payload exists');}
 wh_check($r->get_version()===10.0,'version');
 wh_check($r->get_chmod_array()===array()&&$r->get_chmod_array(true)===array(),'permissions');
 wh_check($r->get_dependencies()===array('requires'=>array(),'recommends'=>array(),'conflicts_with'=>array()),'dependencies');
 foreach(array('get_category','get_author','get_licence','get_description','get_default_icon') as $method){wh_check(is_string($r->$method())&&$r->$method()!=='','metadata');}
 wh_check($r->get_applicable_tutorials()===array()&&$r->get_copyright_attribution()===array(),'metadata arrays');
 $h=new Hook_page_groupings_comcode_whitelist();
 foreach(array(null,0,1) as $member){foreach(array(false,true) as $docs){$menu=$h->run($member,$docs);wh_check($menu[0][0]==='setup'&&$menu[0][2]===array('comcode_whitelist',array(),'adminzone'),'menu tuple');wh_check($menu[0][3]==='Edit Comcode whitelist','menu label');}}
 foreach(array(array('[block]fixture_demo[/block]',true),array('[block="12"]fixture_calendar[/block]',true),array('[block]fixture_other[/block]',false)) as $case){
  foreach(array('','prefix ') as $prefix){$input=$prefix.$case[0];wh_check(comcode_white_listed('block',strlen($input),$input)===$case[1],'literal/regex/miss');}
 }
 foreach(explode("\n",file_get_contents($root.'/text_custom/comcode_whitelist.txt')) as $line){
  if(substr($line,0,1)==='/'&&substr($line,-1)==='/'){
   wh_check(preg_match($line,'harmless fixture')!==false,'packaged renderer regex valid');
   $body=substr($line,1,strlen($line)-2);
   wh_check(preg_match('#'.$body.'#','harmless fixture')!==false,'packaged compiler regex valid');
  }
 }
}
$before=array('fixture-one','Café & tea','');
foreach($before as $text){$GLOBALS['OBSCURE_REPLACEMENTS']=array();$id=obscure_html_callback(array($text));wh_check(is_string($id)&&$id!==''&&$GLOBALS['OBSCURE_REPLACEMENTS'][$id]===$text,'callback mapping');}
$cases=0;
foreach(array('plain','<span class="w15-fixture">plain</span>','prefix <span class="w15-fixture">Café &amp; tea</span> suffix','') as $html){
 foreach(array('html','semihtml','none') as $mode){
  $source=$html.($mode==='none'?'':'[/'.$mode.']');$len=strlen($source);
  wh_filter_html(false,$native?$GLOBALS['FORUM_DRIVER']->get_guest_id():0,0,$len,$source,$mode==='html',$mode==='semihtml');$cases++;
  wh_check($len===strlen($source),'length updated');
  wh_check(strpos($source,'w15-fixture')!==false||strpos($html,'w15-fixture')===false,'whitelisted span restored');
  wh_check(strpos($source,'w15-whitelist-')===false,'no temporary path emitted');
  if(!$native){wh_check(strpos($source,'plain')===false,'filter adapter executes');}
 }
}
$source='plain';$len=strlen($source);wh_filter_html(true,0,0,$len,$source,false,false);
wh_check($source==='plain','admin path unchanged');
echo json_encode(array('php'=>PHP_VERSION,'native_cms_filter'=>$native,'checks'=>$checks,'filter_cases'=>$cases,'generated_directory'=>$generated,'site_closed'=>$native?get_option('site_closed'):null,'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
