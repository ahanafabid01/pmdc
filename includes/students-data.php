<?php
/**
 * students-data.php
 * Data layer for PMDC Students
 */
require_once __DIR__ . '/config.php';

/* ── DB connection ──────────────────────────────────────────────────── */
function pmdc_students_db() { return db(); }

/* ── Ensure table exists ────────────────────────────────────────────── */
function pmdc_students_init() {
    $db = pmdc_students_db();
    if (!$db) return false;
    $db->exec("CREATE TABLE IF NOT EXISTS students (
        id               VARCHAR(50) PRIMARY KEY,
        name             VARCHAR(255) NOT NULL,
        initials         VARCHAR(5) NOT NULL,
        roll             VARCHAR(50) NOT NULL,
        regno            VARCHAR(50) NOT NULL,
        year             VARCHAR(20) NOT NULL,
        academic_group   VARCHAR(50) NOT NULL,
        optional_subject VARCHAR(100),
        section          VARCHAR(20),
        session          VARCHAR(50),
        institution      VARCHAR(255),
        
        dob              DATE,
        gender           VARCHAR(20),
        religion         VARCHAR(50),
        blood_group      VARCHAR(10),
        nid              VARCHAR(50),
        birth_cert       VARCHAR(50),
        
        phone            VARCHAR(50),
        email            VARCHAR(255),
        present_addr     TEXT,
        permanent_addr   TEXT,
        
        father_name      VARCHAR(255),
        father_nid       VARCHAR(50),
        father_phone     VARCHAR(50),
        father_occ       VARCHAR(100),
        
        mother_name      VARCHAR(255),
        mother_nid       VARCHAR(50),
        mother_phone     VARCHAR(50),
        mother_occ       VARCHAR(100),
        
        guardian_name    VARCHAR(255),
        guardian_phone   VARCHAR(50),
        guardian_rel     VARCHAR(50),
        
        photo_url        VARCHAR(255),
        color            VARCHAR(20),
        added_date       DATE,
        
        created_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at       TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
    return true;
}
