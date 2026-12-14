<?php
/** Native ordinary POST target, synthetic owned token rows; no auth/CSRF replacement. */
(function(){
 $dir=__DIR__;$v=strval(PHP_MAJOR_VERSION).strval(PHP_MINOR_VERSION);$mode=get_param_string('keep_w15_token_case');
 if(!in_array($mode,array('expired','mismatch'),true))throw new RuntimeException('Unknown owned token case');$key=$v.'-'.$mode;
 if($_SERVER['REQUEST_METHOD']==='POST'){
  file_put_contents($dir.'/unexpected-'.$key.'-'.strval(time()).'.json',json_encode(array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'case'=>$mode,'unexpected_after_native_filters'=>true),JSON_PRETTY_PRINT));throw new RuntimeException('Audit tripwire: token rejection reached startup');
 }
 if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member())||get_zone_name()!=='adminzone'||get_param_string('page')!=='admin-newsletter'||get_param_string('type')!=='import_subscribers')throw new RuntimeException('Actual owned admin form required');
 $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$GLOBALS['SITE_INFO']['no_email_output']='1';
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-multipart-reconcile-v2-live-20261212/preservation.php';if(in_array(false,$p['checks'],true))throw new RuntimeException('Preservation failed');
 $lease=json_decode(file_get_contents($dir.'/lease.json'),true);if(($lease['cases'][$key]??'')!=='ready'||is_file($dir.'/form-'.$key.'.json')||is_file($dir.'/token-'.$key.'.json'))throw new RuntimeException('Case form already generated');
 require_code('csrf_filter');if(!csrf_filter_active()||empty($GLOBALS['CSRF_TOKENS']))throw new RuntimeException('Native CSRF inactive');
 $db=$GLOBALS['SITE_DB'];$new=intval(get_option('csrf_token_expire_new'));$fresh=intval(get_option('csrf_token_expire_fresh'));if(!($fresh>0&&$new>$fresh))throw new RuntimeException('Used expiry must precede maximum cleanup age');
 $token=generate_csrf_token();$rows=$db->query_select('post_tokens',array('*'),array('token'=>$token));
 if(count($rows)!==1||$rows[0]['member_id']!==get_member()||$rows[0]['session_id']!==get_session_id()||$rows[0]['ip_address']!==get_ip_address()||$rows[0]['usage_tally']!==0||$rows[0]['generation_time']<time()-60)throw new RuntimeException('New native token witness invalid');
 $original=$rows[0];$change=($mode==='expired')?array('generation_time'=>time()-3600*$fresh-60,'usage_tally'=>1):array('member_id'=>7,'session_id'=>'w15_owned_other_session_'.$v.'_1212','ip_address'=>'192.0.2.1');
 $db->query_update('post_tokens',$change,array('token'=>$token),'',1);$rows=$db->query_select('post_tokens',array('*'),array('token'=>$token));if(count($rows)!==1||$rows[0]!==array_merge($original,$change))throw new RuntimeException('Only owned token fields may change');
 if($mode==='expired'&&!($rows[0]['generation_time']<time()-3600*$fresh&&$rows[0]['generation_time']>time()-3600*$new))throw new RuntimeException('Expiry fixture outside native window');
 if($mode==='mismatch'&&($rows[0]['member_id']===get_member()||$rows[0]['session_id']===get_session_id()||$rows[0]['ip_address']===get_ip_address()))throw new RuntimeException('All three native ownership checks must differ');
 file_put_contents($dir.'/token-'.$key.'.json',json_encode(array('token'=>$token,'original'=>$original,'owned_rows'=>$rows,'generation_time'=>time(),'case'=>$mode),JSON_PRETTY_PRINT));
 $meta=array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'case'=>$mode,'native_csrf_active'=>true,'native_generated_token'=>true,'owned_token_only'=>true,'expire_new_hours'=>$new,'expire_fresh_hours'=>$fresh,'usage_tally'=>$mode==='expired'?1:0,'expected_native_result'=>$mode==='expired'?'expired_used_token_warning_row_unchanged':'mismatched_token_warning_row_deleted','age_fixture'=>$mode==='expired','identity_fixture'=>$mode==='mismatch','alternate_owned_form'=>true);
 file_put_contents($dir.'/form-'.$key.'.json',json_encode($meta,JSON_PRETTY_PRINT));
 require_code('form_templates');$field=form_input_upload(make_string_tempcode('Owned token-case CSV'),new Tempcode(),'file',true,null,null,false,'csv');
 $url=get_base_url().'/adminzone/index.php?page=admin-newsletter&type=import_subscribers&lang=EN&keep_debug_tasks=1&keep_w15_token_audit=1212&keep_w15_token_case='.$mode;
 header('Content-Type: text/html; charset=utf-8');header("Content-Security-Policy: default-src 'none'; form-action 'self'; style-src 'unsafe-inline'");if(ob_get_level()>0)ob_clean();
 echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Owned token '.$mode.' PHP '.$v.'</title><h1>Owned token '.$mode.' PHP '.$v.'</h1><p>Synthetic owned token; actual native ordinary CSRF filter.</p><form method="post" enctype="multipart/form-data" action="'.escape_html($url).'"><input type="hidden" name="csrf_token" value="'.escape_html($token).'" /><input type="hidden" name="id" value="1" /><input type="hidden" name="level" value="4" /><input type="hidden" name="lang" value="EN" /><table>'.$field->evaluate().'</table><button type="submit">Submit owned token '.$mode.'</button></form></html>';exit();
})();
