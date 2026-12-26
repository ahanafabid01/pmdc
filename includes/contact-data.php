<?php
/**
 * contact-data.php
 * Data layer for PMDC Contact Messages
 */
require_once __DIR__ . '/config.php';

/* ── DB connection ──────────────────────────────────────────────────── */
function pmdc_contact_db() { return db(); }

/* ── Ensure table exists ────────────────────────────────────────────── */
function pmdc_contact_init() {
    $db = pmdc_contact_db();
    if (!$db) return false;
    $db->exec("CREATE TABLE IF NOT EXISTS contact_messages (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        name        VARCHAR(255) NOT NULL,
        email       VARCHAR(255) NOT NULL,
        phone       VARCHAR(100) DEFAULT '',
        subject     VARCHAR(255) NOT NULL,
        message     TEXT NOT NULL,
        is_read     TINYINT(1) DEFAULT 0,
        created_at  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    return true;
}

/* ── Public CRUD ─────────────────────────────────────────────────────── */
function pmdc_contact_insert($data) {
    pmdc_contact_init();
    $db = pmdc_contact_db();
    if (!$db) return false;

    $stmt = $db->prepare("INSERT INTO contact_messages (name, email, phone, subject, message) VALUES (?, ?, ?, ?, ?)");
    return $stmt->execute([
        $data['name'],
        $data['email'],
        $data['phone'] ?? '',
        $data['subject'],
        $data['message']
    ]);
}
