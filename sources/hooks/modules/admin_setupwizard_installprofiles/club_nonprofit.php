<?php
/** @package setupwizard */
class Hook_admin_setupwizard_installprofiles_club_nonprofit
{
    public function info()
    {
        require_lang('config');
        return array('title' => do_lang('STARTER_CLUB'), 'homepage_only' => true);
    }

    public function available()
    {
        return addon_installed('news') && addon_installed('calendar');
    }

    public function homepage()
    {
        return <<<'COMCODE'
[semihtml]
[surround="hero_section"]
[title]{!config:STARTER_CLUB_WELCOME}[/title]

{!config:STARTER_CLUB_LEAD}

[surround="hero_button"][page="_SEARCH:news"]{!config:STARTER_NEWS}[/page][/surround]
[surround="hero_button"][page="_SEARCH:calendar"]{!config:STARTER_CALENDAR}[/page][/surround]
[/surround]

[surround="fp_col_blocks_wrap"]
[surround="fp_col_block left"]
[title="2"]{!config:STARTER_EVENTS}[/title]
[block type="listing" failsafe="1"]side_calendar[/block]
[/surround]
[surround="fp_col_block right"]
[title="2"]{!config:STARTER_UPDATES}[/title]
[block="3" failsafe="1"]main_news[/block]
[/surround]
[/surround]
[/semihtml]
COMCODE;
    }
}
