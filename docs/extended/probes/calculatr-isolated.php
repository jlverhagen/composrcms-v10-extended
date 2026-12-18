<?php
/** CLI-only calculatr renderer compatibility. CMS JS/escaping calls use named adapters.
 * Generated JavaScript is inspected as text; never executed here.
 */
if(PHP_SAPI!=='cli'){exit(2);}
error_reporting(E_ALL);
set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
$root=$argv[1]??dirname(__DIR__,3);$mode=$argv[2]??'fixed';$checks=0;$diagnostics=array();
function check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}$checks++;}
function cms_version_number(){return 10.0;}
define('I_UNDERSTAND_SQL_INJECTION',1);define('I_UNDERSTAND_XSS',2);define('I_UNDERSTAND_PATH_INJECTION',4);
function i_solemnly_declare($flags){check($flags===7,'declaration flags');}
function require_javascript($name){check($name==='checking','JS dependency');}
function escape_html($text){return htmlspecialchars($text,ENT_QUOTES,'UTF-8');}
function render_calculator($root,$map){
 ob_start();try{require $root.'/sources_custom/miniblocks/main_calculator.php';return ob_get_contents();}finally{ob_end_clean();}
}
require $root.'/sources_custom/hooks/systems/addon_registry/calculatr.php';
$r=new Hook_addon_registry_calculatr();
check(count($r->get_file_list())===2,'two payloads');
foreach($r->get_file_list() as $file){check(is_file($root.'/'.$file),'payload exists');}
check($r->get_version()===10.0 && $r->get_chmod_array()===array(),'registry metadata');
check($r->get_dependencies()===array('requires'=>array(),'recommends'=>array(),'conflicts_with'=>array()),'no dependencies');
foreach(array('get_author','get_licence','get_category','get_description','get_default_icon') as $method){check(is_string($r->$method()) && $r->$method()!=='','registry text');}
$cases=array(
 array('message'=>'Result: xxx','equation'=>'this.Amount*this.Quantity','Amount'=>'Amount','Quantity'=>'Quantity'),
 array('message'=>'Result: xxx','equation'=>'Math.pow(this.Value,2)','Value'=>'Value'),
 array('message'=>'café xxx','equation'=>'this.Value+1','Value'=>'café & <label> "quoted"'),
 array('message'=>'Result xxx','equation'=>'0'),
 array('message'=>'','equation'=>'','Value'=>''),
 array('message'=>'Result xxx','equation'=>'this.Value/2','Value'=>'Value','block'=>'main_calculator','cache'=>'1'),
 array('message'=>'Result xxx','equation'=>'this.Value/2','Value'=>'Value','BLOCK'=>'main_calculator','CACHE'=>'1'),
);
if($mode!=='baseline'){
 $cases[]=array('message' => "Owner's \"total\" & <label> xxx\nCafé \\ &lt; </script>", 'equation' => "Math.pow(this.Value,2)\n / 2 /* 'quoted' \"text\" & </script> */", 'Value' => 'Value');
}
$ids=array();
foreach($cases as $index=>$map){
 $html=render_calculator($root,$map);
 check(strpos($html,'<form ')===0 && substr($html,-8)==="</form>\n",'form wrapper');
 if($mode==='baseline'){
  check(strpos($html,"var equation='".str_replace('math.','Math.',strtolower($map['equation']))."';")!==false,'equation casing');
 }else{
  $equation=str_replace('math.','Math.',strtolower($map['equation']));
  check(strpos($html,'data-equation="'.escape_html($equation).'"')!==false,'escaped equation');
  check(strpos($html,'data-message="'.escape_html($map['message']).'"')!==false,'escaped message');
  check(substr_count($html,'</script>')===1,'one script boundary');
  check(strpos($html,"this.getAttribute('data-message').replace(")!==false,'message read as data');
 }
 check(strpos($html,'value="Calculate"')!==false && strpos($html,'check_form(this.form)')!==false,'button validation');
 preg_match('/function calculate_sum_([a-z0-9_]+)\\(elements(?:, equation)?\\)/',$html,$match);
 check(isset($match[1]),'unique function name');$ids[]=$match[1];
 check(strpos($html,"calculate_sum_".$match[1].($mode==='baseline'?"(this.form.elements)":"(this.form.elements, this.getAttribute('data-equation'))"))!==false,'matching onclick function');
 $fields=0;
 foreach($map as $key=>$value){
  $key=strtolower($key);if(in_array($key,array('message','equation','block','cache'))){continue;}$fields++;
  check(strpos($html,'id="'.escape_html($key).'" name="'.escape_html($key).'"')!==false,'lowercase field name');
  check(strpos($html,'<label class="field_title" for="'.escape_html($key).'">'.escape_html($value).'</label>')!==false,'escaped field label');
 }
 check(substr_count($html,'type="text"')===$fields,'only configured fields');
 check(strpos($html,'id="cache"')===false && strpos($html,'id="block"')===false,'reserved metadata omitted');
}
check(count($ids)===count(array_unique($ids)),'repeated renders use different functions');
foreach(array('empty'=>array(),'missing-message'=>array('equation'=>'0'),'missing-equation'=>array('message'=>'Result xxx'),'null-message'=>array('message'=>null,'equation'=>'0'),'null-equation'=>array('message'=>'Result xxx','equation'=>null)) as $name=>$map){
 try{$html=render_calculator($root,$map);check(($mode==='baseline' && $name==='null-message') ? strpos($html,'<form ')===0 : $html==='','incomplete configuration omitted '.$name);}
 catch(Throwable $e){if($mode!=='baseline'){throw $e;}$diagnostics[$name]=array('class'=>get_class($e),'message'=>$e->getMessage(),'line'=>$e->getLine());}
}
if($mode==='baseline'){check(count($diagnostics)===4,'four baseline configuration diagnostics');}
echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'checks'=>$checks,'valid_configurations'=>count($cases),'incomplete_configurations'=>5,'diagnostics'=>$diagnostics),JSON_UNESCAPED_SLASHES)."\n";
