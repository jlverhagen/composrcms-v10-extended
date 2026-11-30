<?php
/** CLI-only, real installed CMS Tempcode compiler; synthetic calendar cells only.
 * Reads addon templates from the audited checkout without installing overrides.
 */
if(PHP_SAPI!=='cli'){exit(2);}
$audit_root=$argv[1]??dirname(__DIR__,3);
$FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
require $FILE_BASE.'/sources/global.php';
require_code('tempcode_compiler');require_lang('calendar');
error_reporting(E_ALL);
set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$checks=0;
function six_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function six_render($name,$params){
 global $audit_root;
 $params['_GUID']='w15-six-am-fixture';
 $tpl=template_to_tempcode(file_get_contents($audit_root.'/themes/default/templates_custom/'.$name.'.tpl'),0,false,'W15_'.$name,'default','EN');
 $bound=$tpl->bind($params,'W15_'.$name);return $bound->evaluate();
}
require_once $audit_root.'/sources_custom/hooks/systems/addon_registry/calendar_from_6am.php';
$r=new Hook_addon_registry_calendar_from_6am();
six_check(count($r->get_file_list())===5,'five payloads');
foreach($r->get_file_list() as $file){six_check(is_file($audit_root.'/'.$file),'payload exists');}
six_check($r->get_dependencies()['requires']===array('calendar'),'calendar dependency');
six_check($r->get_chmod_array()===array(),'registry permissions');
$fixture_cases=0;
foreach(array('CALENDAR_DAY_HOUR'=>'STREAMS','CALENDAR_WEEK_HOUR'=>'DAYS') as $name=>$content_key){
 foreach(array(0,1,5,6,12,23,24,25) as $hour){
  $GLOBALS['TEMPCODE_SETGET']['rowspan_detected']='0';
  $html=six_render($name,array('_HOUR'=>strval($hour),'HOUR'=>'Fixture & hour', $content_key=>'<td>Fixture cell</td>'));
  six_check((strpos($html,'<tr>')!==false)===($hour>5 && $hour<25),'hour boundary '.$name.' '.strval($hour));
  if($hour>5 && $hour<25){six_check(strpos($html,'Fixture &amp; hour')!==false,'escaped label');}
  $fixture_cases++;
 }
 foreach(array('<td><img src="fixture.png" alt="" /></td>','<td rowspan="2">Fixture span</td>','<td rowspan="24">Fixture span</td>') as $content){
  $GLOBALS['TEMPCODE_SETGET']['rowspan_detected']='0';
  $html=six_render($name,array('_HOUR'=>'1','HOUR'=>'01:00',$content_key=>$content));
  six_check(strpos($html,'<tr>')!==false && strpos($html,$content)!==false,'overnight event/span retained');
  $fixture_cases++;
 }
 $GLOBALS['TEMPCODE_SETGET']['rowspan_detected']='1';
 $html=six_render($name,array('_HOUR'=>'2','HOUR'=>'02:00',$content_key=>'<td>Continuation</td>'));
 six_check(strpos($html,'<tr>')!==false,'prior span state retained');$fixture_cases++;
}
$GLOBALS['TEMPCODE_SETGET']['rowspan_detected']='1';
$html=six_render('CALENDAR_DAY',array('HOURS'=>''));
six_check(trim($html)==='' && $GLOBALS['TEMPCODE_SETGET']['rowspan_detected']==='0','empty day/reset');
$GLOBALS['TEMPCODE_SETGET']['rowspan_detected']='1';
$html=six_render('CALENDAR_DAY',array('HOURS'=>"<tr><td>Fixture day</td></tr>"));
six_check(strpos($html,'calendar_day_table')!==false && strpos($html,'Fixture day')!==false,'day wrapper');
six_check($GLOBALS['TEMPCODE_SETGET']['rowspan_detected']==='0','day state reset');
$params=array('HOURS'=>'<tr><td>Fixture week</td></tr>');
foreach(array('SUNDAY','MONDAY','TUESDAY','WEDNESDAY','THURSDAY','FRIDAY','SATURDAY') as $day){$params[$day.'_URL']='https://example.invalid/?day='.$day.'&fixture=1';$params[$day.'_DATE']=$day.' & fixture';}
$GLOBALS['TEMPCODE_SETGET']['rowspan_detected']='1';
$html=six_render('CALENDAR_WEEK',$params);
six_check(strpos($html,'calendar_week')!==false && strpos($html,'Fixture week')!==false,'week wrapper');
six_check(substr_count($html,'&amp;fixture=1')===7,'seven escaped date links');
six_check($GLOBALS['TEMPCODE_SETGET']['rowspan_detected']==='0','week state reset');
$fixture_cases+=3;
echo json_encode(array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'template_cases'=>$fixture_cases,'actual_cms_tempcode'=>true,'source_templates_installed'=>false,'site_closed'=>get_option('site_closed'),'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
