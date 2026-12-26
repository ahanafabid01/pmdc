<?php
/**
 * staff-data.php
 * Data layer for PMDC Teachers & Staff
 */
require_once __DIR__ . '/config.php';

/* ── DB connection ──────────────────────────────────────────────────── */
function pmdc_staff_db() { return db(); }

/* ── Ensure table exists ────────────────────────────────────────────── */
function pmdc_staff_init() {
    $db = pmdc_staff_db();
    if (!$db) return false;
    $db->exec("CREATE TABLE IF NOT EXISTS staff (
        id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name          VARCHAR(255)  NOT NULL,
        designation   VARCHAR(255)  NOT NULL,
        category      ENUM('teacher', 'admin', 'support') NOT NULL DEFAULT 'teacher',
        is_principal  TINYINT(1)    NOT NULL DEFAULT 0,
        subject       VARCHAR(255)  DEFAULT '—',
        qualification VARCHAR(255)  DEFAULT 'N/A',
        email         VARCHAR(255)  DEFAULT 'N/A',
        phone         VARCHAR(100)  DEFAULT 'N/A',
        photo         VARCHAR(255)  NULL,
        created_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP,
        updated_at    TIMESTAMP     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    return true;
}

function pmdc_staff_get_all(): array {
    return q('SELECT * FROM staff ORDER BY is_principal DESC, category, id')->fetchAll();
}
