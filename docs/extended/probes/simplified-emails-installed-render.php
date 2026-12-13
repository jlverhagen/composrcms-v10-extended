<?php
$stock=$phase==='pre';
if(!$stock){
    $files=json_decode(file_get_contents(__DIR__.'/expected.json'),true);
    $ck(count($files)===3,'three_files');
    foreach($files as $n=>$h)$ck(hash_file('sha256',get_file_base().'/'.$n)===$h,'payload_'.$n);
}
$settings=$db->query_select('config',['*']);
$table=get_table_prefix().'config';
$db->query('CREATE TEMPORARY TABLE '.$table.' AS SELECT * FROM '.$table);
try {
    $ddl=$db->query('SHOW CREATE TABLE '.$table);
    $ck(str_contains(implode(' ',array_values($ddl[0])),'CREATE TEMPORARY TABLE')&&$settings===$db->query_select('config',['*']),'settings_copy');
    set_error_handler(function($no,$msg,$file,$line){
        if(!(error_reporting()&$no))return false;
        throw new ErrorException($msg,0,$no,$file,$line);
    });
    require_code('mail');
    require_code('site');
    require_code('comcode');
    require_code('web_resources');
    require_code('media_renderer');
    $lang=user_lang();
    $themeSite=$GLOBALS['FORUM_DRIVER']->get_theme('',get_member());
    $ck($themeSite==='News_Site','site_theme');
    $ck($GLOBALS['SITE_INFO']['no_email_output']==='1','no_output');
    require_css('email');
    $cases=['plain'=>'Hello','bold'=>'[b]Bold[/b]','unicode'=>'Café & tea','lines'=>"First\nSecond"];
    foreach(['default',$themeSite] as $theme){
        foreach($cases as $case=>$body){
            $key=$theme.'_'.$case;
            $marker='W15_'.strtoupper($key).'_END';
            $raw=$marker.' '.$body;
            $subject=do_template('MAIL_SUBJECT',['SUBJECT_LINE'=>'Title <probe> & '.$key],$lang,false,null,'.txt','text',$theme);
            $args=['TITLE'=>$subject,'CSS'=>'{CSS}','LANG'=>$lang,'LOGOURL'=>get_logo_url('')];
            push_media_mode(peek_media_mode()|MEDIA_LOWFI);
            try {
                $html=comcode_to_tempcode($raw,get_member(),false)->evaluate($lang);
                $plain=comcode_to_clean_text($raw);
                $tpl=do_template('MAIL',$args+['CONTENT'=>$html],$lang,false,'MAIL','.tpl','templates',$theme);
                $page=$tpl->evaluate($lang);
                $css=css_tempcode(true,false,$page,$theme)->evaluate($lang);
                $final=str_replace('{CSS}',$css,$tpl->evaluate($lang));
                $text=static_evaluate_tempcode(do_template('MAIL',$args+['CONTENT'=>$plain],$lang,false,'MAIL','.txt','text',$theme));
            } finally {
                pop_media_mode();
            }
            $ck(str_contains($page,'&lt;probe&gt;')&&!str_contains($page,'<probe>')&&str_contains($page,$key),'subject_'.$key);
            $ck(str_contains($page,'{CSS}')&&trim($css)!==''&&!str_contains($final,'{CSS}')&&str_contains($final,$css),'css_'.$key);
            $ck(str_contains($final,$html)&&substr_count($final,$marker)===1&&substr_count($text,$marker)===1,'binding_'.$key);
            $ck(str_contains($page,'class="email_logo"')===$stock&&str_contains($page,'class="email_url"')===$stock,'branding_'.$key);
            $ck($stock?str_contains($text,$key):$text===$plain,'text_'.$key);
            if($case==='unicode')$ck(str_contains($text,'Café')&&str_contains($html,'Café'),'unicode_'.$key);
            if($case==='bold')$ck(!str_contains($html,'[b]')&&str_contains($html,'Bold')&&str_contains($text,'Bold'),'bold_'.$key);
            if($case==='lines')$ck(str_contains($text,"First\nSecond"),'lines_'.$key);
            $count++;
        }
    }
} finally {
    restore_error_handler();
    $db->query('DROP TEMPORARY TABLE '.$table);
}
$ck($settings===$db->query_select('config',['*']),'settings_exact');
