<?php
if (PHP_SAPI !== 'fpm-fcgi' || get_db_site() !== 'w15posters' || get_option('site_closed') !== '1' || !addon_installed('top_posters')) exit('clone only');
$db = $GLOBALS['FORUM_DB'];
$prefix = $db->get_table_prefix();
if ($prefix !== 'cms_' || multi_lang_content()) exit('fixture mismatch');
require_code('zones');
error_reporting(E_ALL);
set_error_handler(function ($n, $msg, $file, $line) {
    if (error_reporting() & $n) throw new ErrorException($msg, 0, $n, $file, $line);
    return false;
});
$count = 0;
$render = function ($expected, $limit = null, $html = null) use (&$count) {
    $params = ['cache'=>'0'];
    if ($limit !== null) $params['max'] = (string)$limit;
    $html ??= do_block('main_best_posters', $params)->evaluate();
    if (!str_contains($html, 'Average post length')) throw new RuntimeException('header');
    preg_match_all('#<tr>\s*<td>.*?</td>\s*<td><a href="[^"]+">([^<]*)</a></td>\s*<td>([0-9]+) letters</td>\s*<td>([0-9]+) posts</td>#s', $html, $rows, PREG_SET_ORDER);
    if (count($rows) !== count($expected) || substr_count($html, '<tr>') !== count($expected)+1) {
        throw new RuntimeException('row count at '.$count.' returned '.count($rows));
    }
    foreach ($expected as $index=>[$id,$avg,$total]) {
        $name = escape_html($GLOBALS['FORUM_DRIVER']->get_username($id, true));
        if (array_slice($rows[$index], 1) !== [$name,(string)$avg,(string)$total]) {
            throw new RuntimeException('ranking at '.$count.' row '.$index);
        }
    }
    $count++;
};
try {
    $actual = [[6,101,2],[3,57,1],[8,52,14],[7,35,20]];
    $render($actual);
    require_code('comcode');
    foreach ([10=>'',1=>'_max'] as $max=>$suffix) {
        $file = get_file_base().'/pages/comcode_custom/EN/w15_top_posters'.$suffix.'.txt';
        $tag = '[block max="'.$max.'"]main_best_posters[/block]';
        if (!str_contains(file_get_contents($file), $tag)) throw new RuntimeException('fixture tag');
        $html = comcode_to_tempcode($tag, 2, true)->evaluate();
        $render(array_slice($actual,0,$max), null, $html);
    }
    $render(array_slice($actual,0,1), 1);
    $db->query('CREATE TEMPORARY TABLE cms_f_posts (p_poster INT, p_validated INT, p_post TEXT)');
    $db->query('CREATE TEMPORARY TABLE cms_translate (id INT PRIMARY KEY, text_original TEXT)');
    foreach ([false,true] as $translated) {
        $GLOBALS['HAS_MULTI_LANG_CONTENT'] = $translated;
        if (multi_lang_content() !== $translated) throw new RuntimeException('language mode');
        $render([]);
        $insert = function ($id, $valid, $length, $key) use ($db,$translated) {
            $value = str_repeat('x', $length);
            if ($translated) {
                $db->query("INSERT INTO cms_translate VALUES ($key,'$value')");
                $value = (string)$key;
            }
            $db->query("INSERT INTO cms_f_posts VALUES ($id,$valid,'$value')");
        };
        $insert($GLOBALS['FORUM_DRIVER']->get_guest_id(),1,300,1);
        $insert(7,0,250,2);
        $render([]);
        $insert(3,1,61,3);
        $insert(3,1,40,4);
        $insert(6,1,32,5);
        $insert(6,0,180,6);
        $expected = [[3,50,2],[6,32,1]];
        $render($expected);
        $render([$expected[0]],1);
        $render($expected,2);
        $db->query('DROP TEMPORARY TABLE cms_f_posts');
        if (!$translated) $db->query('CREATE TEMPORARY TABLE cms_f_posts (p_poster INT, p_validated INT, p_post INT)');
    }
    $db->query('DROP TEMPORARY TABLE cms_translate');
    $GLOBALS['HAS_MULTI_LANG_CONTENT'] = false;
    $render($actual);
    require_code('comcode');
    foreach ([10=>'',1=>'_max'] as $max=>$suffix) {
        $file = get_file_base().'/pages/comcode_custom/EN/w15_top_posters'.$suffix.'.txt';
        $tag = '[block max="'.$max.'"]main_best_posters[/block]';
        if (!str_contains(file_get_contents($file), $tag)) throw new RuntimeException('fixture tag');
        $html = comcode_to_tempcode($tag, 2, true)->evaluate();
        $render(array_slice($actual,0,$max), null, $html);
    }
    echo "\nPASS $count\n";
} catch (Throwable $e) {
    echo "\nFAIL $count ".get_class($e).' '.$e->getMessage().' '.basename($e->getFile()).':'.$e->getLine()."\n";
} finally {
    $GLOBALS['HAS_MULTI_LANG_CONTENT'] = false;
    restore_error_handler();
}
