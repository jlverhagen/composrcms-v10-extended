<?php
/** CLI-only actual CMS compiler with request-local language/addon fixtures.
 * The custom include is expanded from audited stock source in memory; no install.
 */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1]??dirname(__DIR__,3);$FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
require $FILE_BASE.'/sources/global.php';require_code('tempcode_compiler');
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$count=0;$cases=0;
function ch_check($ok,$label){global $count;if(!$ok){throw new RuntimeException($label);}$count++;}
function ch_render($source,$params){
 $params['_GUID']='w15-challengr-template';
 $tpl=template_to_tempcode($source,0,false,'W15_CHALLENGR','default','EN');
 $bound=$tpl->bind($params,'W15_CHALLENGR');return $bound->evaluate('EN');
}
$saved_addons=$GLOBALS['ADDON_INSTALLED_CACHE'];$saved_lang=$GLOBALS['LANGUAGE_STRINGS_CACHE'];
try{
 $stock_lang=parse_ini_file($root.'/lang/EN/quiz.ini',true,INI_SCANNER_RAW);
 $custom_lang=parse_ini_file($root.'/lang_custom/EN/quiz.ini',true,INI_SCANNER_RAW);
 $GLOBALS['LANGUAGE_STRINGS_CACHE']['EN']=array_merge($GLOBALS['LANGUAGE_STRINGS_CACHE']['EN']??array(),$stock_lang['strings'],$custom_lang['strings']);
 ch_check(strpos(do_lang('DESCRIPTION_POINTS_FOR_COMPLETING',null,null,null,'EN'),'50%')!==false,'custom language fixture');
 $box=file_get_contents($root.'/themes/default/templates_custom/QUIZ_BOX.tpl');
 $done=file_get_contents($root.'/themes/default/templates_custom/QUIZ_DONE_SCREEN.tpl');
 $include='{+START,INCLUDE,QUIZ_DONE_SCREEN}{+END}';
 ch_check(substr_count($done,$include)===1,'one stock include');
 $done=str_replace($include,file_get_contents($root.'/themes/default/templates/QUIZ_DONE_SCREEN.tpl'),$done);
 foreach(array(false,true) as $enabled){
  $GLOBALS['ADDON_INSTALLED_CACHE']['points']=$enabled;
  foreach(array('0','5','1000') as $points){
   $html=ch_render($box,array('NAME'=>'Fixture & quiz','TIMEOUT'=>'','REDO_TIME'=>'','DATE'=>'Fixture date','START_TEXT'=>'','URL'=>'https://example.invalid/?quiz=1&fixture=1','_TYPE'=>'TEST','POINTS'=>$points));
   ch_check(strpos($html,'Fixture &amp; quiz')!==false,'escaped title');
   ch_check(strpos($html,'&amp;fixture=1')!==false,'escaped quiz URL');
   ch_check((strpos($html,'You will win')!==false)===($enabled && $points!=='0'),'conditional entry points text');$cases++;
  }
  foreach(array('0','5','-5') as $difference){
   $html=ch_render($done,array('TITLE'=>'Fixture title','RESULT'=>'Fixture result','MESSAGE'=>'','REVEAL_ANSWERS'=>false,'CORRECTIONS'=>'','AFFIRMATIONS'=>'','POINTS_DIFFERENCE'=>$difference));
   ch_check(strpos($html,'Fixture result')!==false,'stock result included');
   ch_check((strpos($html,'You have gained')!==false)===($enabled && intval($difference)>0),'positive difference branch');
   ch_check((strpos($html,'you have lost')!==false)===($enabled && intval($difference)<0),'negative difference branch');$cases++;
  }
 }
 echo json_encode(array('php'=>PHP_VERSION,'checks'=>$count,'template_cases'=>$cases,'actual_cms_tempcode'=>true,'include_expanded_in_memory'=>true,'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
}finally{$GLOBALS['ADDON_INSTALLED_CACHE']=$saved_addons;$GLOBALS['LANGUAGE_STRINGS_CACHE']=$saved_lang;}
