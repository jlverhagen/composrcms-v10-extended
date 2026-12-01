<?php
/** CLI native CMS Tempcode, synthetic tutorial rows only; no zone/addon installation. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1]??dirname(__DIR__,3);$FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
require $FILE_BASE.'/sources/global.php';require_code('tempcode_compiler');
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$checks=0;$cases=0;function tu_native_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
$row=array('NAME'=>'fixture','URL'=>'https://example.invalid/?a=1&b=2','TITLE'=>'Fixture & café','ICON'=>'https://example.invalid/icon.png','AUTHOR'=>'Fixture author','ADD_DATE'=>'2026-11-29','EDIT_DATE'=>'2026-11-30','MEDIA_TYPE'=>'video','DIFFICULTY_LEVEL'=>'novice','CORE'=>false,'TAGS'=>array('Installation','PHP'),'SUMMARY'=>'Fixture summary & café','RATING_TPL'=>'Fixture rating');
$templates=array();foreach(array('TUTORIAL_BOX','TUTORIAL_INDEX_SCREEN','BLOCK_MAIN_TUTORIALS_CAROUSEL','BLOCK_MAIN_TUTORIAL_RATING') as $name){
 $templates[$name]=template_to_tempcode(file_get_contents($root.'/themes/default/templates_custom/'.$name.'.tpl'),0,false,'W15_'.$name,'default','EN');tu_native_check($templates[$name] instanceof Tempcode,'compiled');
}
foreach(array(0,1,2) as $mode){
 $r=$row;if($mode===1){$r['AUTHOR']='';$r['MEDIA_TYPE']='document';$r['CORE']=true;$r['EDIT_DATE']=$r['ADD_DATE'];$r['TAGS']=array();}
 foreach($templates as $name=>$tpl){
  if($name==='TUTORIAL_BOX'){$params=$r;}
  elseif($name==='BLOCK_MAIN_TUTORIAL_RATING'){$params=array('RATING'=>'Fixture rating');}
  else{$params=array('TITLE'=>'Fixture page','TAGS'=>array('Installation','PHP'),'SELECTED_TAG'=>'Installation','TUTORIALS'=>$mode===0?array():array_fill(0,$mode,$r));}
  $params['_GUID']='w15-native-tutorials';$bound=$tpl->bind($params,'W15_'.$name);$html=$bound->evaluate('EN');$cases++;
  tu_native_check(is_string($html)&&$html!=='','rendered');
  if($name==='TUTORIAL_BOX'||($name==='TUTORIAL_INDEX_SCREEN'&&$mode>0)||($name==='BLOCK_MAIN_TUTORIALS_CAROUSEL'&&$mode>0)){tu_native_check(strpos($html,'Fixture &amp; café')!==false,'escaped title');}
  else{tu_native_check(strpos($html,'Fixture')!==false||strpos($html,'carousel')!==false,'expected wrapper');}
 }
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'templates'=>4,'template_cases'=>$cases,'site_closed'=>get_option('site_closed'),'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
