<?php
/** Actual staged endpoint and native cookie/GD with synthetic private _config.php only. */
if(PHP_SAPI!=='cli')exit(2);
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
$root=$argv[1];$guest=$argv[2]==='1';$blank=$argv[3]==='1';$_GET=array('session_id'=>'W15-NOT-A-REAL-SESSION-1209','session_expiry_time'=>'0','guest_session'=>$guest?'1':'0');$before=time();
ob_start();require $root.'/data_custom/multi_domain_login.php';$png=ob_get_clean();$after=time();$decoded=imagecreatefromstring($png);
$checks=array('native_setcookie_success'=>$test===true,'native_png'=>substr($png,0,8)==="\x89PNG\r\n\x1a\n",'one_pixel'=>imagesx($decoded)===1&&imagesy($decoded)===1,'transparent'=>imagecolorsforindex($decoded,imagecolorat($decoded,0,0))['alpha']===127,'expiry_semantics'=>$guest?($timeout>=$before+61&&$timeout<=$after+61):$timeout===0,'synthetic_cookie_name'=>get_session_cookie()==='w15_fixture_cookie','configured_path'=>get_cookie_path()===($blank?null:'/'));
echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'passed'=>!in_array(false,$checks,true),'guest'=>$guest,'blank_path'=>$blank,'scope'=>'Actual endpoint/native PHP cookies/GD; private synthetic config, no real site bootstrap/session or FPM/browser acceptance.'))."\n";exit(in_array(false,$checks,true)?1:0);
