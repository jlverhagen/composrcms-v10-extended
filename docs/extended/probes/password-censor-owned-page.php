<?php
if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))access_denied('I_ERROR');
require '/home/composr/w15-password-censor-live-20261212/password-censor-owned-observer.php';
