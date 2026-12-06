<?php
/** CLI-only installed CMS compiler, synthetic banner markup; no installation. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1]??dirname(__DIR__,3);$FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
require $FILE_BASE.'/sources/global.php';require_code('tempcode_compiler');
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$checks=0;$cases=0;
function cb_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cb_render($root,$name,$params){
 $params['_GUID']='w15-charity-fixture';$tpl=template_to_tempcode(file_get_contents($root.'/themes/default/templates_custom/'.$name.'.tpl'),0,false,'W15_'.$name,'default','EN');
 $bound=$tpl->bind($params,'W15_'.$name);return $bound->evaluate('EN');
}
foreach(array('','side') as $extra){foreach(array('',' style="height: 180px;"') as $height){foreach(array('','<span>Fixture banner</span>') as $banner){
 $wrapped=cb_render($root,'BLOCK_MAIN_BANNER_WAVE_BWRAP_CUSTOM',array('BANNER'=>$banner));
 cb_check(strpos($wrapped,'banner_wrap')!==false && strpos($wrapped,$banner)!==false,'banner wrapper');
 $html=cb_render($root,'BLOCK_MAIN_BUTTONS',array('EXTRA'=>$extra,'TYPE'=>'buttons','TITLE'=>'café & <title>','SET_HEIGHT'=>$height,'ASSEMBLE'=>make_string_tempcode($wrapped)));
 cb_check(strpos($html,'café &amp; &lt;title&gt;')!==false,'escaped UTF-8 title');
 cb_check((strpos($html,'class="banner_side"')!==false)===($extra==='side'),'side/main branch');
 cb_check($height==='' || strpos($html,$height)!==false,'height fragment retained');
 cb_check(strpos($html,'banner_wrap')!==false,'assembled wrapper present');$cases++;
}}}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'template_cases'=>$cases,'actual_cms_tempcode'=>true,'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
