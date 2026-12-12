<?php
/** Conditional owned form/late tripwire; native authorization and CSRF run first. */
class Hook_startup_w15_newsletter_token_1212
{
 public function run(){
  if(!running_script('index')||($_GET['keep_w15_token_audit']??'')!=='1212')return;
  $dir='/home/composr/w15-newsletter-token-live-20261212';$lease=json_decode(file_get_contents($dir.'/lease.json'),true);if(empty($lease['enabled']))return;
  require $dir.'/newsletter-token-form.php';
 }
}
