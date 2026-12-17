# Functional work after the PHP audit

December 16, 2026. GitHub had 88 open Core issues and two open Hub issues at intake. Each Core number appears once in the intake queues, grouped for triage. These are work queues, not severity judgments or authorization to change excluded addons. The [audit decision](php-audit-decision-2026-12-16.md) stands. The later [shared acceptance](https://github.com/jlverhagen/composrcms-v10-extended/issues/277#issuecomment-7782396145) supersedes the retained archive caveat. Keep #36 and #277 closed.

Core audit started at 44e438902. Core main f7b95032f is a separate older line. Both Hub branches were at 8808420ad. Keep the signed feed pinned until a consolidated candidate is ready. Hub [#119](https://github.com/jlverhagen/composrcms-v10-extended-hub/issues/119) covers unwanted releases on limitation edits and [#61](https://github.com/jlverhagen/composrcms-v10-extended-hub/issues/61) covers reproducible TAR timestamps.

## Requested follow-ups

#80 #81 #84 #129 #151 #184 #193 #204 #60

## Access, privacy, external calls and data integrity reviews

#275 #263 #258 #252 #231 #221 #217 #215 #212 #210 #202 #200 #190 #188 #180 #176 #145 #141 #133 #123 #120 #116 #94 #92 #89 #85 #75 #61

## Retirement and replacement proposals

#243 #233 #225 #220 #219 #214 #155 #130 #72

## Core behavior, operations and package acceptance

#134 #73 #74 #65 #64 #63 #9 #1 #108 #66 #161 #164

## Other integrations and addon behavior

#272 #262 #259 #254 #247 #245 #241 #239 #237 #235 #229 #227 #223 #208 #206 #198 #196 #186 #182 #178 #174 #173 #170 #167 #159 #157 #153 #150 #140 #138

## Scope at intake

- #80 already passed the non-poster and validation checks. Review restricted aggregates and preserve the shared fixtures. #81 already passed signed alpha.111 visibility and refresh checks. Measure cost for large groups.
- #84 manual imports and #151 external identity need separate authorization and integration decisions. Keep #129 outside the reviewed selection. Do not activate providers.
- #184 keep indexing paused. #193 payment lifecycle and #204 client behavior remain beyond the tested server paths.
- #60 mixed entity spelling remains reproducible per [W07](php-w07-2026-12-14.md). Keep #65 result counts distinct. No content rewrite or index migration.
- #73 has source checks and #74 has an outstanding rendering path. Keep nested_cpf_csv_lists excluded. #134 closed after checking the limit and the signed tutorial installation.

## First consolidated candidate

At [594ef41e](https://github.com/jlverhagen/composrcms-v10-extended/commit/594ef41eaf6670970600d8d3292d19aac462b299), 87 Core issues and two Hub issues remained open. Core contains the addon sources. Hub main and audit stayed at 8808420ad to avoid publishing on a manifest push. Do not edit an existing signed release.

| Issues | Tested | Remaining |
| --- | --- | --- |
| [#80](https://github.com/jlverhagen/composrcms-v10-extended/issues/80#issuecomment-7782802238) | 12 private FPM requests, plain and translated ranking with forum access | Signed replay and shared fixture decision |
| [#81](https://github.com/jlverhagen/composrcms-v10-extended/issues/81#issuecomment-7782920596) | 46 direct and snippet phases per runtime plus timing samples. 200 peers with half hidden took 470 statements, down from 710 | HTTP profile tab replay and performance where most peers have custom rules |
| [#84](https://github.com/jlverhagen/composrcms-v10-extended/issues/84#issuecomment-7783224966) | 48 adapter cases and private Apache CSV denials | Choose manual interface. Test real entry points on synthetic data. Preserve local CSV and access rules |
| #151 | 132 checks per runtime | Identity mapping, verified password and session protocol, external provider |
| #184 | 20 offline benchmark access and limit checks | Keep cron paused. Separate versioned rebuild and first-query review |
| #193 | 435 checks per runtime | Completed transaction replay, renewal, accounting and cache policy |
| #204 | Synthetic JavaScript checks | Browser, iframe, multi-room and chat integration |
| #123 and #262 | 317 checks per runtime and four temporary-table FPM requests | Signed fresh install and automatic v2 to v3 upgrade. The historical banner-109 probe expects the old mismatch. New runs must require zero missing images |
| #60 | 80 representation checks | Core still needs a search design. Test counts separately under #65 |
| #129 | 63 triage checks per runtime with the three expected failures | Keep SDK deferred |

### Rebuild the unsigned packages

From Hub, run the command below on each of PHP 8.2, 8.3, 8.4 and 8.5 with a separate existing empty output directory. Use the same Core checkout for all four builds.

```sh
php hub/publisher/build_addon_tars.php "$CORE" "$OUT" user_simple_csv_sync top_posters related_members shoutr external_db_login pointstore_to_main nusearch charity_banners
```

The 32 archives passed extended_verify_local_addon_package with their calculated SHA-256 and expected IDs. Every runtime produced 66 matching source paths excluding addon.inf. Each addon's TAR hash matched across runtimes on this checkout. This does not address fresh-checkout mtimes (Hub #61). The CSV package has one additional registered file. Recalculate the inventory and run the full reviewed build before updating any signed catalogue. Preserve the previous release pins and all deployment-specific files until the replacement has been reviewed.

### Private profile timing replay

Use a stopped copy of each points31-8x-rel5r111 fixture, never a shared site. Keep the private socket, datadir, mail, network, closed-site and database guards. Use the installed bootstrap through its error handler, require the profile hook and language as in the original test, initialize the Alpha, Bravo, Charlie and field variables, and replace the phase switch with the following fragment inside the existing try block. Use small, large and repeat as separate guest requests. Compare the signed hook with 0fed10e5. Only the render and evaluation are timed.

```php
    $count = ['small'=>10,'large'=>200,'repeat'=>200][$phase];
    $a = $member('Alpha');
    $field = 'field_' . intval(find_cpf_field_id(do_lang('RELATED_CPF')));
    foreach (['f_members','f_member_custom_fields','f_member_cpf_perms'] as $table) {
        $db->query("CREATE TEMPORARY TABLE bench_$table AS SELECT * FROM cms_$table");
        $db->query("CREATE TEMPORARY TABLE cms_$table AS SELECT * FROM bench_$table");
    }
    $db->query("UPDATE cms_f_member_custom_fields SET $field='Benchmark' WHERE mf_member_id=$a");
    $db->query("DELETE FROM cms_f_member_cpf_perms");
    $db->query("CREATE TEMPORARY TABLE model AS SELECT * FROM cms_f_members WHERE id=$b");
    $db->query("CREATE TEMPORARY TABLE model_fields AS SELECT * FROM cms_f_member_custom_fields WHERE mf_member_id=$b");
    for ($i=1;$i<=$count;$i++) {
        $id = 20000+$i;
        $name = $i%2 ? 'Shown'.$i : 'Hidden'.$i;
        $db->query("UPDATE model SET id=$id,m_username='$name'");
        $db->query("INSERT INTO cms_f_members SELECT * FROM model");
        $db->query("UPDATE model_fields SET mf_member_id=$id,$field='Benchmark'");
        $db->query("INSERT INTO cms_f_member_custom_fields SELECT * FROM model_fields");
        if ($i%2===0) {
            $db->query_insert('f_member_cpf_perms',$perm($id)+['guest_view'=>0,'member_view'=>0,'friend_view'=>0,'group_view'=>'']);
        }
    }
    $questions = fn()=>(int)$db->query("SHOW SESSION STATUS LIKE 'Questions'")[0]['Value'];
    $start=$questions();
    $time=hrtime(true);
    $html=$hook->render_tab($a,get_member(),false)[1]->evaluate();
    $ms=round((hrtime(true)-$time)/1e6,1);
    $queries=$questions()-$start-1;
    early(is_guest() && str_contains($html,'Shown') && !str_contains($html,'Hidden'),'visibility');
    echo "\nPASS $count $queries $ms\nDONE $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.substr($e->getMessage(),0,160)."\n";
}
```
