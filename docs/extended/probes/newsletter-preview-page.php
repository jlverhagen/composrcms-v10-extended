<?php
if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))access_denied('I_ERROR');
try{$r=require '/home/composr/w15-newsletter-preview-live-20261211/newsletter-preview-controller.php';echo$r['html'];}catch(Throwable$e){$r=array('php'=>PHP_VERSION,'error'=>get_class($e),'message'=>$e->getMessage(),'file'=>$e->getFile(),'line'=>$e->getLine());$p='/home/composr/w15-newsletter-preview-live-20261211/page-error-php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.strval(time()).'.json';file_put_contents($p,json_encode($r,JSON_PRETTY_PRINT));echo'<pre>'.escape_html(json_encode($r)).'</pre>';}
