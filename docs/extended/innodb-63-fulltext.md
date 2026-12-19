# Core #63 | Populated FULLTEXT and module upgrades

Keep MyISAM as default. InnoDB remains opt-in. The [offline rehearsal](innodb-63-recovery.md) succeeded on owned test tables. Existing installations still need an ownership review.

## Readiness

Read-only alpha.40 inventory found 246 MyISAM tables, two InnoDB Sales Portal tables and 141 FULLTEXT indexes. No missing registered tables, visible triggers or enabled delayed inserts were found. News, Galleries and Catalogues were at 8, 10 and 8 respectively.

The offline inventory check would reject this database. Thirteen tables fall outside the ownership set, including ten without the site prefix, the two Sales Portal tables and one additional prefixed table. A prefix alone cannot establish ownership. Preserve the refusal until each exception has a reviewed owner and disposition. On a private restore, verify excluded tables remain intact and test addon operations across any engine boundary. Never remove tables to pass the check.

## Upgrade and recovery evidence

On isolated MariaDB 10.5.29 and MySQL 8.4.13, use a disposable single-language install with content privacy enabled, NuSearch absent and site closed. Test both orders, converting before module upgrades and converting after backfill. Keep a MyISAM control.

Reconstruct prior schemas only on scratch copies. Remove the News search projection. Undo Galleries' video transcoding local ID fields and index, gallery/image/video combined indexes, catalogue default review frequency, category order and its index, category combined index and catalogue field options. Revert corresponding metadata and autocomplete privileges and reset module versions. Invoke upgrade_module twice per module.

* News 7 to 8, Galleries 9 to 10 and Catalogues 7 to 8 returned 1 then 0 in all four server/engine combinations. MariaDB used PHP 8.2 MySQLi and 8.5 PDO respectively for MyISAM and InnoDB. MySQL used 8.3 PDO and 8.4 MySQLi.
* All six final schemas had 120 projected News rows and four News projection FULLTEXT indexes. Both populated conversions retained the combined gallery, image, video and catalogue category indexes.
* Restore the upgraded control twice for the reference and rehearsal. On both servers 207 of 208 tables needed conversion. Stop after 24, confirm 183 pending and policy unchanged, resume, then repeat. Both runs verified 208 tables on activation and again on retry. This was a controlled stop. MySQL used relaxed flushing without binary logging. No crash durability or replication claim.

## Guest News regression

With a privacy join, the old literal table comparison skipped the common-word fallback. Before adding the explicit private row, MyISAM found zero eligible evergreen rows versus 83 on InnoDB. Reuse the News predicate with permission checks. Read the minimum token size from the configured engine. A mixed installation must verify actual index settings separately.

Use IDs 1 through 120, unique increasing dates, simple numbered titles, category 1 and validated except where noted. Put evergreen on 1-85, quartzmark on 1-12 with two extra occurrences on 1, red fox nebula on 1-3, fox red on 4, foxtrot on 5, the on 1-6, andromeda on 6, PHP cms on 7, forbiddenmark on 8 and draftmark on 9. Article text on 1-4 is café with literal, named, decimal and hexadecimal é respectively. Use 東京 on 5 and naïve with literal and named ï on 6 and 7. Deny category 3 on 8, leave 9 unvalidated and deny guest access to 10 via content privacy after conversion.

Run the following CGI body outside the document root beside each disposable site directory. Set PRIVATE63=test and DIR63 to the expected isolated server data directory. Keep raw responses private. Name responses as in [the validator](probes/innodb-search-63.py), with ma/my for MariaDB/MySQL and fresh, fresh_rehearsal and pop63_rehearsal for control, conversion before upgrade and conversion after upgrade. Pass the response directory to the Python 3 validator.

```php
<?php
if (PHP_SAPI!=='cgi-fcgi'||getenv('PRIVATE63')!=='test') exit;
$RELATIVE_PATH='';
$FILE_BASE=__DIR__.'/site';chdir($FILE_BASE);
require $FILE_BASE.'/sources/global.php';
$db=$GLOBALS['SITE_DB'];
$schema=get_db_site();
if(!in_array($schema,['fresh','fresh_rehearsal','pop63_rehearsal']) || $db->query_value_if_there('SELECT @@datadir')!==getenv('DIR63') || !$db->query_value_if_there('SELECT @@skip_networking') || get_option('site_closed')!='1' || addon_installed('nusearch'))exit('CONTEXT');
$mode=getenv('PREFIX63');
require_code('zones2');require_code('zones3');require_code('database_action');
require_code('database_search');require_code('search');require_code('hooks/modules/search/news');
$hook=new Hook_search_news();
$tests=['quartzmark','evergreen','fox','cms','PHP','the','café','naïve','東京','forbiddenmark','draftmark','nomatch','+quartzmark -nebula','"red fox"','fox*','+fox +nebula','+quartzmark +evergreen'];
$out=[];
foreach($tests as $i=>$word){
 $bool=$i>=12;
 $op='AND';list($where)=build_content_where($word,$bool,$op);
 foreach(['add_date','relevance'] as $sort){
  foreach(($i<2?[[150,0],[4,0],[4,4],[4,8]]:[[150,0]]) as [$size,$start]){
   $GLOBALS['TOTAL_SEARCH_RESULTS']=0;
   $r=$hook->run($word,false,'DESC',$size,$start,false,$where,'',null,null,$sort,$size,$op,'','!',$bool);
   $out[]=[$word,$sort,$size,$start,$GLOBALS['TOTAL_SEARCH_RESULTS'],array_column(array_column($r,'data'),'id'),strpos($where,'MATCH (')!==false];
  }
 }
}
echo 'RESULT63'.json_encode([get_member(),get_db_type(),get_value('innodb','0'),get_minimum_search_length(),$out]).'END63';
```

All 2,208 windows passed across 48 configurations with MySQLi and PDO on PHP 8.2 through 8.5. The hook returns cumulative prefixes. Both engines returned 82 visible common matches and nine rare matches with consistent totals and paging. Composr filtered the stopword the. Neither found 東京. With token minima four and three respectively, fox returned zero versus four, the quoted red fox phrase zero versus three and fox* one versus five. Document and compare real short terms before switching. These checks cover the News hook. Full historical upgrade packages, populated multilingual and other addon search paths, and a restored site with unregistered tables remain open.
