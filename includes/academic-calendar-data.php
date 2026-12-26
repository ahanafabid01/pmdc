<?php
/**
 * includes/academic-calendar-data.php
 * Data layer for Academic Calendar (one file per year).
 */

if (!defined('DB_NAME')) {
    require_once __DIR__ . '/config.php';
}

define('ACAL_UPLOAD_DIR', dirname(__DIR__) . '/uploads/academic-calendar/');

/* ── Ensure upload directory exists ─────────────────────── */
function acal_init() {
    if (!is_dir(ACAL_UPLOAD_DIR)) mkdir(ACAL_UPLOAD_DIR, 0755, true);

    $db = acal_db();
    if ($db) {
        $db->exec("CREATE TABLE IF NOT EXISTS academic_calendars (
            id           INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            year         SMALLINT UNSIGNED NOT NULL UNIQUE,
            filename     VARCHAR(255) NOT NULL,
            file_type    ENUM('image','pdf') NOT NULL DEFAULT 'image',
            uploaded_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    }
}

/* ── DB connection ────────────────────────────────────────── */
function acal_db() { return db(); }

function acal_list(): array { return q('SELECT * FROM academic_calendars ORDER BY year DESC')->fetchAll(); }
