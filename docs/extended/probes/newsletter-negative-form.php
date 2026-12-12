<?php
/** Alternate owned forms; do not replace native request/auth/CSRF/controller services. */
(function(){
 $dir=__DIR__;$v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$mode=get_param_string('keep_w15_negative_case');
 if(!in_array($mode,array('unknown','empty','member','guest'),true))throw new RuntimeException('Unknown owned case');
 $key=$v.'-'.$mode;
 if($_SERVER['REQUEST_METHOD']==='POST'){
  $f=$dir.'/unexpected-'.$key.'-'.strval(time()).'.json';file_put_contents($f,json_encode(array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'case'=>$mode,'member'=>get_member(),'unexpected_after_native_filters'=>true),JSON_PRETTY_PRINT));
  throw new RuntimeException('Audit tripwire: negative POST reached startup after native authorization/CSRF');
 }
 if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())||get_zone_name()!=='adminzone'||get_param_string('page')!=='admin-newsletter'||get_param_string('type')!=='import_subscribers')throw new RuntimeException('Owned admin form route required');
 $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$GLOBALS['SITE_INFO']['no_email_output']='1';
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';if(in_array(false,$p['checks'],true))throw new RuntimeException('Preservation failed');
 $lease=json_decode(file_get_contents($dir.'/lease.json'),true);if(($lease['cases'][$key]??'')!=='ready')throw new RuntimeException('Case already completed');
 require_code('csrf_filter');if(!csrf_filter_active()||empty($GLOBALS['CSRF_TOKENS']))throw new RuntimeException('Native CSRF must be active');
 $url=get_base_url().'/adminzone/index.php?page=admin-newsletter&type=import_subscribers&lang=EN&keep_debug_tasks=1&keep_w15_negative_audit=1212&keep_w15_negative_case='.$mode;
 $token='';if($mode==='unknown'){$token='w15_owned_unknown_'.$v.'_1212';if($GLOBALS['SITE_DB']->query_select('post_tokens',array('token'),array('token'=>$token))!==array())throw new RuntimeException('Synthetic unknown token already exists');}
 if($mode==='member'||$mode==='guest'){$token=generate_csrf_token();$url.='&keep_su='.($mode==='member'?'w15_bankr_1205':'Guest').'&keep_su_strict=1';}
 $meta=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'case'=>$mode,'native_csrf_active'=>true,'token_mode'=>($mode==='member'||$mode==='guest')?'native_generated_admin_token':$mode,'target_strict_su'=>($mode==='member'||$mode==='guest'),'expected_actor'=>$mode==='member'?'w15_bankr_1205':($mode==='guest'?'Guest':'administrator'),'alternate_owned_form'=>true);
 $f=$dir.'/form-'.$key.'.json';if(is_file($f))$f.='.'.strval(time());file_put_contents($f,json_encode($meta,JSON_PRETTY_PRINT));
 if($mode==='member'||$mode==='guest')file_put_contents($dir.'/token-'.$key.'.json',json_encode(array('token'=>$token,'rows'=>$GLOBALS['SITE_DB']->query_select('post_tokens',array('*'),array('token'=>$token))),JSON_PRETTY_PRINT));
 require_code('form_templates');$field=form_input_upload(make_string_tempcode('Owned negative CSV'),new Tempcode(),'file',true,null,null,false,'csv');
 header('Content-Type: text/html; charset=utf-8');header("Content-Security-Policy: default-src 'none'; form-action 'self'; style-src 'unsafe-inline'");if(ob_get_level()>0)ob_clean();
 echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Owned negative '.$mode.' PHP '.$v.'</title><h1>Owned negative '.$mode.' PHP '.$v.'</h1><p>Alternate owned form posting to native ordinary authorization/CSRF gates.</p><form method="post" enctype="multipart/form-data" action="'.escape_html($url).'"><input type="hidden" name="csrf_token" value="'.escape_html($token).'" /><input type="hidden" name="id" value="1" /><input type="hidden" name="level" value="4" /><input type="hidden" name="lang" value="EN" /><table>'.$field->evaluate().'</table><button type="submit">Submit owned negative '.$mode.'</button></form></html>';exit();
})();
