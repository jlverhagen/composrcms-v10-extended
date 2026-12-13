<?php
if(!$GLOBALS['FORUM_DRIVER']->is_super_admin(get_member()))access_denied('I_ERROR');
require '/home/composr/w15-remote-grabber-live-20261213/remote-grabber-owned-observer.php';
