<?php
/** Native GD on owned files; actual source with bootstrap and application services isolated. */
if(PHP_SAPI!=='cli'){exit(2);}
$root=$argv[1];$scratch=$argv[2];$mode=$argv[3]??'helpers';$checks=0;$cases=0;$failures=array();$writes=array();
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n){throw new ErrorException($s,0,$n,$f,$l);}return false;});
class FixtureStop extends Exception{}
function ck($v,$s){++$GLOBALS['checks'];if(!$v){throw new RuntimeException($s);}}
function tc($s,$f){++$GLOBALS['cases'];try{$f();}catch(Throwable$e){$GLOBALS['failures'][]=array('case'=>$s,'error'=>get_class($e).': '.$e->getMessage());}}
function stop_expected($f,$text){try{$f();throw new RuntimeException('expected controlled stop');}catch(FixtureStop$e){ck(strpos($e->getMessage(),$text)!==false,'controlled stop '.$text);}}
function extract_function($path,$name){$ts=token_get_all(file_get_contents($path));for($i=0;$i<count($ts);$i++){if(!is_array($ts[$i])||$ts[$i][0]!==T_FUNCTION){continue;}$j=$i+1;while(is_array($ts[$j])&&$ts[$j][0]===T_WHITESPACE){$j++;}if(!is_array($ts[$j])||$ts[$j][1]!==$name){continue;}$c='';$d=0;$o=false;for($j=$i;$j<count($ts);$j++){$t=$ts[$j];$c.=is_array($t)?$t[1]:$t;if($t==='{'){$d++;$o=true;}if($t==='}'){$d--;if($o&&$d===0){eval($c);return;}}}}throw new RuntimeException('missing function '.$name);}
function cms_version_number(){return 10.0;}function require_code($s){}function destrictify(){}function css_enforce($s){}
function get_member(){return 2;}function has_zone_access($m,$z){return $GLOBALS['allowed'];}
function warn_exit($s){throw new FixtureStop($s);}function intelligent_write_error($s){throw new FixtureStop('write '.$s);}
function get_option($s){return $s==='jpeg_quality'?'80':'10';}
function get_param_string($k,$d=null){$v=$_GET[$k]??$d;if(!is_string($v)){throw new FixtureStop('Invalid request');}return $v;}
function request_int($map,$k,$d){if(!isset($map[$k])){return $d;}if(!is_scalar($map[$k])||filter_var($map[$k],FILTER_VALIDATE_INT)===false){throw new FixtureStop('Invalid request');}return (int)$map[$k];}
function get_param_integer($k,$d=null){return request_int($_GET,$k,$d);}function post_param_integer($k,$d=null){return request_int($_POST,$k,$d);}
function get_file_extension($p){return strtolower(pathinfo($p,PATHINFO_EXTENSION));}
function _fix_corrupt_png_alpha($image,$path){}function png_compress($path,$lossy){}
function sync_file($path){$GLOBALS['writes'][]=$path;}function fix_permissions($path){}
foreach(array('cms_getimagesize','cms_imagecreatefrom','cms_imagesave')as$n){extract_function($root.'/sources/images.php',$n);}
function fixture_image($path,$width=32,$height=24,$format='png',$palette=false){$im=$palette?imagecreate($width,$height):imagecreatetruecolor($width,$height);$red=imagecolorallocate($im,255,0,0);$blue=imagecolorallocate($im,0,0,255);imagefilledrectangle($im,0,0,$width-1,$height-1,$red);imagefilledrectangle($im,(int)($width/2),0,$width-1,$height-1,$blue);if($palette){imagecolortransparent($im,$red);}if($format==='png'){imagepng($im,$path,0);}else{imagejpeg($im,$path,95);}return $path;}
if(!is_dir($scratch)){mkdir($scratch,0700,true);}chdir($scratch);$allowed=true;
$source=$root.'/data_custom/upload-crop/upload_crop_v1.2.php';
if (str_contains(file_get_contents($source), 'function thumbnail_editor_number(')) {
    require __DIR__.'/thumbnail-editor-217.php';
    exit(2);
}
// Keep the original checks for the historical W15 checkout.
if($mode==='helpers'){
 foreach(array('resizeImage','resizeThumbnailImage','getHeight','getWidth')as$n){extract_function($source,$n);}
 require $root.'/sources_custom/hooks/systems/addon_registry/thumbnail_editor.php';require $root.'/sources_custom/hooks/systems/cleanup/image_thumbs.php';
 tc('registry cleanup template',function()use($root){$r=new Hook_addon_registry_thumbnail_editor();ck(count($r->get_file_list())===9,'nine files');foreach($r->get_file_list()as$p){ck(is_file($root.'/'.$p),'payload exists');}ck($r->get_dependencies()['requires']===array('GD'),'GD dependency');ck((new Hook_image_thumbs())->info()===null,'manual cleanup disabled');$tpl=file_get_contents($root.'/themes/default/templates_custom/MEDIA_IMAGE_WEBSAFE.tpl');ck(strpos($tpl,'$HAS_ZONE_ACCESS,adminzone')!==false&&strpos($tpl,'upload_crop_v1.2.php')!==false,'template gate static only');});
 foreach(array('png','jpg')as$format){foreach(array(0.5,1.0,1.5)as$scale){tc('native resize '.$format.' '.$scale,function()use($format,$scale){$p=fixture_image('resize.'.$format,32,24,$format);resizeImage($p,32,24,$scale);ck(getWidth($p)===(int)ceil(32*$scale)&&getHeight($p)===(int)ceil(24*$scale),'native encoded dimensions');ck(cms_imagecreatefrom($p) instanceof GdImage,'native decode');});}}
 foreach(array('png','jpg')as$format){foreach(array(0.5,1.0,1.5)as$scale){tc('native crop destination '.$format.' '.$scale,function()use($format,$scale){$p=fixture_image('source.'.$format,32,24,$format);$before=hash_file('sha256',$p);$out='thumb.'.$format;resizeThumbnailImage($out,$p,8,8,20,4,$scale);ck(is_file($out)&&hash_file('sha256',$p)===$before,'crop preserves original and writes thumbnail');ck(getWidth($out)===(int)ceil(8*$scale)&&getHeight($out)===(int)ceil(8*$scale),'crop dimensions');$im=cms_imagecreatefrom($out);$rgb=imagecolorsforindex($im,imagecolorat($im,0,0));ck($rgb['blue']>200&&$rgb['red']<30,'native crop pixel');});}}
 tc('palette source',function(){$p=fixture_image('palette.png',32,24,'png',true);resizeImage($p,32,24,0.5);ck(getWidth($p)===16,'palette conversion');});
 file_put_contents('bad.png','not an image');
 foreach(array('missing.png','bad.png')as$p){foreach(array('getWidth','getHeight')as$f){tc('invalid metadata '.$f.' '.$p,function()use($p,$f){stop_expected(function()use($p,$f){$f($p);},'Invalid source image');});}tc('invalid decode '.$p,function()use($p){stop_expected(function()use($p){resizeImage($p,8,8,1);},'Invalid source image');});}
 foreach(array(array(0,8,1),array(8,0,1),array(-1,8,1),array(8,8,0),array(8,8,-1),array(8,8,INF),array(8,8,NAN))as$tuple){foreach(array(false,true)as$crop){tc('invalid dimensions '.json_encode(array($tuple[0],$tuple[1],is_finite((float)$tuple[2])?$tuple[2]:'nonfinite',$crop)),function()use($tuple,$crop){stop_expected(function()use($tuple,$crop){if($crop){resizeThumbnailImage('unused.png','bad.png',$tuple[0],$tuple[1],0,0,$tuple[2]);}else{resizeImage('bad.png',$tuple[0],$tuple[1],$tuple[2]);}},'Invalid image dimensions');});}}
}else{
 tc('endpoint '.$mode,function()use($source,$mode,$scratch){
  foreach(array('uploads/attachments','uploads/attachments_thumbs')as$d){if(!is_dir($d)){mkdir($d,0700,true);}}
  $p=fixture_image('uploads/attachments/source.png',$mode==='large_get'?1200:32,24);
  $_GET=array('file'=>$p,'thumb'=>'uploads/attachments_thumbs/thumb.png','thumb_width'=>'10','thumb_height'=>'10');$_POST=array();$_SERVER['SCRIPT_NAME']='/data_custom/upload-crop/upload_crop_v1.2.php';$_SERVER['QUERY_STRING']='fixture=1';
  $expected=null;
  if($mode==='denied'){$GLOBALS['allowed']=false;$expected='Security error';}
  if($mode==='missing_file_param'){unset($_GET['file']);$expected='Security error';}
  if($mode==='missing_thumb_param'){unset($_GET['thumb']);$expected='Security error';}
  if($mode==='array_file'){$_GET['file']=array('bad');$expected='Invalid request';}
  if($mode==='bad_path'){$_GET['file']='elsewhere/source.png';$expected='Security error';}
  if($mode==='traversal'){$_GET['thumb']='uploads/attachments_thumbs/../thumb.png';$expected='Security error';}
  if($mode==='missing_source'){$_GET['file']='uploads/attachments/absent.png';$expected='Invalid source image';}
  if($mode==='corrupt_source'){file_put_contents($p,'corrupt');$expected='Invalid source image';}
  if($mode==='default_size'){unset($_GET['thumb_width'],$_GET['thumb_height']);}
  if($mode==='zero_thumb'){$_GET['thumb_width']='0';$expected='Invalid thumbnail dimensions';}
  if($mode==='negative_thumb'){$_GET['thumb_height']='-2';$expected='Invalid thumbnail dimensions';}
  if(in_array($mode,array('crop','zero_crop','missing_crop','array_crop'),true)){$_POST=array('upload_thumbnail'=>'Save','x1'=>'20','y1'=>'4','x2'=>'28','y2'=>'12','w'=>'8','h'=>'8');}
  if($mode==='zero_crop'){$_POST['w']='0';$expected='Invalid crop dimensions';}
  if($mode==='missing_crop'){unset($_POST['w']);$expected='Invalid crop dimensions';}
  if($mode==='array_crop'){$_POST['w']=array('bad');$expected='Invalid request';}
  if($mode==='partial_preview'){$_POST=array('w'=>'8');}
  if($mode==='post_size'){$_POST=array('thumb_width'=>'12','thumb_height'=>'12');}
  $code=file_get_contents($source);$marker="require_code('developer_tools');";ck(strpos($code,$marker)!==false,'bootstrap marker');$code='<?php '.substr($code,strpos($code,$marker));$rewritten='';foreach(token_get_all($code)as$t){$rewritten.=is_array($t)?($t[0]===T_EXIT?'throw new FixtureStop':$t[1]):$t;}
  $level=ob_get_level();ob_start();try{eval('?>'.$rewritten);$html=ob_get_contents();if($expected!==null){throw new RuntimeException('expected endpoint stop '.$expected);}ck(strpos($html,'Thumbnail generator')!==false,'endpoint HTML');if($mode==='crop'){ck(is_file('uploads/attachments_thumbs/thumb.png'),'destination exists');ck(getimagesize($p)[0]===32&&getimagesize('uploads/attachments_thumbs/thumb.png')[0]===10,'native endpoint crop destination');}if($mode==='large_get'){ck(getimagesize($p)[0]===800,'known original resized on GET, not correctness acceptance #217');}if($mode==='partial_preview'){ck(strpos($html,'"height":0')!==false,'normalized partial preview');}}catch(FixtureStop$e){ck($expected!==null&&strpos($e->getMessage(),$expected)!==false,'expected endpoint stop');}finally{while(ob_get_level()>$level){ob_end_clean();}}
 });
}
echo json_encode(array('php'=>PHP_VERSION,'gd'=>gd_info()['GD Version'],'mode'=>$mode,'assertions'=>$checks,'cases'=>$cases,'failures'=>$failures,'limits'=>'Native GD/PNG/JPEG on owned disposable files; actual addon function bodies and endpoint with bootstrap removed and exit replaced by fixture exception. Actual extracted Core image metadata/load/save with PNG repair/compression, sync/permissions and CMS request/auth/UI adapters isolated. No real CMS/FPM/browser/jQuery/attachment authorization/CSRF/path or data/format-preservation security acceptance. GET source rewrite remains known #217.'),JSON_PRETTY_PRINT)."\n";exit(count($failures)?1:0);
