<?php
/** @package setupwizard */
class Hook_admin_setupwizard_installprofiles_knowledge_base
{
    public function info()
    {
        require_lang('config');
        return array('title' => do_lang('STARTER_KB'), 'homepage_only' => true);
    }

    public function available()
    {
        return addon_installed('wiki') && addon_installed('catalogues') && addon_installed('search')
            && !is_null($GLOBALS['SITE_DB']->query_select_value_if_there('catalogues', 'c_name', array('c_name' => 'faqs')));
    }

    public function homepage()
    {
        return <<<'COMCODE'
[semihtml]
[surround="hero_section"]
[title]{!config:STARTER_KB_WELCOME}[/title]

{!config:STARTER_KB_LEAD}

[surround="hero_button"][page="_SEARCH:wiki"]{!config:STARTER_WIKI}[/page][/surround]
[surround="hero_button"][page="_SEARCH:catalogues:index:faqs"]{!config:STARTER_FAQ}[/page][/surround]
[/surround]

[block failsafe="1"]main_search[/block]
[/semihtml]
COMCODE;
    }
}
