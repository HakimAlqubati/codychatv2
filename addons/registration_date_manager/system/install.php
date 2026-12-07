<?php
if(!defined('BOOM')){ die(); }
$ad = array(
    'name'=>'registration_date_manager',
    'access'=>90,
    'custom1'=>'1.0.1',
    'sql'=>"CREATE TABLE IF NOT EXISTS boom_registration_date_audit (
        audit_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        admin_id INT UNSIGNED NOT NULL,
        target_id INT UNSIGNED NOT NULL,
        old_join INT NOT NULL,
        new_join INT NOT NULL,
        reason VARCHAR(255) NOT NULL DEFAULT '',
        created_at INT UNSIGNED NOT NULL,
        KEY idx_reg_date_target (target_id),
        KEY idx_reg_date_created (created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"
);
?>
