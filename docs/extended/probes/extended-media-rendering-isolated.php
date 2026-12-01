<?php
/** CLI actual Core media parent/helpers with synthetic services; no remote media or Flash execution. */
if(PHP_SAPI!=='cli'){exit(2);} $root=$argv[1]??dirname(__DIR__,3);$mode=$argv[2]??'fixed';$checks=0;$cases=0;$observed=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
function em_check($ok,$label){global $checks;if(!$ok){throw new RuntimeException($label);}++$checks;}
function cms_version_number(){return 10.0;}
function require_lang($name){}
function do_lang($name){return $name;}
function require_code($name){$GLOBALS['em_loaded'][]=$name;}
function get_member(){return 42;}
function has_privilege($member,$name){return false;}
function get_option($name){return $name==='attachment_default_width'?'640':'360';}
function _symbol_image_dims($args){return array(100,50);}
function get_webpage_meta_details($url){$GLOBALS['em_meta'][]=$url;return array('t_mime_type'=>'video/mp4');}
function get_file_extension($filename){return pathinfo($filename,PATHINFO_EXTENSION);}
function get_mime_type($ext,$safe){return 'application/octet-stream';}
function url_is_local($url){return false;}
function clean_file_size($size){return strval($size).' B';}
function comcode_to_tempcode($text,...$args){return new Tempcode($text);}
function do_template($name,$params){return new Tempcode($name,$params);}
class Tempcode{public $params;private $text;function __construct($text='',$params=array()){$this->text=$text;$this->params=$params;}function evaluate(){return $this->text;}function is_empty(){return $this->text==='';}function __toString(){return $this->evaluate();}}
class Hook_media_rendering_image_websafe{function render($url,$safe,$attributes,$admin=false,$member=null){return new Tempcode('fixture-image',array('URL'=>$url,'SAFE'=>$safe,'ATTRIBUTES'=>$attributes,'ADMIN'=>$admin,'MEMBER'=>$member));}}
$GLOBALS['em_loaded']=array();$GLOBALS['em_meta']=array();
require $root.'/sources/media_renderer.php';init__media_renderer();
require $root.'/sources_custom/hooks/systems/addon_registry/extended_media_rendering.php';require $root.'/sources_custom/hooks/systems/media_rendering/video_cnn.php';
$registry=new Hook_addon_registry_extended_media_rendering();em_check(count($registry->get_file_list())===4,'four payloads');foreach($registry->get_file_list() as $file){em_check(is_file($root.'/'.$file),'payload exists');}
em_check($registry->get_version()===10.0&&$registry->get_chmod_array()===array()&&$registry->get_chmod_array(true)===array(),'version/chmod');
em_check($registry->get_dependencies()===array('requires'=>array(),'recommends'=>array(),'conflicts_with'=>array()),'dependencies');
foreach(array('get_category','get_author','get_description','get_licence','get_default_icon') as $method){em_check(is_string($registry->$method())&&$registry->$method()!=='','registry text');}
em_check($registry->get_applicable_tutorials()===array()&&$registry->get_copyright_attribution()===array(),'registry arrays');
$hook=new Hook_media_rendering_video_cnn();em_check($hook instanceof Media_renderer_with_fallback,'actual Core parent');
em_check($hook->get_type_label()==='MEDIA_TYPE_video_cnn'&&$hook->get_media_type()===MEDIA_TYPE_VIDEO,'type metadata');
foreach(array('video/mp4','application/x-shockwave-flash','text/html','') as $mime){em_check($hook->recognises_mime_type($mime)===MEDIA_RECOG_PRECEDENCE_NONE,'URL-only recognition');++$cases;}
$urls=array('http://cnn.com/world/video/example.html'=>'example','https://www.cnn.com/2020/video/section/example.html'=>'section/example','https://edition.cnn.com/world/video/café.html'=>'café');
foreach($urls as $url=>$id){foreach(array(false,true) as $object){$input=$object?new Tempcode($url):$url;em_check($hook->recognises_url($input)===MEDIA_RECOG_PRECEDENCE_HIGH,'CNN recognition');
 $error=null;try{$thumb=$hook->get_video_thumbnail($input);}catch(Throwable $e){$error=$e;}
 if($mode==='baseline'){em_check($error instanceof ErrorException&&strpos($error->getMessage(),'Undefined array key 3')!==false,'thumbnail baseline');$observed[]=$error->getMessage();}
 else{if($error!==null){throw $error;}em_check($thumb==='http://i.cdn.turner.com/cnn/video/'.$id.'.214x122.jpg','correct captured path');}++$cases;
}}
if($mode==='baseline'){echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'checks'=>$checks,'cases'=>$cases,'diagnostics'=>$observed),JSON_UNESCAPED_SLASHES)."\n";exit;}
foreach(array('https://example.invalid/world/video/example.html','https://cnn.com.example.invalid/world/video/example.html','https://cnn.com/video/example.html','https://cnn.com/world/video/example.mp4','') as $url){em_check($hook->recognises_url($url)===MEDIA_RECOG_PRECEDENCE_NONE&&$hook->get_video_thumbnail($url)===null,'unmatched URL');++$cases;}
foreach($urls as $url=>$id){foreach(array(false,true) as $object){foreach(array(array(),array('width'=>'320','height'=>'180','description'=>'Fixture caption','mime_type'=>'video/mp4','filesize'=>'123')) as $attributes){
 $input=$object?new Tempcode($url):$url;$GLOBALS['MEDIA_MODE']=array(0);$ret=$hook->render($input,$input,$attributes,false,42);$p=$ret->params;
 em_check($ret->evaluate()==='MEDIA_VIDEO_CNN'&&$p['HOOK']==='video_cnn'&&$p['REMOTE_ID']===$id,'actual Core parameter mapping');
 em_check($p['URL']===$url&&$p['MIME_TYPE']==='video/mp4','URL/MIME mapping');
 em_check($p['WIDTH']===(isset($attributes['width'])?'320':'640')&&$p['HEIGHT']===(isset($attributes['height'])?'180':'360'),'dimension defaults');
 em_check($p['DESCRIPTION'] instanceof Tempcode&&$p['DESCRIPTION']->evaluate()===($attributes['description']??''),'description mapping');++$cases;
 $GLOBALS['MEDIA_MODE']=array(MEDIA_LOWFI);$low=$hook->render($input,$input,$attributes,false,42);
 em_check($low->evaluate()==='fixture-image'&&$low->params['URL']==='http://i.cdn.turner.com/cnn/video/'.$id.'.214x122.jpg','actual Core low-fi fallback');
 em_check($low->params['ATTRIBUTES']['framed']==='0'&&$low->params['ATTRIBUTES']['thumb']==='0','fallback image flags');++$cases;
}}}
$GLOBALS['MEDIA_MODE']=array(MEDIA_LOWFI);$GLOBALS['TEMPCODE_SETGET']['comcode__current_linking_context']='-';$ret=$hook->render(array_key_first($urls),array_key_first($urls),array());em_check($ret->params['ATTRIBUTES']['click_url']==='','explicit no-link context');++$cases;unset($GLOBALS['TEMPCODE_SETGET']);
$lang=parse_ini_file($root.'/lang_custom/EN/video_cnn.ini',true,INI_SCANNER_RAW)['strings'];em_check($lang['MEDIA_TYPE_video_cnn']==='Video from CNN','language');
$template=file_get_contents($root.'/themes/default/templates_custom/MEDIA_VIDEO_CNN.tpl');em_check(strpos($template,'.swf?')!==false&&strpos($template,'application/x-shockwave-flash')!==false,'legacy Flash template recorded');
echo json_encode(array('php'=>PHP_VERSION,'mode'=>$mode,'checks'=>$checks,'cases'=>$cases,'payload_files'=>4,'actual_core_media_parent_and_parameter_helpers'=>true,'diagnostics'=>array(),'limits'=>'Actual Core media parent/fallback/parameter mapper with named member/configuration/URL/meta/image/Comcode/template adapters. Stringable Tempcode fixture mirrors Core string conversion. No actual compiler, native CMS/FPM/browser/Flash/CNN requests, image decoding/writes or provider/security acceptance.'),JSON_UNESCAPED_SLASHES)."\n";
