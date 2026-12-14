<?php
if (PHP_SAPI !== 'cli') exit(2);
error_reporting(E_ALL);
set_error_handler(static function ($n,$s,$f,$l) { throw new ErrorException($s,0,$n,$f,$l); });
foreach (['png','jpg','gif'] as $fmt) {
    $source = 'pattern.'.$fmt;
    if ($argv[1]==='generate') {
        $im=imagecreatetruecolor(160,120);
        foreach ([[0,0,79,59,0xea2020],[80,0,159,59,0x20d020],[0,60,79,119,0x2020ea],[80,60,159,119,0xeaea20],[0,0,15,119,0x161616],[144,0,159,119,0x161616]] as $r) imagefilledrectangle($im,...$r);
        $fn = $fmt==='jpg'?'imagejpeg':'image'.$fmt;
        if (!$fn($im,$source)) exit(3);
        continue;
    }
    foreach (['original'=>[160,120],'box'=>[80,60],'crop'=>[80,80],'small'=>[40,30]] as $mode=>[$w,$h]) {
        $file = $fmt.'-'.$mode.'.bin';
        $im=imagecreatefromstring(file_get_contents($file));
        if (imagesx($im)!==$w || imagesy($im)!==$h) throw new RuntimeException('dimensions '.$file);
        foreach ([[.25,.25,0xea2020],[.75,.25,0x20d020],[.25,.75,0x2020ea],[.75,.75,0xeaea20],[.04,.25,$mode==='crop'?0xea2020:0x161616],[.96,.25,$mode==='crop'?0x20d020:0x161616]] as [$x,$y,$rgb]) {
            $actual=imagecolorsforindex($im,imagecolorat($im,(int)($x*$w),(int)($y*$h)));
            foreach (['red'=>16,'green'=>8,'blue'=>0] as $channel=>$offset) {
                if (abs($actual[$channel]-(($rgb>>$offset)&255))>52) throw new RuntimeException('pixel '.$file.' '.$x.' '.$y);
            }
        }
        echo "PASS $file $w $h\n";
    }
}
