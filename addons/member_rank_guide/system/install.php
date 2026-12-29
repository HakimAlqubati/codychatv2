<?php
if (!defined('BOOM')) { die(); }
$ad = array(
    'name' => 'member_rank_guide',
    'access' => 0,
    'sql' => "
        CREATE TABLE IF NOT EXISTS boom_rmg_settings (
            id TINYINT UNSIGNED NOT NULL,
            settings_json LONGTEXT NOT NULL,
            published_json LONGTEXT NULL,
            updated_at INT UNSIGNED NOT NULL DEFAULT 0,
            published_at INT UNSIGNED NOT NULL DEFAULT 0,
            seeded_at INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS boom_rmg_categories (
            category_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            slug VARCHAR(80) NOT NULL,
            name VARCHAR(120) NOT NULL,
            icon VARCHAR(50) NOT NULL DEFAULT 'fa-folder',
            color VARCHAR(7) NOT NULL DEFAULT '#000000',
            is_visible TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            PRIMARY KEY (category_id),
            UNIQUE KEY uq_rmg_category_slug (slug)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS boom_rmg_cards (
            card_id INT UNSIGNED NOT NULL AUTO_INCREMENT,
            slug VARCHAR(80) NOT NULL,
            name VARCHAR(120) NOT NULL,
            badge VARCHAR(120) NOT NULL DEFAULT '',
            category_id INT UNSIGNED NULL,
            description MEDIUMTEXT NOT NULL,
            icon_type VARCHAR(8) NOT NULL DEFAULT 'fa',
            icon_value MEDIUMTEXT NOT NULL,
            primary_color VARCHAR(7) NOT NULL DEFAULT '#000000',
            palette_auto TINYINT(1) NOT NULL DEFAULT 1,
            palette_json LONGTEXT NULL,
            is_visible TINYINT(1) NOT NULL DEFAULT 1,
            sort_order INT NOT NULL DEFAULT 0,
            requirements_json LONGTEXT NOT NULL,
            perks_json LONGTEXT NOT NULL,
            design_json LONGTEXT NULL,
            updated_at INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (card_id),
            UNIQUE KEY uq_rmg_card_slug (slug),
            KEY idx_rmg_card_order (sort_order),
            KEY idx_rmg_card_category (category_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
        CREATE TABLE IF NOT EXISTS boom_rmg_audit (
            audit_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
            action_name VARCHAR(80) NOT NULL,
            detail_text VARCHAR(500) NOT NULL DEFAULT '',
            created_at INT UNSIGNED NOT NULL DEFAULT 0,
            PRIMARY KEY (audit_id),
            KEY idx_rmg_audit_created (created_at)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
    "
);
?>
