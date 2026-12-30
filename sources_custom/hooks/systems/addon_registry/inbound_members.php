<?php
class Hook_addon_registry_inbound_members
{
    public function get_chmod_array($runtime = false) { return []; }
    public function get_version() { return cms_version_number(); }
    public function get_category() { return 'Development'; }
    public function get_author() { return 'Extended'; }
    public function get_copyright_attribution() { return []; }
    public function get_licence() { return 'Licensed on the same terms as Composr'; }
    public function get_description() { return 'Manual inbound time zone snapshots with individual super-administrator review. Requires explicit installation and local identity links.'; }
    public function get_applicable_tutorials() { return []; }
    public function get_dependencies() { return ['requires'=>['Conversr'], 'recommends'=>[], 'conflicts_with'=>[]]; }
    public function get_default_icon() { return 'addon_type/third_party'; }
    public function get_file_list()
    {
        return [
            'sources_custom/hooks/systems/addon_registry/inbound_members.php',
            'sources_custom/inbound_members.php',
            'adminzone/pages/modules_custom/admin_inbound_members.php',
        ];
    }
}
