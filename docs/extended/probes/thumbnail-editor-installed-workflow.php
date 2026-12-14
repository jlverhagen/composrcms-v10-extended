<?php
if (PHP_SAPI !== 'fpm-fcgi' || get_db_site() !== 'w15thumbs' || !addon_installed('thumbnail_editor') || get_option('site_closed') !== '1') exit('clone only');
$scenario = $_SERVER['W15_CASE'];
if (!in_array($scenario, ['png','jpg','large','preview','zero','empty','broken','missing','template','guest'], true)) exit('unknown');
error_reporting(E_ALL);
if ($scenario !== 'guest') $GLOBALS['MEMBER_CACHED'] = 2;
$ok = function ($value, $name) {
    if (!$value) throw new RuntimeException($name);
};
$ok(extension_loaded('gd'), 'GD');
$base = 'w15_' . PHP_MINOR_VERSION . '_' . $scenario . '_' . bin2hex(random_bytes(4));
$suffix = $scenario === 'jpg' ? '.jpg' : '.png';
$src = 'uploads/attachments/' . $base . $suffix;
$dest = 'uploads/attachments_thumbs/' . $base . $suffix;
$ok(!file_exists($src) && !file_exists($dest), 'fresh files');
$wide = $scenario === 'large';
$fixture = imagecreatetruecolor($wide ? 1200 : 96, $wide ? 600 : 64);
imagefill($fixture, 0, 0, 0xff0000);
imagefilledrectangle($fixture, 48, 0, 95, 63, 0x00ff00);
if ($scenario === 'broken') file_put_contents($src, 'invalid');
elseif ($scenario === 'jpg') imagejpeg($fixture, $src, 96);
elseif ($scenario !== 'missing') imagepng($fixture, $src, 1);
$hash = is_file($src) ? hash_file('sha256', $src) : null;
if (in_array($scenario, ['template','guest'])) {
    require_code('hooks/systems/cleanup/image_thumbs');
    $ok((new Hook_image_thumbs())->info() === null, 'cleanup');
    foreach ([[true,true,false],[false,true,false],[true,false,false],[true,true,true]] as [$frame,$small,$editable]) {
        $html = do_template('MEDIA_IMAGE_WEBSAFE', [
            'URL'=>get_base_url().'/'.$src, 'THUMB_URL'=>get_base_url().'/'.$dest,
            'WIDTH'=>'32','HEIGHT'=>'32','DESCRIPTION'=>'Fixture','FILENAME'=>basename($src),
            'FRAMED'=>$frame,'THUMB'=>$small,'WYSIWYG_EDITABLE'=>$editable,
            'URL_SAFE'=>true,'NUM_DOWNLOADS'=>'0','CLEAN_FILESIZE'=>'1 KB',
        ])->evaluate();
        $link = str_contains($html, 'upload_crop_v1.2.php?file=');
        $ok($link === ($frame && $small && !$editable && $scenario === 'template'), 'edit link');
    }
    $ok(hash_file('sha256',$src)===$hash && !file_exists($dest),'render unchanged');
    echo "\nPASS $scenario\n";
    return;
}
$_GET = ['file'=>$src,'thumb'=>$dest,'thumb_width'=>$scenario==='zero'?'0':'16','thumb_height'=>'16'];
$crop = in_array($scenario, ['png','jpg','empty']);
$_POST = $crop ? ['upload_thumbnail'=>'Save','x1'=>'56','y1'=>'8','x2'=>'88','y2'=>'40','w'=>$scenario==='empty'?'0':'32','h'=>'32'] : [];
$_REQUEST = $_GET + $_POST;
$endpoint = file_get_contents(get_file_base().'/data_custom/upload-crop/upload_crop_v1.2.php');
$body = substr($endpoint, strpos($endpoint, "require_code('developer_tools');"));
$ok(strlen($body)>10000, 'endpoint');
register_shutdown_function(function () use ($src,$dest,$scenario,$hash) {
    $src = __DIR__.'/site/'.$src;
    $dest = __DIR__.'/site/'.$dest;
    clearstatcache();
    echo "\nW15 ".PHP_VERSION."\nFILES $scenario ".(is_file($src) && hash_file('sha256',$src)!==$hash?'changed':'same').' '.(is_file($dest)?'written':'absent')."\n";
});
ob_start();
eval($body);
$output = ob_get_clean();
$ok(str_contains($output,'Thumbnail generator'), 'page');
$ok(array_slice(getimagesize($src),0,2)===($wide?[800,400]:[96,64]), 'source dimensions');
$ok(file_exists($dest)===$crop, 'destination');
if ($crop) {
    $ok(str_contains($output,'Saved!'), 'message');
    $ok(array_slice(getimagesize($dest),0,2)===[16,16], 'crop size');
    $img = imagecreatefromstring(file_get_contents($dest));
    $rgb = imagecolorsforindex($img,imagecolorat($img,8,8));
    $ok($rgb['green']>200 && $rgb['red']<45, 'crop pixel');
}
echo "\nPASS $scenario\n";
