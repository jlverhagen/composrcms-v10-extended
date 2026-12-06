<?php
/** Native CMS Tempcode with fixture rating rows; no installation or rating writes. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1];$fixture=$argv[2];$FILE_BASE='/home/composr/public_html';chdir($FILE_BASE);
$_SERVER['SCRIPT_FILENAME']=$FILE_BASE.'/index.php';$RELATIVE_PATH='';$FORCE_INVISIBLE_GUEST=false;$EXTERNAL_CALL=false;$KNOWN_UTF8=true;
require $FILE_BASE.'/sources/global.php';
require_code('feedback');
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$d=json_decode(file_get_contents($fixture),true);$GLOBALS['RATINGS_STRUCTURE']=$d['configured_ratings'];$GLOBALS['REVIEWS_STRUCTURE']=$d['configured_reviews'];
$source=file_get_contents($root.'/sources/feedback.php');$start=strpos($source,'function get_rating_simple_array(');$end=strpos($source,"\n}",$start)+2;
$source=substr($source,$start,$end-$start);
$source=str_replace(array('function get_rating_simple_array(', '$GLOBALS[\'SITE_DB\']->query_select(', 'already_rated('),array('function cr_native_rating_array(', 'cr_native_rating_select(', 'cr_native_already_rated('),$source);
$tmp=tempnam(sys_get_temp_dir(),'w15-cr-native-');file_put_contents($tmp,"<?php\n".$source);try{require $tmp;}finally{unlink($tmp);}
function cr_native_rating_select($table,$fields,$where,$order='',$limit=null){
 if($table!=='rating'){throw new RuntimeException('Unexpected fixture table');}
 if($fields[0]==='COUNT(*) AS cnt'){return array(array('cnt'=>$GLOBALS['cr_rows'],'compound_rating'=>$GLOBALS['cr_rows']*8));}
 return array();
}
function cr_native_already_rated($criteria,$id){return false;}
$checks=0;$cases=0;
function cr_native_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}++$checks;}
$rating_enabled=get_option('is_on_rating');
if($rating_enabled!=='1'){throw new RuntimeException('Native ratings setting disabled: cases not run');}
foreach(array('catalogues__links','images','news') as $content){
 foreach(array(0,2) as $rows){
  foreach(array(null,'RATING_FORM','RATING_INLINE_STATIC') as $tpl){
   $GLOBALS['cr_rows']=$rows;$GLOBALS['RATING_DETAILS_CACHE']=array();
   $ret=cr_native_rating_array('https://example.invalid/fixture','Fixture café',$content,'w15-custom-ratings-'.strval($rows),$tpl);
   cr_native_check(is_array($ret),'array');
   $html=$ret['RATING_FORM']->evaluate();
   cr_native_check(is_string($html),'native rendered string');
   if($tpl===null){cr_native_check($html==='','no-template');}
   if($content==='images'&&$rows>0&&$tpl==='RATING_INLINE_STATIC'){cr_native_check(strpos($html,'Scenery')!==false&&strpos($html,'Quality')!==false,'custom image criteria rendered');}
   ++$cases;
  }
 }
}
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'native_cms_tempcode'=>true,'fixture_rating_rows'=>true,'site_closed'=>get_option('site_closed'),'diagnostics'=>array()),JSON_UNESCAPED_SLASHES)."\n";
