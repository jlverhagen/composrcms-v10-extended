<?php
/** Actual standalone copy function, owned filesystem only; no CMS bootstrap. */
if(PHP_SAPI!=='cli')exit(2);
error_reporting(E_ALL);set_error_handler(function($n,$s,$f,$l){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$f,$l);return false;});
$s=file_get_contents($argv[1]);$pos=strpos($s,'function upgrader2_copy_in_file(');if($pos===false)throw new RuntimeException('Missing actual extraction function');eval(substr($s,$pos));
$FILE_BASE=$argv[2];if(file_exists($FILE_BASE))throw new RuntimeException('Fresh owned directory required');mkdir($FILE_BASE,0700,true);mkdir($FILE_BASE.'/data_custom');
$checks=0;$cases=array();function ck($v,$n){++$GLOBALS['checks'];if(!$v)throw new RuntimeException($n);}
$stream=fopen('php://temp','w+b');$payload="<?php return; ?>\n";fwrite($stream,'prefix'.$payload.'suffix');
$path=$FILE_BASE.'/data_custom/errorlog.php';
foreach(array('existing'=>"<?php return; ?>\nowned-old\n",'empty'=>'')as$name=>$old){
 file_put_contents($path,$old);$st=stat($path);upgrader2_copy_in_file('data_custom/errorlog.php',$stream,6,strlen($payload));clearstatcache();ck(file_get_contents($path)===$old,$name.' contents preserved');ck(stat($path)['ino']===$st['ino'],$name.' inode preserved');$cases[]=$name;
}
unlink($path);upgrader2_copy_in_file('data_custom/errorlog.php',$stream,6,strlen($payload));ck(file_get_contents($path)===$payload,'missing log provisioned');ck((fileperms($path)&0777)===0644,'protected regular mode');$cases[]='missing';
file_put_contents($FILE_BASE.'/owned-target','owned target');unlink($path);symlink($FILE_BASE.'/owned-target',$path);upgrader2_copy_in_file('data_custom/errorlog.php',$stream,6,strlen($payload));ck(is_link($path)&&file_get_contents($path)==='owned target','existing link not overwritten');$cases[]='symlink';
unlink($path);symlink($FILE_BASE.'/absent-target',$path);upgrader2_copy_in_file('data_custom/errorlog.php',$stream,6,strlen($payload));ck(is_link($path)&&!file_exists($FILE_BASE.'/absent-target'),'broken link not followed');$cases[]='broken-link';
upgrader2_copy_in_file('data_custom/other.php',$stream,6,strlen($payload));ck(file_get_contents($FILE_BASE.'/data_custom/other.php')===$payload,'ordinary extraction');file_put_contents($FILE_BASE.'/data_custom/other.php','old');upgrader2_copy_in_file('data_custom/other.php',$stream,6,strlen($payload));ck(file_get_contents($FILE_BASE.'/data_custom/other.php')===$payload,'ordinary replacement');$cases[]='ordinary';
fclose($stream);echo json_encode(array('php'=>PHP_VERSION,'checks'=>$checks,'cases'=>$cases,'source_sha256'=>hash_file('sha256',$argv[1]),'scope'=>'Actual upgrader2_copy_in_file function from candidate source, isolated owned filesystem and in-memory archive stream. No installed upgrade, CMS/FPM/browser/FTP or addon ownership routing acceptance. Owned files retained.'))."\n";
