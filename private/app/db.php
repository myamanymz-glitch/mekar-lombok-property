<?php
declare(strict_types=1);

function ml_db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    $file = (string) ml_cfg('database', ML_STORAGE . '/site.sqlite');
    $dir = dirname($file);
    if (!is_dir($dir)) {
        @mkdir($dir, 0755, true);
    }
    $pdo = new PDO('sqlite:' . $file, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $pdo->exec('PRAGMA busy_timeout = 5000');
    $pdo->exec('PRAGMA foreign_keys = ON');
    ml_migrate($pdo);
    return $pdo;
}

function ml_migrate(PDO $db): void
{
    $db->exec("
        CREATE TABLE IF NOT EXISTS settings (k TEXT PRIMARY KEY, v TEXT);
        CREATE TABLE IF NOT EXISTS admins (
            id INTEGER PRIMARY KEY,
            username TEXT UNIQUE NOT NULL,
            pass TEXT NOT NULL,
            created_at TEXT
        );
        CREATE TABLE IF NOT EXISTS login_fails (ip TEXT, at INTEGER);
        CREATE TABLE IF NOT EXISTS areas (
            id INTEGER PRIMARY KEY,
            name TEXT NOT NULL,
            slug TEXT UNIQUE NOT NULL,
            region TEXT DEFAULT '',
            intro_en TEXT DEFAULT '',
            intro_id TEXT DEFAULT '',
            sort INTEGER DEFAULT 0
        );
        CREATE TABLE IF NOT EXISTS listings (
            id INTEGER PRIMARY KEY,
            ref TEXT DEFAULT '',
            slug TEXT UNIQUE,
            published INTEGER DEFAULT 0,
            availability TEXT DEFAULT 'available',
            offer TEXT DEFAULT 'sale',
            type TEXT DEFAULT 'villa',
            area_id INTEGER,
            address TEXT DEFAULT '',
            lat REAL,
            lng REAL,
            title_en TEXT DEFAULT '',
            title_id TEXT DEFAULT '',
            summary_en TEXT DEFAULT '',
            summary_id TEXT DEFAULT '',
            desc_en TEXT DEFAULT '',
            desc_id TEXT DEFAULT '',
            price INTEGER DEFAULT 0,
            price_unit TEXT DEFAULT 'total',
            price_total INTEGER DEFAULT 0,
            tenure TEXT DEFAULT 'freehold',
            lease_years INTEGER,
            certificate TEXT DEFAULT '',
            zoning TEXT DEFAULT '',
            land_m2 REAL,
            building_m2 REAL,
            bedrooms INTEGER,
            bathrooms INTEGER,
            year_built INTEGER,
            features TEXT DEFAULT '',
            featured INTEGER DEFAULT 0,
            is_demo INTEGER DEFAULT 0,
            views INTEGER DEFAULT 0,
            created_at TEXT,
            updated_at TEXT
        );
        CREATE TABLE IF NOT EXISTS photos (
            id INTEGER PRIMARY KEY,
            listing_id INTEGER,
            token TEXT DEFAULT '',
            file TEXT NOT NULL,
            position INTEGER DEFAULT 0,
            created_at TEXT
        );
        CREATE INDEX IF NOT EXISTS ix_listings_pub ON listings(published, availability);
        CREATE INDEX IF NOT EXISTS ix_listings_area ON listings(area_id);
        CREATE INDEX IF NOT EXISTS ix_photos_listing ON photos(listing_id, position);
    ");

    $ver = (int) $db->query("SELECT v FROM settings WHERE k='schema'")->fetchColumn();
    if ($ver < 1) {
        ml_default_settings($db);
        if (ml_cfg('seed_demo', true)) {
            ml_seed_demo($db);
        }
        $db->exec("INSERT OR REPLACE INTO settings(k, v) VALUES('schema', '1')");
        $ver = 1;
    }
    if ($ver < 2) {
        // Roles: every existing login becomes an admin
        $cols = array_column($db->query('PRAGMA table_info(admins)')->fetchAll(), 'name');
        if (!in_array('role', $cols, true)) {
            $db->exec("ALTER TABLE admins ADD COLUMN role TEXT NOT NULL DEFAULT 'admin'");
        }
        $db->exec("INSERT OR REPLACE INTO settings(k, v) VALUES('schema', '2')");
    }
    if ($ver < 3) {
        // A photo per area (Admin -> Areas)
        $cols = array_column($db->query('PRAGMA table_info(areas)')->fetchAll(), 'name');
        if (!in_array('image', $cols, true)) {
            $db->exec("ALTER TABLE areas ADD COLUMN image TEXT DEFAULT ''");
        }
        $db->exec("INSERT OR REPLACE INTO settings(k, v) VALUES('schema', '3')");
    }
}

function ml_settings(bool $reload = false): array
{
    static $cache = null;
    if ($cache === null || $reload) {
        $cache = [];
        foreach (ml_db()->query('SELECT k, v FROM settings') as $r) {
            $cache[$r['k']] = $r['v'];
        }
    }
    return $cache;
}

function ml_set_setting(string $k, string $v): void
{
    $st = ml_db()->prepare('INSERT OR REPLACE INTO settings(k, v) VALUES(?, ?)');
    $st->execute([$k, $v]);
}

function ml_q(string $sql, array $params = []): PDOStatement
{
    $st = ml_db()->prepare($sql);
    $st->execute($params);
    return $st;
}
