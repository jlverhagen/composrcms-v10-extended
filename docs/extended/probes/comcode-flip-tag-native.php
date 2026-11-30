<?php
/** CLI-only native CMS Tempcode; source template and synthetic parameters, no addon install. */
if (PHP_SAPI !== 'cli') { exit(2); }
$root=$argv[1]??dirname(__DIR__,3);$FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
require $FILE_BASE.'/sources/global.php';require_code('tempcode_compiler');
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$checks=0;function flip_native_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
$source=file_get_contents($root.'/themes/default/templates_custom/COMCODE_FLIP.tpl');
$tpl=template_to_tempcode($source,0,false,'W15_COMCODE_FLIP','default','EN');
flip_native_check($tpl instanceof Tempcode,'compiled');
$cases=0;$ids=array();
foreach (array('','Front','[b]Front[/b]','Café & tea') as $front) {
 foreach (array(array('DDDDDD','1000'),array('#FF0000','400'),array('','0')) as $config) {
  $params=array('_GUID'=>'w15-flip-fixture','PARAM'=>$front,'CONTENT'=>'Back & café','FINAL_COLOR'=>$config[0],'SPEED'=>$config[1]);
  $bound=$tpl->bind($params,'W15_COMCODE_FLIP');$html=$bound->evaluate('EN');$cases++;
  flip_native_check(strpos($html,'class="flipbox"')!==false,'wrapper');
  preg_match('/id="(flipbox_[0-9]+)"/',$html,$matches);
  flip_native_check(isset($matches[1]),'numeric generated id');
  $id=$matches[1];$ids[]=$id;
  flip_native_check(substr_count($html,$id)===3,'matching id references');
  flip_native_check(strpos($html,'speed:'.$config[1].',')!==false,'numeric speed');
  $colour=$config[0];if(strpos($colour,'#')===false){$colour='#'.$colour;}
  flip_native_check(strpos($html,"color:'".$colour."'")!==false,'colour hash handling');
  flip_native_check(strpos($html,'Back &')!==false && strpos($html,'café')!==false,'content supplied');
  if ($front==='[b]Front[/b]') { flip_native_check(strpos($html,'class="comcode_bold">Front</strong>')!==false,'nested front Comcode'); }
 }
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'template_cases'=>$cases,'actual_cms_tempcode'=>true,'site_closed'=>get_option('site_closed'),'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
