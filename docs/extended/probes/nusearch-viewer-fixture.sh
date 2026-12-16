#!/bin/sh
# Generate only in a new private W16 test directory.
set -eu
sh nusearch-hook-fixture.sh "$1"
cd "$1"
cat > viewer <<'ENDPHP'
        if (in_array($phase,['view','edit','remove','batch','resume'],true)) {
            require_code('database_search');
            require_code('hooks/modules/search/cns_own_pt');
            $hook=new Hook_search_cns_own_pt();
            $_GET['keep_has_cron']='1';
            $_GET['keep_composr_fulltext_engine']='1';
            if (in_array($phase,['batch','resume'],true)) {
                $indexes=['f_pt_v2_fulltext_index','f_p_v2_fulltext_index'];
                foreach ($indexes as $idx) {
                    early($db->query_value_if_there('SELECT MAX(id) FROM cms_f_posts')<10000,'fixture range');
                    if ($phase==='batch') {
                        $row=$db->query_select($idx,['*'],null,'',1)[0];
                        for ($i=10000;$i<=10100;$i++) {
                            $row['i_post_id']=$i;
                            $db->query_insert($idx,$row);
                        }
                    }
                }
                $cron->run();
                foreach ($indexes as $idx) {
                    $left=$db->query_value_if_there("SELECT COUNT(*) FROM cms_$idx WHERE i_post_id>=10000");
                    early($phase==='batch' ? ($left>0 && $left<101) : $left===0,'batch cleanup');
                    early($db->query_value_if_there("SELECT COUNT(*) FROM cms_$idx WHERE i_post_id<10000")>0,'retained');
                    echo "$idx=$left ";
                }
            } else {
            $id=$db->query_select_value('f_posts','MAX(id)',['p_cache_forum_id'=>null]);
            $cursor=intval(get_value_newer_than($key,0,true));
            early($cursor>0,'cursor');
            if ($phase==='view') {
                $copy=$db->query_select('f_posts',['*'],['id'=>$id])[0];
                unset($copy['id']);
                $copy['p_time']=$cursor;
                $copy['p_title']='elephant';
                $id=$db->query_insert('f_posts',$copy,true);
            }
            if ($phase==='edit') {
                $db->query_update('f_posts',['p_title'=>'sunflower','p_last_edit_time'=>$cursor],['id'=>$id]);
            }
            if ($phase==='remove') $db->query_delete('f_posts',['id'=>$id],'',1);
            $cron->run();
            $idx='f_pt_v2_fulltext_index';
            $count=$db->query_select_value($idx,'COUNT(*)',['i_post_id'=>$id]);
            early(($phase==='remove') ? $count===0 : $count>0,'index lifecycle');
            early($db->query_select_value($idx,'COUNT(*)')>$count,'control preserved');
            echo "indexed=$count ";
            foreach ([1,2,3,4] as $viewer) {
                $GLOBALS['MEMBER_CACHED']=$viewer;
                early(get_member()===$viewer,'viewer');
                foreach (['elephant','sunflower'] as $word) {
                    early(can_use_composr_fulltext_engine('cns_own_pt',$word,false),'engine');
                    $GLOBALS['TOTAL_SEARCH_RESULTS']=0;
                    $GLOBALS['LAST_SEARCH_QUERY']='';
                    $rows=$hook->run($word,false,'DESC',10,0,true,'','',null,null,'add_date',[],'AND','','-1',false);
                    if ($viewer!==1) early(str_contains($GLOBALS['LAST_SEARCH_QUERY'],$idx),'index query');
                    $want=in_array($viewer,[2,3],true) && $word===['view'=>'elephant','edit'=>'sunflower','remove'=>''][$phase];
                    early(count($rows)===(int)$want && $GLOBALS['TOTAL_SEARCH_RESULTS']==(int)$want,"matches $viewer $word ".count($rows));
                    if ($want) early($rows[0]['data']['id']==$id,'post');
                }
            }
            echo 'viewer checks 8';
            }
        } else {
ENDPHP
sed -i "s/'full','incremental','limited'/'full','view','edit','remove','batch','resume'/g" run.py fixture.php
sed -i '/$cron=new/r viewer
/global cursor/a\        }
' fixture.php
sed -i "s/\$post\['p_title'\]='test elephant'/\$post['p_title']='control'/" fixture.php
