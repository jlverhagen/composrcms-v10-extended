<?php
/** Actual CMS Tempcode, synthetic map/form parameters; no provider requests or installation. */
if(PHP_SAPI!=='cli'){exit(2);}$root=$argv[1];$FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
require $FILE_BASE.'/sources/global.php';require_code('tempcode_compiler');require_lang('locations');
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$checks=0;$cases=0;
function dm_native_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}++$checks;}
function dm_render($root,$name,$params){$params['_GUID']='w15-data-map-fixture';$tpl=template_to_tempcode(file_get_contents($root.'/themes/default/templates_custom/'.$name.'.tpl'),0,false,'W15_'.$name,'default','EN');return $tpl->bind($params,'W15_'.$name)->evaluate('EN');}
foreach(array('','fixture-key') as $key){
 $GLOBALS['CONFIG_OPTIONS_CACHE']['google_map_key']=array('c_value'=>$key,'c_needs_dereference'=>0,'_cached_string_value'=>$key);
 foreach(array('0','1') as $cluster){foreach(array('0','1') as $center){foreach(array(false,true) as $populated){
  $params=array('TITLE'=>'Fixture café & <title>','CLUSTER'=>$cluster,'CENTER'=>$center,'LATITUDE'=>'44.2','LONGITUDE'=>'-88.4','ZOOM'=>'6','DIV_ID'=>'w15_map','REGION'=>'US','WIDTH'=>'100%','HEIGHT'=>'300px','SHOW_LINKS'=>'1','ICON'=>'','MIN_LATITUDE'=>'','MAX_LATITUDE'=>'','MIN_LONGITUDE'=>'','MAX_LONGITUDE'=>'','DATA'=>$populated?array(array('ENTRY_TITLE'=>'Fixture pin','LATITUDE'=>'44.2','LONGITUDE'=>'-88.4','CC_ID'=>'8','ID'=>'11','ENTRY_CONTENT'=>'<span>Fixture</span>','STAR'=>'1')):array());
  $html=dm_render($root,'BLOCK_MAIN_GOOGLE_MAP',$params);
  dm_native_check(strpos($html,'Fixture café &amp; &lt;title&gt;')!==false,'escaped title');
  dm_native_check(strpos($html,'id="w15_map"')!==false,'map element');
  dm_native_check((strpos($html,'Fixture pin')!==false)===$populated,'marker data');
  dm_native_check((strpos($html,'fixture-key')!==false)===($key!==''),'request-local key');
  ++$cases;
 }}}}
foreach(array('','0','44.2') as $latitude){foreach(array(false,true) as $required){
 $html=dm_render($root,'FORM_SCREEN_INPUT_MAP_POSITION',array('NAME'=>'field_4','REQUIRED'=>$required,'LATITUDE'=>$latitude,'LONGITUDE'=>$latitude===''?'':'-88.4'));
 dm_native_check(strpos($html,'map_position_field_4')!==false,'form map');
 dm_native_check(strpos($html,'name="latitude"')!==false&&strpos($html,'name="longitude"')!==false,'coordinate fields');
 dm_native_check((strpos($html,'hidden_required')!==false)===$required,'required branch');++$cases;
}}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'template_cases'=>$cases,'actual_cms_tempcode'=>true,'site_closed'=>get_option('site_closed'),'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
