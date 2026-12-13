<?php
/** Scope only this owned page or the leased native Purrrr confirm request; never rewrite POST/services. */
class Hook_startup_w15_purrrr_1212
{
 public function run(){
  $owned=str_replace('-','_',get_page_name())==='w15_purrrr_1212';$confirm=false;
  if(($_SERVER['REQUEST_METHOD']??'')==='POST'&&get_param_string('type','')==='confirm_local_addon')foreach($_POST as$key=>$value)if(is_string($value)&&$value==='sources_custom/hooks/systems/addon_registry/purrrr.php')$confirm=true;
  if(!$owned&&!$confirm)return;if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))return;
  if($confirm){$dir='/home/composr/w15-purrrr-live-20261212';$lease=json_decode(file_get_contents($dir.'/install-lease.json'),true);if(empty($lease['enabled']))return;
   if(intval($GLOBALS['SITE_DB']->query_select_value('sitemap_cache','COUNT(*)'))===0)throw new RuntimeException('Purrrr audit: do not trigger fresh full sitemap build');
   file_put_contents($dir.'/installer-containment.json',json_encode(array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'native_confirm'=>true,'post_unchanged'=>true,'stats_off_request_local'=>true,'delivery_off_request_local'=>true)));
  }
  $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$GLOBALS['SITE_INFO']['no_email_output']='1';
 }
}
