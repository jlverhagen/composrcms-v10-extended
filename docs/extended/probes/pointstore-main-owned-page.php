<?php
if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))access_denied('I_ERROR');
require '/home/composr/w15-pointstore-main-live-20261212/pointstore-main-owned-observer.php';
