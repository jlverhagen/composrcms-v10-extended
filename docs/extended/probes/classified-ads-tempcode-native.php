<?php
/** CLI-only limited CMS Tempcode smoke test for the incomplete classifieds demo. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1]??dirname(__DIR__,3);$FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
require $FILE_BASE.'/sources/global.php';require_code('tempcode_compiler');
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$checks=0;function cl_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
$saved=$GLOBALS['LANGUAGE_STRINGS_CACHE'];
try{
 foreach(array('lang/EN/catalogues.ini','lang/EN/ecommerce.ini','lang_custom/EN/classifieds.ini') as $file){
  $lang=parse_ini_file($root.'/'.$file,true,INI_SCANNER_RAW);
  $GLOBALS['LANGUAGE_STRINGS_CACHE']['EN']=array_merge($GLOBALS['LANGUAGE_STRINGS_CACHE']['EN']??array(),$lang['strings']);
 }
 $templates=array();
 foreach(array('CLASSIFIEDS','CLASSIFIED_ADVERTS_SCREEN','CLASSIFIEDS_PRICING_SCREEN') as $name){
  $templates[$name]=template_to_tempcode(file_get_contents($root.'/themes/default/templates_custom/'.$name.'.tpl'),0,false,'W15_'.$name,'default','EN');
  cl_check($templates[$name] instanceof Tempcode,'compiled '.$name);
 }
 $params=array('_GUID'=>'w15-classified-empty-prices','DATA'=>array());
 $bound=$templates['CLASSIFIEDS']->bind($params,'W15_CLASSIFIEDS');$html=$bound->evaluate('EN');
 cl_check(strpos($html,'<table')!==false,'empty price table');
 $params=array('_GUID'=>'w15-classified-empty-ads','TITLE'=>'Fixture title','ADS'=>array(),'PAGINATION'=>'');
 $bound=$templates['CLASSIFIED_ADVERTS_SCREEN']->bind($params,'W15_CLASSIFIED_ADVERTS_SCREEN');$html=$bound->evaluate('EN');
 cl_check(strpos($html,'Fixture title')!==false&&strpos($html,'<table')!==false,'empty advert table');
 echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'templates_compiled'=>3,'empty_template_renders'=>2,'actual_cms_tempcode'=>true,'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
}finally{$GLOBALS['LANGUAGE_STRINGS_CACHE']=$saved;}
