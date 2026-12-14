<?php
// Private fresh install only. Never expose this fixture through a web server.
$dir = dirname(__DIR__);
$phase = $_SERVER['W15_PHASE'] ?? '';
if (PHP_SAPI !== 'fpm-fcgi' || !str_starts_with(basename($dir), 'render31-8'.PHP_MINOR_VERSION.'-') ||
    ini_get('mysqli.default_socket') !== $dir.'/db.sock' || ini_get('sendmail_path') !== '/bin/false' ||
    $_SERVER['HTTP_HOST'] !== 'fresh.invalid' || !in_array($phase,['geshi','image_slider','cold','warm'],true)) exit('isolation');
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
    if (!in_array($phase,['cold','warm'])) {
        early(!addon_installed($phase) && $registered($phase)===null,'pre');
        install_addon($phase.'-10.x.tar',null,true,true,$dir.'/'.$phase.'.tar');
        early($registered($phase)===$phase,'registration');
    } else {
        foreach (['geshi','image_slider'] as $id) {
            early(addon_installed($id) && $registered($id)===$id,$id);
        }
        require_code('comcode');
        $cases=[
            'php'=>'<?php echo "W15Marker"; ?>',
            'javascript'=>'const msg = "W15Marker";',
            'python'=>'print("W15Marker")',
            'css'=>'.W15Marker { color: red; }',
            'HTML'=>'<b>W15Marker</b>',
            'xml'=>'<label>W15Marker</label>',
            'sql'=>"SELECT 'W15Marker' AS label",
            'bash'=>'echo W15Marker',
            'cpp'=>'int W15Marker = 42;',
            'csharp'=>'string name = "W15Marker";',
            'yaml'=>'label: W15Marker',
            'text'=>'W15Marker café',
            'unknownfixture'=>'W15Marker <x-test>',
        ];
        $hashes=[];
        foreach ($cases as $lang=>$code) {
            $out=comcode_to_tempcode('[code='.$lang.']'.$code.'[/code]')->evaluate();
            file_put_contents($dir.'/'.$phase.'-'.$lang.'.html',$out);
            early(str_contains($out,'W15Marker') && !str_contains($out,'<x-test>'),'code '.$lang);
            if ($lang==='python') early(str_contains($out,'<span') && class_exists('GeSHi',false),'highlight');
            if ($lang==='text') early(str_contains($out,'café'),'unicode');
            $hashes[$lang]=hash('sha256',$out);
        }
        $lines=comcode_to_tempcode("[code=python numbers=\"1\"]print(1)\nprint(2)[/code]")->evaluate();
        early(substr_count($lines,'<li')===2,'numbers');
        $hashes['numbers']=hash('sha256',$lines);
        file_put_contents($dir.'/'.$phase.'.json',json_encode($hashes));
        require_code('blocks/main_image_slider');
        require_code('galleries');
        require_code('galleries2');
        require_lang('galleries');
        $block=new Block_main_image_slider();
        $cat='w15render';
        $map=['param'=>$cat];
        $file=$dir.'/ids.json';
        if ($phase==='cold') {
            early(!$db->query_select('galleries',['name'],['name'=>$cat]),'new');
            add_gallery($cat,'Private render','','','root');
            $out=$block->run($map)->evaluate();
            early($out!=='' && !str_contains($out,'box_skitter'),'empty');
            $ids=[];
            foreach (['First','Second','Hidden','Video'] as $i=>$title) {
                $video=$title==='Video';
                $url='uploads/galleries/w15'.$title.'.png';
                early(!file_exists(__DIR__.'/'.$url) && copy(__DIR__.'/themes/default/images/icons/48x48/menu/_generic_admin/component.png',__DIR__.'/'.$url),'media');
                $row=['edit_date'=>null,'add_date'=>1700000000+$i,'allow_rating'=>0,'allow_comments'=>0,
                    'allow_trackbacks'=>0,'notes'=>'','submitter'=>get_member(),'url'=>$video?'uploads/galleries/w15.mp4':$url,
                    'thumb_url'=>$url,'cat'=>$cat,'validated'=>$title==='Hidden'?0:1];
                $row+=$video?['video_views'=>0,'video_length'=>10,'video_width'=>48,'video_height'=>48]:['image_views'=>0];
                $row+=insert_lang('title','W15'.$title,2);
                $row+=insert_lang_comcode('description','[b]Fixture[/b]',3);
                $ids[$title]=$db->query_insert($video?'videos':'images',$row,true);
            }
            file_put_contents($file,json_encode($ids));
        }
        $ids=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
        $order='v'.$ids['Video'].',i'.$ids['Second'].',i'.$ids['Second'].',i'.$ids['Hidden'].',i999999';
        foreach (['default'=>[], 'ordered'=>['width'=>'100%','order'=>$order,'transitions'=>'fade|cube','time'=>'3700','as_guest'=>'1'],
                  'blank'=>['width'=>'48','height'=>'48','transitions'=>'']] as $label=>$options) {
            $out=$block->run($map+$options)->evaluate();
            file_put_contents($dir.'/'.$phase.'-'.$label.'.html',$out);
            early(substr_count($out,'<li>')===3 && !str_contains($out,'W15Hidden'),'rows '.$label);
            $labels=array_map(fn($x)=>strpos($out,'>W15'.$x.'<'),['First','Second','Video']);
            early(!in_array(false,$labels,true),'labels '.$label);
            [$a,$b,$v]=$labels;
            if ($label==='ordered') {
                early($v<$b && $b<$a && str_contains($out,'interval: 3700'),'order');
                early(str_contains($out,'class="fade"') && str_contains($out,'class="cube"') && substr_count($out,'class=""')===1,'transitions');
                early(str_contains($out,'/uploads/galleries/w15Video.png'),'poster');
            } else {
                early($a<$b && $b<$v && str_contains($out,'interval: 8000'),'default');
                if ($label==='blank') early(substr_count($out,'class=""')===3,'blank');
            }
        }
    }
    echo "\nPASS $phase ".PHP_VERSION."\n";
} catch (Throwable $e) {
    echo "\nFAIL ".basename($e->getFile()).':'.$e->getLine().' '.get_class($e).' '.substr(preg_replace('/[^a-zA-Z0-9 _:.()-]/','',$e->getMessage()),0,80)."\n";
}
