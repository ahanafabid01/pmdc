<?php
/**
 * Shared announcement data for public listing, detail pages, and admin portal.
 */

if (!defined('DB_NAME')) {
    require_once __DIR__ . '/config.php';
}

function pmdc_announcements_db() { return db(); }

function pmdc_generate_slug($title) {
    $slug = strtolower(trim($title));
    $slug = preg_replace('/[^a-z0-9\s\-]/', '', $slug);
    $slug = preg_replace('/[\s\-]+/', '-', $slug);
    return trim($slug, '-');
}

/** Bangla titles leave an empty slug, so those notices are linked by id instead (NULL never collides). */
function pmdc_unique_slug(string $title, int $id = 0): ?string {
    $base = substr(pmdc_generate_slug($title), 0, 200);
    if ($base === '' || ctype_digit($base)) return null;
    for ($s = $base, $i = 2; q('SELECT 1 FROM pmdc_announcements WHERE slug = ? AND id <> ?', [$s, $id])->fetch(); $i++) $s = "$base-$i";
    return $s;
}

function pmdc_announcements_init() {
    $db = pmdc_announcements_db();
    $check = $db->query("SHOW TABLES LIKE 'pmdc_announcements'");
    if ($check && $check->rowCount() > 0) {
        $check_col = $db->query("SHOW COLUMNS FROM pmdc_announcements LIKE 'slug'");
        if ($check_col && $check_col->rowCount() == 0) {
            $db->exec("ALTER TABLE pmdc_announcements ADD COLUMN slug VARCHAR(255) UNIQUE AFTER title");
            $rows = $db->query("SELECT id, title FROM pmdc_announcements")->fetchAll();
            $upd = $db->prepare("UPDATE pmdc_announcements SET slug = ? WHERE id = ?");
            foreach ($rows as $r) {
                $upd->execute([pmdc_unique_slug($r['title'], (int)$r['id']), $r['id']]);
            }
        }
        return true;
    }

    $sql = "CREATE TABLE pmdc_announcements (
        id INT AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(255) NOT NULL,
        slug VARCHAR(255) UNIQUE,
        category VARCHAR(50) DEFAULT 'notice',
        category_label VARCHAR(50) DEFAULT 'Notice',
        badge_label VARCHAR(50) DEFAULT '',
        badge_class VARCHAR(50) DEFAULT '',
        date DATE NOT NULL,
        author VARCHAR(100) DEFAULT 'Administration',
        published TINYINT(1) DEFAULT 1,
        body TEXT NOT NULL,
        attachment LONGTEXT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;";

    if ($db->exec($sql) !== false) {

    }
    return true;
}

function pmdc_get_published_announcements() {
    pmdc_announcements_init();
    $db = pmdc_announcements_db();
    if (!$db) return [];

    $stmt = $db->query("SELECT * FROM pmdc_announcements WHERE published = 1 AND audience = 'public' AND date <= CURDATE() ORDER BY date DESC, created_at DESC");
    $rows = $stmt->fetchAll();
    
    foreach ($rows as &$row) {
        if ($row['attachment']) {
            $row['attachment'] = json_decode($row['attachment'], true);
        } else {
            $row['attachment'] = null;
        }
    }
    return $rows;
}

function pmdc_find_published_announcement_by_id($id) {
    pmdc_announcements_init();
    $db = pmdc_announcements_db();
    if (!$db) return null;

    $stmt = $db->prepare("SELECT * FROM pmdc_announcements WHERE id = ? AND published = 1 AND audience = 'public' AND date <= CURDATE() LIMIT 1");
    $stmt->execute([(int)$id]);
    $row = $stmt->fetch();
    
    if ($row) {
        if ($row['attachment']) {
            $row['attachment'] = json_decode($row['attachment'], true);
        } else {
            $row['attachment'] = null;
        }
        return $row;
    }
    return null;
}

function pmdc_find_published_announcement_by_slug($slug) {
    pmdc_announcements_init();
    $db = pmdc_announcements_db();
    if (!$db) return null;

    $stmt = $db->prepare("SELECT * FROM pmdc_announcements WHERE slug = ? AND published = 1 AND audience = 'public' AND date <= CURDATE() LIMIT 1");
    $stmt->execute([$slug]);
    $row = $stmt->fetch();
    
    if ($row) {
        if ($row['attachment']) {
            $row['attachment'] = json_decode($row['attachment'], true);
        } else {
            $row['attachment'] = null;
        }
        return $row;
    }
    return null;
}

function notice_url(array $n): string { return BASE_URL . '/announcement/' . ($n['slug'] ?: $n['id']); }
function notice_kind(string $c): string {
    return ['academic' => t('একাডেমিক', 'Academic'), 'admission' => t('ভর্তি', 'Admission'), 'event' => t('অনুষ্ঠান', 'Event')][$c] ?? t('নোটিশ', 'Notice');
}
/** Rows of the notice list, used on the home page and the notices page. */
function notice_rows(array $list): void { ?>
<ul class="notices"><?php foreach ($list as $n): ?><li data-kind="<?= h($n['category']) ?>"><a href="<?= h(notice_url($n)) ?>"><time class="day" datetime="<?= h($n['date']) ?>"><b><?= ldate($n['date'], 'j') ?></b><span><?= ldate($n['date'], lang() === 'en' ? 'M' : 'F') ?></span></time><span class="n-text"><b><?= h($n['title']) ?></b><small><?= h(notice_kind($n['category'])) ?><?= date('Y') === substr($n['date'], 0, 4) ? '' : ' · ' . ldate($n['date'], 'Y') ?></small></span></a></li><?php endforeach; ?></ul>
<?php }
