<?php
// Only on a disposable, network-disabled MySQL 8 server. Creates a private
// synthetic schema and leaves it for inspection. No CMS bootstrap or web route.
if (PHP_SAPI !== 'cli') {
    exit;
}

function require_code($name)
{
    require_once dirname(__DIR__, 3) . '/sources/' . $name . '.php';
}

function get_forum_type()
{
    return 'cns';
}

function expect63($ok, $reason)
{
    if (!$ok) {
        throw new RuntimeException($reason);
    }
}

require_code('database/mysqli');
require_code('database/mysql_pdo');
$IN_MINIKERNEL_VERSION = false;
$socket = ini_get('mysqli.default_socket');
expect63($socket && ($socket === ini_get('pdo_mysql.default_socket')) && (realpath($socket) === $socket) && !str_contains($socket, ';') && (filetype($socket) === 'socket'), 'Set both private sockets');
$user = getenv('CMS63_USER') ?: 'root';
$password = getenv('CMS63_PASSWORD') ?: '';
$admin = new PDO('mysql:unix_socket=' . $socket, $user, $password);
expect63($admin->query('SELECT @@skip_networking')->fetchColumn() == 1, 'Requires private server');
$admin->exec('SET NAMES utf8mb4');
$default = $admin->query('SELECT @@collation_connection')->fetchColumn();
expect63($default === 'utf8mb4_0900_ai_ci', 'Use a stock MySQL 8 default');
$name = 'collation63_' . bin2hex(random_bytes(5));
$admin->exec("CREATE DATABASE `$name`");
$admin->exec("USE `$name`");
$admin->exec("CREATE TABLE x_content_privacy (content_id varchar(20) COLLATE utf8mb4_general_ci PRIMARY KEY)");
$admin->exec("CREATE TABLE x_seo_meta_keywords (meta_for_id varchar(20) COLLATE utf8mb4_general_ci PRIMARY KEY)");
$admin->exec("CREATE TABLE y_content_privacy (content_id varchar(20) COLLATE utf8mb4_bin PRIMARY KEY)");
$admin->exec("CREATE TABLE y_seo_meta_keywords (meta_for_id varchar(20) COLLATE utf8mb4_general_ci PRIMARY KEY)");
$admin->exec("INSERT INTO x_content_privacy VALUES ('42')");
echo "Testing $name\n";
foreach (array('mysqli', 'mysql_pdo') as $type) {
    $class = 'Database_Static_' . $type;
    foreach (array(
        array('x_', $name, '', 'utf8mb4_general_ci'),
        array('x_', $name, 'utf8mb4_bin', 'utf8mb4_bin'),
        array('x_', 'other', '', $default),
        array('y_', $name, '', $default),
        array('absent_', $name, '', $default),
    ) as list($prefix, $site, $override, $expected)) {
        $SITE_INFO = array('database_charset' => 'utf8mb4', 'table_prefix' => $prefix, 'db_site' => $site, 'database_collation' => $override);
        $driver = new $class();
        $connection = $driver->db_get_connection(false, $name, 'localhost', $user, $password);
        $db = is_array($connection) ? $connection[0] : $connection;
        $scalar = function ($sql) use ($db) {
            $result = $db->query($sql);
            return ($db instanceof mysqli) ? $result->fetch_row()[0] : $result->fetchColumn();
        };
        expect63($scalar('SELECT @@collation_connection') === $expected, "$type $prefix expected $expected");
        if ($expected === 'utf8mb4_general_ci') {
            expect63($scalar('SELECT COUNT(*) FROM x_content_privacy WHERE content_id=CAST(42 AS CHAR(20))') == 1, 'ID comparison failed');
        }
    }
    echo "$type passed\n";
}
