<?php
/** Owned synthetic PNG fixture, no CMS bootstrap or client-selected file access. */
$v=$_GET['v']??'';$run=$_GET['run']??'';
if(!in_array($v,array('82','83','84','85'),true)||!ctype_digit($run)||intval($run)<1||intval($run)>10){http_response_code(404);exit();}
file_put_contents('/home/composr/w15-remote-grabber-live-20261213/http-requests.jsonl',json_encode(array('php'=>PHP_VERSION,'method'=>$_SERVER['REQUEST_METHOD'],'v'=>$v,'run'=>intval($run)))."\n",FILE_APPEND|LOCK_EX);
header('Content-Type: image/png');header('Content-Disposition: inline; filename="owned.png"');header('Cache-Control: no-store');header('Content-Length: '.strval(filesize(__DIR__.'/source.png')));
if($_SERVER['REQUEST_METHOD']!=='HEAD')readfile(__DIR__.'/source.png');
