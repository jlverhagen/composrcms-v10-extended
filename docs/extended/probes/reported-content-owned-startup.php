<?php
/** Exact owned ordinary route: preserve native module/auth/forms, forbid non-framework SQL writes. */
class Hook_startup_w15_reported_content_1213
{
 public function run(){
  if(str_replace('-','_',get_page_name())!=='report_content')return;
  $id=$_POST['content_id']??($_GET['content_id']??'');$type=$_POST['content_type']??($_GET['content_type']??'');
  if(!in_array($id,array('site:w15_rc_1213_82','site:w15_rc_1213_83','site:w15_rc_1213_84','site:w15_rc_1213_85','2147483601'),true))return;
  if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))return;
  if(!in_array($type,array('comcode_page','news'),true))return;
  $GLOBALS['CONFIG_OPTIONS_CACHE']['stats_when_closed']=array('c_value'=>'0','_cached_string_value'=>'0');$GLOBALS['SITE_INFO']['no_email_output']='1';
  require '/home/composr/w15-reported-content-live-20261213/reported-content-route-witness.php';
 }
}
