<?php
/** Provider-free regression for a bootstrapped disposable CMS with OpenID 10.01. */
if (PHP_SAPI !== 'cli' || !function_exists('do_block')) {
    exit(2);
}
$html = do_block('openid', array('cache' => '0'))->evaluate();
$checks = [
    'one form' => substr_count($html, '<form') === 1,
    'manual POST' => str_contains($html, 'method="post"') && str_contains($html, 'id="openid_manual"'),
    'local action' => str_contains($html, 'action="' . escape_html(build_url(array('page' => ''), '')->evaluate()) . '"'),
    'one identifier' => substr_count($html, 'name="openid_identifier"') === 1,
    'accessible label' => str_contains($html, 'for="openid_identifier"') && str_contains($html, 'id="openid_identifier"'),
    'notice' => str_contains($html, 'Legacy OpenID (Development)'),
    'submit' => substr_count($html, 'type="submit"') === 1,
    'no selector' => !preg_match('/openid_btns|openid_prov|MEDIA_URL|\.openid\(|id="openid"|<script/i', $html),
    'one CSRF field' => substr_count($html, 'name="csrf_token"') === 1,
];
foreach ($checks as $name => $ok) {
    if (!$ok) {
        throw new RuntimeException('Legacy OpenID form failed check: ' . $name);
    }
}
echo 'PASS ', PHP_VERSION, ' ', count($checks), " manual form checks\n";
return $html;
