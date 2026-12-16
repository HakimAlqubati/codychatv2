<?php
if (!defined('BOOM')) { die(); }
$ad = array('name' => 'aps_box_xo', 'access' => 0);
$column = $mysqli->query("SHOW COLUMNS FROM boom_users LIKE 'user_Xo'");
if (!$column || $column->num_rows === 0) {
    $mysqli->query("ALTER TABLE boom_users ADD user_Xo INT(11) NOT NULL DEFAULT 0");
}
$mysqli->query("CREATE TABLE IF NOT EXISTS ps_box_xo (
    id INT(11) NOT NULL AUTO_INCREMENT,
    tid INT(11) NOT NULL DEFAULT 0,
    uid INT(11) NOT NULL DEFAULT 0,
    target_id INT(11) NOT NULL DEFAULT 0,
    room_id INT(11) NOT NULL DEFAULT 0,
    turn INT(11) NOT NULL DEFAULT 0,
    win INT(11) NOT NULL DEFAULT 0,
    win_id INT(11) NOT NULL DEFAULT 0,
    type TINYINT(1) NOT NULL DEFAULT 0,
    A1 VARCHAR(5) NOT NULL DEFAULT '', A2 VARCHAR(5) NOT NULL DEFAULT '', A3 VARCHAR(5) NOT NULL DEFAULT '',
    A4 VARCHAR(5) NOT NULL DEFAULT '', A5 VARCHAR(5) NOT NULL DEFAULT '', A6 VARCHAR(5) NOT NULL DEFAULT '',
    A7 VARCHAR(5) NOT NULL DEFAULT '', A8 VARCHAR(5) NOT NULL DEFAULT '', A9 VARCHAR(5) NOT NULL DEFAULT '',
    created_at INT(11) NOT NULL DEFAULT 0,
    PRIMARY KEY (id), KEY xo_tid (tid), KEY xo_uid (uid)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
$xoColumns = array(
    'target_id' => "INT(11) NOT NULL DEFAULT 0",
    'room_id' => "INT(11) NOT NULL DEFAULT 0",
    'created_at' => "INT(11) NOT NULL DEFAULT 0"
);
foreach ($xoColumns as $name => $definition) {
    $exists = $mysqli->query("SHOW COLUMNS FROM ps_box_xo LIKE '" . $mysqli->real_escape_string($name) . "'");
    if (!$exists || $exists->num_rows === 0) $mysqli->query("ALTER TABLE ps_box_xo ADD `$name` $definition");
}
?>
