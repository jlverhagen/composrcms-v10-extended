<?php
/** Request-local audit containment only; never touches password_censor inputs or native services. */
class Hook_startup_w15_password_censor_1212
{
 public function run(){
  if(str_replace('-','_',get_page_name())!=='w15_password_censor_1212')return;
  if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))return;
  $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$GLOBALS['SITE_INFO']['no_email_output']='1';
 }
}
