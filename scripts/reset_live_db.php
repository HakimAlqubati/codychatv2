<?php
/**
 * CLI-only live/local database reset script for CodyChat 11.
 * Drops all existing tables in BOOM_DNAME, imports scripts/schema_seed.sql,
 * applies client settings (Lite theme, Arabic, bbfv 1.05), and creates owner user `hakim`.
 *
 * Usage: php scripts/reset_live_db.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit("Forbidden: CLI only.\n");
}

$rootDir = dirname(__DIR__);
require_once $rootDir . '/system/database.php';

$seedFile = __DIR__ . '/schema_seed.sql';
if (!is_file($seedFile) || !is_readable($seedFile)) {
    fwrite(STDERR, "Error: schema_seed.sql not found at {$seedFile}\n");
    exit(1);
}

$mysqli = @new mysqli(BOOM_DHOST, BOOM_DUSER, BOOM_DPASS, BOOM_DNAME);
if ($mysqli->connect_errno) {
    fwrite(STDERR, "MySQL connection failed (" . $mysqli->connect_errno . "): " . $mysqli->connect_error . "\n");
    exit(1);
}
$mysqli->set_charset('utf8mb4');

echo "[1/4] Dropping all existing tables in '" . BOOM_DNAME . "'...\n";
$mysqli->query('SET FOREIGN_KEY_CHECKS = 0');
$res = $mysqli->query('SHOW TABLES');
if ($res) {
    while ($row = $res->fetch_array(MYSQLI_NUM)) {
        $table = $mysqli->real_escape_string($row[0]);
        if (!$mysqli->query("DROP TABLE IF EXISTS `{$table}`")) {
            fwrite(STDERR, "Failed dropping table {$table}: " . $mysqli->error . "\n");
            exit(1);
        }
    }
    $res->free();
}

echo "[2/4] Importing clean CodyChat 11 schema & seed...\n";
$sql = file_get_contents($seedFile);
if ($sql === false || trim($sql) === '') {
    fwrite(STDERR, "Error reading schema_seed.sql\n");
    exit(1);
}
if (!$mysqli->multi_query($sql)) {
    fwrite(STDERR, "SQL import error: " . $mysqli->error . "\n");
    exit(1);
}
do {
    if ($r = $mysqli->store_result()) {
        $r->free();
    }
} while ($mysqli->more_results() && $mysqli->next_result());

if ($mysqli->errno) {
    fwrite(STDERR, "SQL import error after multi_query: " . $mysqli->error . "\n");
    exit(1);
}
$mysqli->query('SET FOREIGN_KEY_CHECKS = 1');

echo "[3/4] Applying client settings & creating owner user 'hakim'...\n";
$domain = rtrim((string) BOOM_DOMAIN, '/');
$titleEsc = $mysqli->real_escape_string('شات أونس العرب');
$domainEsc = $mysqli->real_escape_string($domain);

$mysqli->query("UPDATE `boom_setting` SET `title` = '{$titleEsc}', `domain` = '{$domainEsc}', `default_theme` = 'Lite', `language` = 'Arabic', `bbfv` = '1.05'");

$now = time();
$passHash = $mysqli->real_escape_string(password_hash('hakim@123', PASSWORD_BCRYPT));
$existing = $mysqli->query("SELECT `user_id` FROM `boom_users` WHERE `user_name` = 'hakim' LIMIT 1");
if ($existing && $existing->num_rows > 0) {
    $row = $existing->fetch_assoc();
    $uid = (int) $row['user_id'];
    $mysqli->query("UPDATE `boom_users` SET `user_password` = '{$passHash}', `user_rank` = 100, `user_theme` = 'Lite', `user_language` = 'Arabic', `user_status` = 1, `user_delete` = 0 WHERE `user_id` = {$uid}");
} else {
    $mysqli->query("INSERT INTO `boom_users` (`user_name`, `user_password`, `user_email`, `user_ip`, `user_join`, `last_action`, `user_language`, `user_timezone`, `user_status`, `user_color`, `user_rank`, `user_level`, `user_roomid`, `user_theme`, `user_tumb`, `session_id`, `user_verify`) VALUES ('hakim', '{$passHash}', 'hakim@codychat.local', '127.0.0.1', {$now}, {$now}, 'Arabic', 'Asia/Riyadh', 1, 'user', 100, 1, 1, 'Lite', 'default_avatar.png', 1, 1)");
    $uid = (int) $mysqli->insert_id;
    $mysqli->query("INSERT IGNORE INTO `boom_exp` (`uid`, `exp_current`, `exp_week`, `exp_month`, `exp_total`) VALUES ({$uid}, 0, 0, 0, 0)");
    $mysqli->query("INSERT IGNORE INTO `boom_users_data` (`uid`) VALUES ({$uid})");
}

echo "[4/4] Syncing system/settings.php cache...\n";
$settingsFile = $rootDir . '/system/settings.php';
if (is_file($settingsFile) && is_writable($settingsFile)) {
    $settingsContent = file_get_contents($settingsFile);
    if ($settingsContent !== false) {
        $settingsContent = preg_replace('/(\$setting\[\'default_theme\'\]\s*=\s*\')[^\']*(\')/', "\${1}Lite\${2}", $settingsContent);
        $settingsContent = preg_replace('/(\$setting\[\'bbfv\'\]\s*=\s*\')[^\']*(\')/', "\${1}1.05\${2}", $settingsContent);
        $settingsContent = preg_replace('/(\$setting\[\'domain\'\]\s*=\s*\')[^\']*(\')/', "\${1}" . addslashes($domain) . "\${2}", $settingsContent);
        file_put_contents($settingsFile, $settingsContent);
    }
}

echo "DONE! Database '" . BOOM_DNAME . "' reset complete. Owner user 'hakim' (rank 100) is ready.\n";
