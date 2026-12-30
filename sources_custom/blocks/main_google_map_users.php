<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    user_mappr
 */

/**
 * Block class.
 */
class Block_main_google_map_users
{
    /**
     * Find details of the block.
     *
     * @return ?array Map of block info (null: block is disabled).
     */
    public function info()
    {
        $info = array();
        $info['author'] = 'Kamen / Chris Graham / temp1024';
        $info['organisation'] = 'Miscellaneous';
        $info['hacked_by'] = null;
        $info['hack_version'] = null;
        $info['version'] = 3;
        $info['update_require_upgrade'] = true;
        $info['locked'] = false;
        $info['parameters'] = array('title', 'region', 'cluster', 'filter_usergroup', 'filter_term', 'geolocate_user', 'username_prefix', 'latitude', 'longitude', 'width', 'height', 'zoom', 'center');
        return $info;
    }

    /**
     * Install the block.
     *
     * @param  ?integer $upgrade_from What version we're upgrading from (null: new install)
     * @param  ?integer $upgrade_from_hack What hack version we're upgrading from (null: new-install/not-upgrading-from-a-hacked-version)
     */
    public function install($upgrade_from = null, $upgrade_from_hack = null)
    {
        // Never import, repair or remove existing GPS profile fields.
        $db = $GLOBALS['SITE_DB'];
        if (!$db->table_exists('user_mappr_shares', true)) {
            $db->create_table('user_mappr_shares', array(
                'um_member' => '*MEMBER',
                'um_joined' => '*TIME',
                'um_revision' => 'INTEGER',
                'um_shared' => 'BINARY',
                'um_lat' => '?INTEGER',
                'um_lon' => '?INTEGER',
            ));
        }
    }

    public function uninstall()
    {
        // Do not restore previous sharing decisions on reinstall.
        $db = $GLOBALS['SITE_DB'];
        if ($db->table_exists('user_mappr_shares')) {
            $db->query('UPDATE ' . $db->get_table_prefix() . 'user_mappr_shares SET um_shared=0,um_lat=NULL,um_lon=NULL,um_revision=um_revision+1 WHERE um_shared=1');
        }
    }

    // Only the empty frame can be cached by a parent page.
    public function run($map)
    {
        require_lang('google_map_users');
        $params = array();
        foreach (array('filter_usergroup', 'filter_term') as $key) {
            if (isset($map[$key]) && $map[$key] !== '') {
                $params[$key] = $map[$key];
            }
        }
        $url = get_base_url() . '/data_custom/set_coordinates.php';
        if ($params !== array()) {
            $url .= '?' . http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        }
        return do_template('BLOCK_MAIN_GOOGLE_MAP_USERS', array(
            '_GUID' => '4c80efbd5d31183196ea0f6265f07921',
            'TITLE' => empty($map['title']) ? do_lang('UM_TITLE') : $map['title'],
            'MAP_URL' => $url,
            'WIDTH' => self::dimension($map['width'] ?? '', '100%'),
            'HEIGHT' => self::dimension($map['height'] ?? '', '520px'),
        ));
    }

    private static function dimension($value, $default)
    {
        if (is_numeric($value)) {
            $value .= 'px';
        }
        return preg_match('/^[1-9][0-9]{0,3}(px|%|em|rem|vh|vw)$/D', $value) ? $value : $default;
    }
}

/** The map has its own consent records. Profile coordinates are never queried. */
class User_mappr_sharing
{
    public static function eligible($row)
    {
        return is_array($row) && isset($row['id'], $row['m_join_time'], $row['m_validated'], $row['m_is_perm_banned'], $row['m_validated_email_confirm_code'])
            && !is_guest($row['id']) && $row['m_validated'] == 1 && $row['m_is_perm_banned'] == 0
            && $row['m_validated_email_confirm_code'] === '';
    }

    // Half-degree ticks, offset so even unsigned integer columns are portable.
    public static function tick($value, $limit)
    {
        if (!is_string($value) || !preg_match('/^-?[0-9]{1,3}(?:\.[0-9]{1,12})?$/D', $value) || abs(floatval($value)) > $limit) {
            return null;
        }
        return intval(round(floatval($value) * 2)) + 2 * $limit;
    }

    public static function point($share)
    {
        if (!isset($share['um_shared'], $share['um_lat'], $share['um_lon']) || $share['um_shared'] != 1
            || !is_int($share['um_lat']) || !is_int($share['um_lon'])
            || $share['um_lat'] < 0 || $share['um_lat'] > 360 || $share['um_lon'] < 0 || $share['um_lon'] > 720) {
            return null;
        }
        return array(($share['um_lat'] - 180) / 2, ($share['um_lon'] - 360) / 2);
    }

    public static function owner($member)
    {
        return array('um_member' => $member['id'], 'um_joined' => $member['m_join_time']);
    }

    public static function current($member)
    {
        $rows = $GLOBALS['SITE_DB']->query_select('user_mappr_shares', array('*'), self::owner($member), '', 1);
        return $rows[0] ?? array('um_revision' => 0);
    }

    // The caller checks the current session and CSRF token before any mutation.
    public static function change($member, $post)
    {
        if (!self::eligible($member) || $member['id'] !== get_member() || isset($post['mid'])) {
            return false;
        }
        $current = self::current($member);
        $revision = $current['um_revision'];
        if (($post['revision'] ?? '') !== strval($revision)) {
            return false;
        }
        $action = $post['action'] ?? '';
        if ($action === 'share' && ($post['consent'] ?? '') === 'yes') {
            $lat = self::tick($post['latitude'] ?? null, 90);
            $lon = self::tick($post['longitude'] ?? null, 180);
            if ($lat === null || $lon === null) {
                return false;
            }
        } elseif ($action === 'withdraw') {
            $lat = $lon = null;
        } else {
            return false;
        }
        $db = $GLOBALS['SITE_DB'];
        $key = self::owner($member);
        $values = array('um_revision' => $revision + 1, 'um_shared' => intval($action === 'share'), 'um_lat' => $lat, 'um_lon' => $lon);
        if ($revision === 0) {
            $db->query_insert('user_mappr_shares', $key + $values, false, true);
        } else {
            $db->query_update('user_mappr_shares', $values, $key + array('um_revision' => $revision));
        }
        $fresh = self::current($member);
        foreach ($values as $field => $value) {
            if (!array_key_exists($field, $fresh) || $fresh[$field] !== $value) {
                return false;
            }
        }
        return true;
    }

    public static function markers($viewer, $groups, $term)
    {
        if (!self::eligible($viewer) || $viewer['id'] !== get_member() || !has_actual_page_access(get_member(), 'members')) {
            return array();
        }
        require_code('users2');
        $out = array();
        $after = -1;
        $db = $GLOBALS['SITE_DB'];
        $forum = $GLOBALS['FORUM_DB'];
        do {
            $shares = $db->query_select('user_mappr_shares', array('*'), array('um_shared' => 1), ' AND um_member>' . strval($after) . ' ORDER BY um_member,um_joined DESC', 200);
            if (empty($shares)) {
                break;
            }
            $ids = array();
            foreach ($shares as $share) {
                $after = intval($share['um_member']);
                $ids[$after] = $after;
            }
            $rows = $forum->query('SELECT id,m_username,m_primary_group,m_join_time,m_validated,m_is_perm_banned,m_validated_email_confirm_code FROM ' . $forum->get_table_prefix() . 'f_members WHERE id IN (' . implode(',', $ids) . ')');
            $accounts = list_to_map('id', $rows);
            foreach ($shares as $share) {
                $id = $share['um_member'];
                $row = $accounts[$id] ?? null;
                $point = self::point($share);
                if ($point === null || !self::eligible($row) || $row['m_join_time'] !== $share['um_joined']
                    || ($groups !== null && !in_array($row['m_primary_group'], $groups))
                    || member_blocked($id, get_member()) || member_blocked(get_member(), $id)) {
                    continue;
                }
                $name = $GLOBALS['FORUM_DRIVER']->get_displayname($row['m_username']);
                if ($term === '' || stripos($name, $term) !== false) {
                    $out[$id] = array('name' => $name, 'point' => $point);
                }
            }
        } while (count($shares) === 200);
        return $out;
    }
}
