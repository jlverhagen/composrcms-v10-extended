<?php
/** Native published-payload and hook-discovery checks; no import/send invoked. */
if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))access_denied('I_ERROR');
return(function(){
 $checks=array();$ck=function($v,$n)use(&$checks){$checks[$n]=(bool)$v;if(!$v)throw new RuntimeException('Newsletter guards: '.$n);};
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-guards-resume-live-20261211/preservation.php';$ck($p['snapshot_keys']===76&&!in_array(false,$p['checks'],true),'full76_before');
 require_code('extended_version');$ck(extended_distribution_version()==='2026.12.1-alpha.29','published_alpha29');
 $expected=json_decode(file_get_contents(__DIR__.'/expected.json'),true,512,JSON_THROW_ON_ERROR);$ck(hash_file('sha256',get_file_base().'/imports/addons/newsletter.tar')===$expected['archive_sha256'],'published_archive');
 require_code('hooks/systems/addon_registry/newsletter');$files=(new Hook_addon_registry_newsletter())->get_file_list();sort($files);$names=array_keys($expected['payloads']);sort($names);$ck($files===$names&&count($names)===57,'exact_registry_ownership');
 foreach($expected['payloads']as$name=>$hash)$ck(is_file(get_file_base().'/'.$name)&&hash_file('sha256',get_file_base().'/'.$name)===$hash,'published_payload_'.$name);
 foreach($expected['added']as$name){$path=get_file_base().'/'.$name;$ck(fileowner($path)===1003&&filegroup($path)===1003&&(fileperms($path)&0777)===0644,'new_guard_owner_mode_'.$name);}
 $hooks=find_all_hooks('modules','admin_newsletter');$ck(!array_key_exists('index',$hooks)&&!array_key_exists('.htaccess',$hooks),'directory_guards_not_hooks');
 $GLOBALS['W15_NUSEARCH_HELPER_PHASE']='accept';$p=require '/home/composr/w15-newsletter-guards-resume-live-20261211/preservation.php';$ck(!in_array(false,$p['checks'],true),'full76_after');
 return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$GLOBALS['W15_NEWSLETTER_GUARDS_PHASE']??'test','checks'=>$checks,'payloads'=>57,'added_guards'=>2,'scope'=>'Actual installed registry, exact published file hashes, new guard ownership/modes and native hook discovery. Native preservation helper before/after. No subscriber/import/controller POST/mail/send/scheduling or full addon feature acceptance. Ordinary browser import-form GET is recorded separately.');
})();
