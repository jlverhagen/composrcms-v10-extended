<?php
/** Native installed media hooks/dispatcher/Tempcode. Owned local media only. */
return (function () {
    $phase=$GLOBALS['W15_MEDIAELEMENT_PHASE']??'accept';$checks=array();
    $ck=function($ok,$name)use(&$checks){$checks[$name]=(bool)$ok;if(!$ok)throw new RuntimeException('Mediaelement: '.$name);};
    $dir=dirname(get_custom_file_base()).'/w15-mediaelement-live-20261209';$path=$dir.'/state.json';
    $state=is_file($path)?json_decode(file_get_contents($path),true,512,JSON_THROW_ON_ERROR):array();
    $db=$GLOBALS['SITE_DB'];$f=$GLOBALS['FORUM_DB'];require_code('points');
    $snapshot=function()use($db,$f){
        $out=array();$digest=function($r){$r=array_map('serialize',$r);sort($r);return hash('sha256',serialize($r));};
        foreach(array('gifts','chargelog','group_points','members_gifts','iotd','download_downloads','download_logging','catalogue_entries','catalogue_efv_short','catalogue_efv_long','catalogue_efv_integer','catalogue_efv_float','catalogue_efv_short_trans','catalogue_efv_long_trans','notifications_enabled','digestives_tin','digestives_consumed','group_category_access','member_category_access','rating')as$t){if($db->table_exists($t))$out[$t]=$digest($db->query_select($t,array('*')));}
        foreach(array('f_groups','f_group_members','f_member_custom_fields')as$t)$out[$t]=$digest($f->query_select($t,array('*')));
        $out['member_identity']=$digest($f->query_select('f_members',array('id','m_username','m_email_address','m_pass_hash_salted','m_pass_salt','m_password_compat_scheme','m_validated','m_primary_group','m_language','m_avatar_url','m_is_perm_banned')));
        foreach($f->query_select('f_members',array('id'),null,'ORDER BY id')as$r){$id=$r['id'];$GLOBALS['TOTAL_POINTS_CACHE']=array();$GLOBALS['POINT_INFO_CACHE']=array();$out['balances'][$id]=array(total_points($id),available_points($id),get_gift_points_used($id));}
        return $out;
    };
    $ck(get_option('site_closed')==='1','site_closed');$ck(get_site_default_lang()==='EN'&&!multi_lang_content(),'language_state');
    foreach(array('last_insult_time','last_disastr_time','last_downloads_followup_email_send')as$k)$ck(get_value($k)==='2147483647','paused_'.$k);
    if(!isset($state['prior'])){$ck($phase==='preflight','baseline_only_preflight');$state['prior']=$snapshot();file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));chmod($path,0600);}
    $ck($state['prior']===$snapshot(),'data_preserved_before');
    if($phase==='preflight')return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'snapshot_keys'=>count($state['prior']));
    $ck(addon_installed('mediaelement'),'native_installed');require_code('media_renderer');require_code('hooks/systems/media_rendering/audio_websafe');require_code('hooks/systems/media_rendering/video_websafe');
    $oldreport=error_reporting(E_ALL);set_error_handler(function($n,$s,$file,$line){if(error_reporting()&$n)throw new ErrorException($s,0,$n,$file,$line);return false;});
    $oldraw=array(array_key_exists('raw_video',$GLOBALS['TEMPCODE_SETGET']),$GLOBALS['TEMPCODE_SETGET']['raw_video']??null);$htmls=array();$cases=0;
    try{
        $root=get_custom_base_url().'/uploads/website_specific/w15_mediaelement_1209/';$poster=$root.'poster.png';
        foreach(array('audio'=>'silence.mp3','video'=>'blue.webm')as$type=>$file){
            $cl='Hook_media_rendering_'.$type.'_websafe';$hook=new $cl();$ck($hook instanceof Media_renderer_with_fallback,'native_parent_'.$type);$ck($hook->get_type_label()!=='','native_label_'.$type);$mime=$type==='audio'?'audio/mpeg':'video/webm';$ck($hook->recognises_mime_type($mime)===MEDIA_RECOG_PRECEDENCE_HIGH,'native_mime_'.$type);
            foreach(array('explicit'=>array('width'=>'320','height'=>$type==='audio'?'30':'180'),'defaults'=>array(),'null'=>array('width'=>null,'height'=>null),'zero'=>array('width'=>'0','height'=>'0'),'invalid'=>array('width'=>'bad','height'=>'bad'))as$dim=>$dims){
                foreach(array('0','1')as$framed){++$cases;$name=$type.'_'.$dim.'_'.$framed;
                    $attrs=$dims+array('mime_type'=>$mime,'filename'=>$file,'thumb_url'=>$poster,'thumb'=>'0','filesize'=>'0','description'=>'Owned W15 & local media','framed'=>$framed);
                    $html=$hook->render($root.$file,$root.$file,$attrs,false,7)->evaluate();$htmls[$name]=$html;
                    $ck(strpos($html,'<'.$type.' ')!==false,'native_element_'.$name);$ck(strpos($html,$root.$file)!==false,'local_source_'.$name);$ck((strpos($html,'<figure>')!==false)===($framed==='1'),'native_framing_'.$name);
                    $ck(strpos($html,'Owned W15 &amp; local media')!==false,'native_description_'.$name);
                    preg_match('/\bid="(player_[^"]+)"/',$html,$m);$ck(isset($m[1]),'native_player_id_'.$name);$ids[]=$m[1];
                    file_put_contents($dir.'/php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.$name.'.html',$html);
                }
            }
            $attrs=array('width'=>'320','height'=>$type==='audio'?'30':'180','mime_type'=>$mime,'filename'=>$file,'thumb_url'=>$poster,'thumb'=>'0','filesize'=>'0','description'=>'Owned special URL','framed'=>'0');
            $special=$root.$file.'?w15=owned&label=%22%3Ctest%3E';$html=$hook->render(make_string_tempcode($special),make_string_tempcode($special),$attrs,false,7)->evaluate();++$cases;
            $ck(strpos($html,'?w15=owned&amp;label=%22%3Ctest%3E')!==false,'native_tempcode_url_escaped_'.$type);file_put_contents($dir.'/php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-'.$type.'-special.html',$html);
            $out=render_media_url($root.$file,$root.$file,$attrs,false,7,$type==='audio'?MEDIA_TYPE_AUDIO:MEDIA_TYPE_VIDEO,$type.'_websafe');$ck($out!==null&&strpos($out->evaluate(),'<'.$type.' ')!==false,'native_dispatch_'.$type);++$cases;
            $tpl=file_get_contents(get_custom_file_base().'/themes/default/templates_custom/MEDIA_'.strtoupper($type).'_WEBSAFE.tpl');$ck(strpos($tpl,'{$REQUIRE_JAVASCRIPT,jquery}')!==false&&strpos($tpl,'{$REQUIRE_JAVASCRIPT,jquery}')<strpos($tpl,'{$REQUIRE_JAVASCRIPT,mediaelement-and-player}'),'installed_dependency_declaration_'.$type);
        }
        $ck(count($ids)===count(array_unique($ids)),'multiple_unique_ids');
        $GLOBALS['TEMPCODE_SETGET']['raw_video']='1';$attrs['mime_type']='video/webm';$attrs['filename']='blue.webm';$raw=(new Hook_media_rendering_video_websafe())->render($root.'blue.webm',$root.'blue.webm',$attrs,false,7)->evaluate();++$cases;
        $ck(strpos($raw,'<video')!==false&&strpos($raw,'new MediaElementPlayer')===false&&strpos($raw,'<object')===false,'native_raw_video');file_put_contents($dir.'/php'.PHP_MAJOR_VERSION.PHP_MINOR_VERSION.'-raw-video.html',$raw);
        if($oldraw[0])$GLOBALS['TEMPCODE_SETGET']['raw_video']=$oldraw[1];else unset($GLOBALS['TEMPCODE_SETGET']['raw_video']);
        $page=get_custom_file_base().'/adminzone/pages/comcode_custom/EN/w15_mediaelement_events_1209.txt';
        $content="[title]W15 Mediaelement acceptance[/title]\nOwned silent MP3 and blue VP8 WebM. No third-party media or legacy plugin execution.\n";
        foreach(array('audio'=>'silence.mp3','video'=>'blue.webm','audio_second'=>'silence.mp3')as$name=>$file){$type=strpos($name,'audio')===0?'audio':'video';$content.='[media type="'.$type.'_websafe" mime_type="'.($type==='audio'?'audio/mpeg':'video/webm').'" thumb="0" thumb_url="'.$poster.'" width="320" height="'.($type==='audio'?'30':'180').'" filesize="0" framed="1" description="Owned '.$name.'"]'.$root.$file.'[/media]' . "\n\n";}
        $content.='[semihtml]<pre id="w15_media_events" aria-live="polite">W15 events ready</pre><script>window.addEventListener("load",function(){var out=document.getElementById("w15_media_events");document.querySelectorAll("audio,video").forEach(function(m,i){["loadedmetadata","play","playing","ended","error"].forEach(function(t){m.addEventListener(t,function(){out.textContent+="\\n"+JSON.stringify({index:i,type:t,time:m.currentTime,duration:m.duration,error:m.error?m.error.code:null});});});});});</script>[/semihtml]';
        if(!isset($state['events_page_hash'])){$ck(!is_file($page),'owned_page_absent');file_put_contents($page,$content);chmod($page,0644);$state['events_page_hash']=hash('sha256',$content);file_put_contents($path,json_encode($state,JSON_PRETTY_PRINT|JSON_THROW_ON_ERROR));}
        $ck(hash_file('sha256',$page)===$state['events_page_hash'],'owned_page_preserved');$ck($state['prior']===$snapshot(),'data_preserved_after');
        return array('php'=>PHP_VERSION,'sapi'=>PHP_SAPI,'phase'=>$phase,'checks'=>$checks,'render_cases'=>$cases,'scope'=>'Actual installed Core media hooks/dispatcher/Tempcode/custom audio-video templates. Trusted explicit metadata, local PNG dimension fallback, native source/description escaping, framing, unique IDs and raw_video. Strict diagnostics after bootstrap. Browser playback recorded separately; no Flash/Silverlight execution or provider requests.');
    }finally{if($oldraw[0])$GLOBALS['TEMPCODE_SETGET']['raw_video']=$oldraw[1];else unset($GLOBALS['TEMPCODE_SETGET']['raw_video']);restore_error_handler();error_reporting($oldreport);}
})();
