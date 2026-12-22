<?php /*

 Composr
 Copyright (c) ocProducts, 2004-2016

 See text/EN/licence.txt for full licencing information.

*/

/**
 * @license    http://opensource.org/licenses/cpal_1.0 Common Public Attribution License
 * @copyright  ocProducts Ltd
 * @package    external_db_login
 */

/**
 * Explicit site configuration only. See docs/extended/external-db-reference.md.
 * Use one private schema per site, a Unix socket and a non-persistent connection.
 * Closing the connection releases the per-site provisioning lock on all paths.
 */
function external_db_identify($login, $password, $member)
{
    $cfg = $GLOBALS['SITE_INFO']['external_db_reference'] ?? null;
    if (!is_array($cfg) || !isset($cfg['socket'], $cfg['database'], $cfg['user'], $cfg['password'], $cfg['issuer'])
        || !preg_match('#^/[a-zA-Z0-9_./-]+$#D', $cfg['socket'])
        || !preg_match('/^[A-Za-z0-9_]{1,64}$/D', $cfg['database'])
        || !preg_match('/^[A-Za-z0-9_.-]{1,64}$/D', $cfg['issuer'])
        || !extension_loaded('pdo_mysql') || !defined('PASSWORD_ARGON2ID') || (get_forum_type() !== 'cns')) {
        return null;
    }
    try {
        $db = new PDO('mysql:unix_socket=' . $cfg['socket'] . ';dbname=' . $cfg['database'] . ';charset=utf8mb4', $cfg['user'], $cfg['password'], array(
            PDO::ATTR_EMULATE_PREPARES => false, PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_TIMEOUT => 3,
        ));
        $mode = get_option('one_per_email_address');
        $predicate = ($mode === '2') ? 'email = ?' : 'username = ?';
        $args = array($login);
        if ($mode === '1') {
            $predicate .= ' OR email = ?';
            $args[] = $login;
        }
        $sql = 'SELECT subject, username, email, password_hash, active, verified, birth_date FROM identities WHERE (' . $predicate . ') LIMIT 2';
        $query = $db->prepare($sql);
        $query->execute($args);
        $records = $query->fetchAll(PDO::FETCH_ASSOC);
        if (count($records) !== 1) {
            return null;
        }
        $r = $records[0];
        if (((int) $r['active'] !== 1) || ((int) $r['verified'] !== 1)
            || !preg_match('/^[a-f0-9]{32}$/D', $r['subject'])
            || !preg_match('/^[A-Za-z][A-Za-z0-9_.-]{2,39}$/D', $r['username'])
            || !filter_var($r['email'], FILTER_VALIDATE_EMAIL)
            || (password_get_info($r['password_hash'])['algoName'] !== 'argon2id')
            || !password_verify($password, $r['password_hash'])) {
            return null;
        }

        // Serialise first imports and renames, then reconfirm the provider snapshot.
        if ((int) $db->query("SELECT GET_LOCK(CONCAT('extdb:',MD5(DATABASE())),3)")->fetchColumn() !== 1) {
            return null;
        }
        $query->execute($args);
        if ($query->fetchAll(PDO::FETCH_ASSOC) !== $records) {
            return null;
        }
        $link = $db->prepare('SELECT member_id, joined FROM member_links WHERE issuer=? AND subject=?');
        $link->execute(array($cfg['issuer'], $r['subject']));
        $binding = $link->fetch(PDO::FETCH_ASSOC);
        $id = ($binding === false) ? null : (int) $binding['member_id'];
        if (($member !== null) && ($member['id'] !== $id)) {
            return null;
        }

        $forum = $GLOBALS['FORUM_DB'];
        foreach (array('m_username' => $r['username'], 'm_email_address' => $r['email']) as $column => $value) {
            foreach ($forum->query_select('f_members', array('id'), array($column => $value), '', 2) as $match) {
                if ($match['id'] !== $id) {
                    return null; // Never attach to an existing local account by profile attributes.
                }
            }
        }
        require_code('cns_members_action2');
        $name = $r['username'];
        if ((cns_check_name_valid($name, $id, null, true) !== null) || ($name !== $r['username'])) {
            return null;
        }
        if ($id !== null) {
            $rows = $forum->query_select('f_members', array('m_join_time', 'm_password_compat_scheme'), array('id' => $id), '', 1);
            if (!isset($rows[0]) || ($rows[0]['m_password_compat_scheme'] !== 'extdb')
                || ((int) $binding['joined'] !== $rows[0]['m_join_time']) || is_guest($id)) {
                return null;
            }
            // The first lookup only resolves the ID. Sync during the native check.
            if (($member !== null) && (($member['m_username'] !== $name) || ($member['m_email_address'] !== $r['email']))) {
                $forum->query_update('f_members', array('m_username' => $name, 'm_email_address' => $r['email']), array('id' => $id, 'm_password_compat_scheme' => 'extdb'), '', 1);
            }
            return $id;
        }

        require_code('cns_members_action');
        $day = $month = $year = null;
        if ($r['birth_date'] !== null) {
            list($year, $month, $day) = array_map('intval', explode('-', $r['birth_date']));
            if (!checkdate($month, $day, $year)) {
                return null;
            }
        }
        $joined = time();
        $validated = (get_option('require_new_member_validation') === '1') ? 0 : 1;
        $id = cns_make_member($name, bin2hex(random_bytes(24)), $r['email'], null, $day, $month, $year, array(),
            validated: $validated, join_time: $joined, allow_emails: 0, allow_emails_from_staff: 0, password_compatibility_scheme: 'extdb');
        $insert = $db->prepare('INSERT INTO member_links (issuer,subject,member_id,joined) VALUES (?,?,?,?)');
        $insert->execute(array($cfg['issuer'], $r['subject'], $id, $joined));
        return $id;
    } catch (PDOException $e) {
        // Fail closed on outages, missing schema or conflicting links. No provider data in errors.
        return null;
    }
}
