<?php
/** Real page-access prerequisites for the independent unauthenticated HTTPS runner. */
return (function(){
    $checks=array();$check=function($ok,$n)use(&$checks){$checks[$n]=(bool)$ok;if(!$ok)throw new RuntimeException('Directory Protect: '.$n);};
    $check(addon_installed('directory_protect'),'addon_registered');$check(get_option('site_closed')==='1','site_closed');$check(get_value('last_insult_time')==='2147483647','bantr_paused');
    $check(hash_file('sha256',get_custom_file_base().'/text_custom/comcode_whitelist.txt')==='cbe9d24935e82aa39c129c1e13b933ee90f5dfeb79a1dd614796325c5cd834d5','whitelist_preserved');
    $guest=$GLOBALS['FORUM_DRIVER']->get_guest_id();$check(has_actual_page_access($guest,'w15_directory_public_1207',''),'native_guest_public_page_access');$check(!has_actual_page_access($guest,'w15_directory_private_1207','adminzone'),'native_guest_private_page_denial');$check(has_actual_page_access(get_member(),'w15_directory_private_1207','adminzone'),'native_actor_private_page_access');
    $p=dirname(get_custom_file_base()).'/w15-directory-protect-live-20261207';$m=json_decode(file_get_contents($p.'/fixtures.json'),true,512,JSON_THROW_ON_ERROR);$root=get_custom_file_base();
    $check(hash_file('sha256',$root.'/pages/comcode_custom/EN/w15_directory_public_1207.txt')===$m['public_page_sha256'],'owned_public_page_exact');$check(hash_file('sha256',$root.'/adminzone/pages/comcode_custom/EN/w15_directory_private_1207.txt')===$m['admin_page_sha256'],'owned_private_page_exact');$check(hash_file('sha256',$root.'/w15_directory_protect_1207/.htaccess')===$m['rewrite_sha256'],'owned_rewrite_exact');
    foreach($m['payloads']as$n=>$f)$check(hash_file('sha256',$root.'/w15_directory_protect_1207/'.$n)===$f['sha256'],'owned_file_'.$n);
    return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'checks'=>$checks,'scope'=>'Native installed addon/page-access helpers and fixture integrity; actual Guest HTTPS GET/HEAD/ranges/rewrite checked independently. No actor credentials/cookies exported.');
})();
