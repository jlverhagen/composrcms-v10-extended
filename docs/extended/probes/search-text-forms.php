<?php
// #60 comparison oracle for already-rendered text fragments in UTF-8.
// No markup parsing, case folding, collation, search backend or writes.
if (PHP_SAPI !== 'cli') {
    exit(2);
}
$forms = array('é', '&eacute;', '&#233;', '&#xE9;');
$count = 0;
foreach ($forms as $first) {
    foreach ($forms as $second) {
        $source = 'caf' . $first . ' d' . $second . 'jà';
        $plain = html_entity_decode($source, ENT_QUOTES, 'UTF-8');
        if (($plain !== 'café déjà') || str_contains($plain, 'eacute')) {
            exit(1);
        }
        $count++;
    }
}
foreach (array('caf&amp;eacute;' => 'caf&eacute;', 'caf&amp;#233;' => 'caf&#233;', 'cafe' => 'cafe', 'café' => 'café') as $source => $expected) {
    if (html_entity_decode($source, ENT_QUOTES, 'UTF-8') !== $expected) {
        exit(1);
    }
    $count++;
}
echo PHP_VERSION . ' passed ' . $count . " representation checks\n";
