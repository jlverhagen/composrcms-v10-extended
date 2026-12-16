#!/bin/sh
set -eu
sh nusearch-hook-fixture.sh "$1"
cd "$1"
cat > public <<'ENDPHP'
        if (in_array($phase,['create','edit','remove','empty'],true)) {
            require_code('database_search');
            require_code('catalogues');
            require_code('catalogues2');
            require_lang('search');
            require_lang('cns');
            $_GET['keep_has_cron']='1';
            $_GET['keep_composr_fulltext_engine']='1';
            $cursor=intval(get_value_newer_than($key,0,true));
            early($cursor>0,'cursor');
            $cat=$db->query_select_value('catalogue_categories','id',['c_name'=>'nufixture']);
            $field=$db->query_select_value('catalogue_fields','id',['c_name'=>'nufixture']);
            $page=['the_zone'=>'','the_page'=>'nuviewer'];
            $file=__DIR__.'/pages/comcode_custom/EN/nuviewer.txt';
            if ($phase==='empty') {
                $last=$db->query_select_value('catalogue_entries','id',['c_name'=>'nufixture']);
                early($db->query_select_value('ce_v2_fulltext_index','COUNT(*)',['i_catalogue_entry_id'=>$last])>0,'control');
                actual_delete_catalogue_entry($last);
                early($db->query_select_value('catalogue_entries','COUNT(*)')===0,'empty source');
                $cron->run();
                early($db->query_select_value('ce_v2_fulltext_index','COUNT(*)')===0,'empty index');
            } else {
            if ($phase==='create') {
                $post=$db->query('SELECT * FROM cms_f_posts WHERE p_cache_forum_id IS NOT NULL LIMIT 1')[0];
                unset($post['id']);
                $post['p_title']='watermelon';
                $post['p_time']=$cursor;
                $pid=$db->query_insert('f_posts',$post,true);
                $cid=actual_add_catalogue_entry($cat,1,'',0,0,0,[$field=>'watermelon'],$cursor,2);
                $db->query_insert('comcode_pages',$page+['p_parent_page'=>'','p_validated'=>1,'p_edit_date'=>null,'p_add_date'=>$cursor,'p_submitter'=>2,'p_show_as_edit'=>0,'p_order'=>0]);
                file_put_contents($file,'watermelon');
                touch($file,$cursor);
            } else {
                $pid=$db->query_select_value('f_posts','MAX(id)');
                $cid=$db->query_select_value('catalogue_entries','MAX(id)');
                if ($phase==='edit') {
                    $db->query_update('f_posts',['p_title'=>'pineapple','p_last_edit_time'=>$cursor],['id'=>$pid]);
                    $groups=array_diff($GLOBALS['FORUM_DRIVER']->get_members_groups(3,false),$GLOBALS['FORUM_DRIVER']->get_members_groups(1,false));
                    early(!empty($groups),'member group');
                    $forum=$db->query_select_value('f_posts','p_cache_forum_id',['id'=>$pid]);
                    foreach (['forums'=>(string)$forum,'catalogues_category'=>(string)$cat,'catalogues_catalogue'=>'nufixture'] as $module=>$category) {
                        $grant=['group_id'=>reset($groups),'module_the_name'=>$module,'category_name'=>$category];
                        if (!$db->query_select_value('group_category_access','COUNT(*)',$grant)) $db->query_insert('group_category_access',$grant);
                    }
                    actual_edit_catalogue_entry($cid,$cat,1,'',0,0,0,[$field=>'pineapple'],'','',$cursor);
                    file_put_contents($file,'pineapple');
                    touch($file,$cursor);
                    $db->query_update('comcode_pages',['p_edit_date'=>$cursor],$page);
                } else {
                    $db->query_delete('f_posts',['id'=>$pid],'',1);
                    actual_delete_catalogue_entry($cid);
                    unlink($file);
                    $db->query_delete('comcode_pages',$page);
                }
            }
            $cron->run();
            foreach (['cns_posts'=>['f_p','i_post_id',$pid],'catalogue_entries'=>['ce','i_catalogue_entry_id',$cid],'comcode_pages'=>['cpages','i_page_name','nuviewer']] as $name=>[$base,$col,$id]) {
                $idx=$base.'_v2_fulltext_index';
                echo "\nindexed $name ".$db->query_select_value($idx,'COUNT(*)',[$col=>$id]).' ';
                early(($db->query_select_value($idx,'COUNT(*)',[$col=>$id])>0)===($phase!=='remove'),'cleanup');
                $hook=object_factory('Hook_search_'.$name);
                foreach ([2,1,3] as $viewer) {
                    $GLOBALS['MEMBER_CACHED']=$viewer;
                    if (!is_array($hook->info(true,$viewer))) {early($viewer===1 && $base==="ce","gate");echo "$viewer:held ";continue;}
                    foreach (['watermelon','pineapple'] as $word) {
                        early(can_use_composr_fulltext_engine($name,$word,false),'engine');
                        $GLOBALS['TOTAL_SEARCH_RESULTS']=0;
                        $GLOBALS['LAST_SEARCH_QUERY']='';
                        $rows=$hook->run($word,false,'DESC',10,0,false,'','',null,null,'add_date',[],'AND','','!',false);
                        echo $viewer.':'.count($rows).'/'.$GLOBALS['TOTAL_SEARCH_RESULTS'].' ';
                        $allowed=$viewer===2 || $base==='cpages' || ($phase==='edit' && $viewer===3);
                        $want=$allowed && $word===['create'=>'watermelon','edit'=>'pineapple','remove'=>''][$phase];
                        early(count($rows)===(int)$want && $GLOBALS['TOTAL_SEARCH_RESULTS']==(int)$want,"$name $viewer $word");
                        if ($want) early(str_contains($GLOBALS['LAST_SEARCH_QUERY'],$idx) && empty($rows[0]['restricted']),'indexed match');
                        if ($phase==='create' && $base==='ce' && $want) {
                            foreach ([true,false] as $meta) {
                                $GLOBALS['TOTAL_SEARCH_RESULTS']=0;
                                $filtered=$hook->run($word,$meta,'DESC',10,0,!$meta,'','',null,null,'add_date',[],'AND','','!',false);
                                early(count($filtered)===1 && $GLOBALS['TOTAL_SEARCH_RESULTS']===1,'context '.(int)$meta);
                            }
                        }
                        if ($rows) early($rows[0]['data'][$base==='cpages'?'the_page':'id']==$id,'identity');
                    }
                }
            }
            }
        } else {
ENDPHP
sed -i "s/'full','incremental','limited'/'full','create','edit','remove','empty'/g" run.py fixture.php
sed -i '/$cron=new/r public
/global cursor/a\        }
' fixture.php
