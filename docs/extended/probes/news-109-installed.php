<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'points31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['newsletter_no_members','simplified_emails','better_mail','seed','daily','again','backlog','repeat','render','confirm'],true)) exit('isolation');
$probe = new mysqli('localhost','fixture','','fresh');
if ($probe->query('SELECT @@datadir,@@skip_networking')->fetch_row() !== [$dir.'/db/','1']) exit('database');
$probe->close();
chdir(__DIR__);
$FILE_BASE = __DIR__;
$RELATIVE_PATH = '';
$EXTERNAL_CALL = true;
ob_start();
require __DIR__.'/sources/global.php';
$db = $GLOBALS['SITE_DB'];
foreach ([$db,$GLOBALS['FORUM_DB']] as $conn) {
    $info = $conn->query('SELECT DATABASE() AS dbname, @@datadir AS basepath')[0];
    if ($info['dbname'] !== 'fresh' || $info['basepath'] !== $dir.'/db/' || $conn->get_table_prefix() !== 'cms_') exit('database');
}


function early($ok,$label) {
    if (!$ok) throw new RuntimeException($label);
}
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) {
    if (error_reporting() & $n) throw new ErrorException($s,0,$n,$f,$l);
    return false;
});
try {
    require_code('failure');
    set_throw_errors();
    require_code('notifications');
    $GLOBALS['NOTIFICATIONS_ON'] = false;
    early(get_option('site_closed')==='1','closed');
    foreach (['files','files2','abstract_file_manager','addons','addons2'] as $code) require_code($code);
    require_lang('addons');
    $registered = fn($id) => $db->query_select_value_if_there('addons','addon_name',['addon_name'=>$id]);
    if (!in_array($phase,['seed','daily','again','backlog','repeat','render','confirm'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['newsletter_no_members','simplified_emails','better_mail'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }


        foreach (['cns_members','cns_members_action','cns_members_action2','newsletter','hooks/systems/cron/newsletter_no_members'] as $code) require_code($code);
        early(addon_installed('newsletter') && addon_installed('unvalidated'),'dependencies');
        $state=$dir.'/newsletter.json';
        $emails=['new@fresh.invalid','old@fresh.invalid','pending@fresh.invalid','review@fresh.invalid','reader@fresh.invalid'];
        $people=fn()=>$db->query_select('newsletter_subscribers',['*'],null,'ORDER BY id');
        $links=fn()=>$db->query_select('newsletter_subscribe',['*'],null,'ORDER BY email,newsletter_id');
        if ($phase==='seed') {
            early(!$people() && !$links() && !file_exists($state),'empty');
            $one=add_newsletter('W15Alpha','List one');
            $two=add_newsletter('W15Beta','List two');
            foreach ($emails as $i=>$email) {
                if ($i<4) {
                    cns_make_member('W15Test'.$i,bin2hex(random_bytes(20)),$email,[],null,null,null,[],validated:$i===3?0:1,join_time:time()-($i===1?172800:180),allow_emails:0,allow_emails_from_staff:0,validated_email_confirm_code:$i===2?'waiting':'');
                }
                basic_newsletter_join($email,4,'EN',false,$one);
                $db->query_insert('newsletter_subscribe',['newsletter_id'=>$two,'email'=>$email,'the_level'=>2]);
            }
            early(count($people())===5 && count($links())===10,'population');
            file_put_contents($state,json_encode([hash('sha256',serialize($people())),$links(),$one]));
        } else {
            [$hash,$initial,$one]=json_decode(file_get_contents($state),true);
            if (in_array($phase,['daily','again','backlog','repeat'])) {
                $all=in_array($phase,['backlog','repeat']);
                early(get_param_integer('backlog',0)===(int)$all,'mode');
                (new Hook_cron_newsletter_no_members())->run();
                $keep=array_slice($emails,$all?2:1);
                early($links()===array_values(array_filter($initial,fn($r)=>in_array($r['email'],$keep,true))),'links '.count($links()));
                early(hash('sha256',serialize($people()))===$hash,'identities');
            } else {
                require_code('config2');
                require_code('mail');
                early(function_exists('non_overridden__mail_wrap'),'mail override');
                foreach (['use'=>'1','host'=>'127.0.0.1','port'=>'25252','username'=>'','password'=>''] as $key=>$value) set_option('smtp_sockets_'.$key,$value);
                early(get_option('smtp_sockets_host')==='127.0.0.1' && get_option('smtp_sockets_port')==='25252','loopback');
                $GLOBALS['SITE_INFO']['no_email_output']='0';
                if ($phase==='render') {
                    early(mail_wrap('W15 café','[b]W15Body[/b]',['reader@fresh.invalid'],['Reader'],'sender@fresh.invalid','Sender',1,null,true,bypass_queue:true),'mail');
                } else {
                    basic_newsletter_join('confirm@fresh.invalid',4,'EN',true,$one,'W15Confirm');
                    $code=$db->query_select_value('newsletter_subscribers','code_confirm',['email'=>'confirm@fresh.invalid']);
                    early($code>0,'confirmation');
                    file_put_contents($dir.'/confirmation.sha',hash('sha256',strval($code)));
                }
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
