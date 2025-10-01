<?php
/**
 * db.php
 * - PDO কানেকশন (auto-create database if missing)
 * - Schema ensure/upgrade (users, switches)
 * - Safe function guards to avoid redeclare
 * - HTML escape helper h()
 *
 * 👉 XAMPP ডিফল্ট সেটিং:
 *    DB: switch | USER: root | PASS: (empty)
 */

$DB_HOST = '127.0.0.1';  // MySQL host
$DB_NAME = 'switch';     // আপনার ডাটাবেজের নাম (পুরোনো ডেটা অন্য DB-তে হলে এটা বদলান)
$DB_USER = 'root';       // DB user
$DB_PASS = '';           // DB password

/** HTML escape helper */
if (!function_exists('h')) {
    function h($s){ return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
}

/** মূল PDO কানেকশন (ডিবি না থাকলে তৈরি করে) */
if (!function_exists('db')) {
    function db(): PDO {
        global $DB_HOST,$DB_NAME,$DB_USER,$DB_PASS;

        static $pdo = null;
        if ($pdo instanceof PDO) return $pdo;

        $opts = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        // সরাসরি টার্গেট DB-এ কানেক্ট করার চেষ্টা
        try {
            $pdo = new PDO("mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4", $DB_USER, $DB_PASS, $opts);
            return $pdo;
        } catch (PDOException $e) {
            // Unknown database হলে আগে DB বানিয়ে তারপর রিকানেক্ট
            if (strpos($e->getMessage(), 'Unknown database') !== false) {
                $root = new PDO("mysql:host={$DB_HOST};charset=utf8mb4", $DB_USER, $DB_PASS, $opts);
                $root->exec("CREATE DATABASE IF NOT EXISTS `{$DB_NAME}` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;");
                $root = null;
                $pdo = new PDO("mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4", $DB_USER, $DB_PASS, $opts);
                return $pdo;
            }
            throw $e;
        }
    }
}

/** কোনো কলাম আছে কি না—চেক করার হেল্পার */
if (!function_exists('column_exists')) {
    function column_exists(PDO $pdo, string $table, string $column): bool {
        $q = $pdo->prepare("
            SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
            WHERE TABLE_SCHEMA = DATABASE()
              AND TABLE_NAME = ?
              AND COLUMN_NAME = ?
        ");
        $q->execute([$table, $column]);
        return (int)$q->fetchColumn() > 0;
    }
}

/** স্কিমা নিশ্চিতকরণ + আপগ্রেড (বারবার চালালেও সেফ) */
if (!function_exists('ensure_schema')) {
    function ensure_schema(PDO $pdo): void {

        // --- users টেবিল (DB-ভিত্তিক লগইনের জন্য) ---
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS users (
              id INT AUTO_INCREMENT PRIMARY KEY,
              username   VARCHAR(64)  NOT NULL UNIQUE,
              pass_hash  VARCHAR(255) NOT NULL,
              role       ENUM('admin','viewer') NOT NULL DEFAULT 'admin',
              active     TINYINT(1) NOT NULL DEFAULT 1,
              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // --- switches টেবিল (বেস ডেফিনিশন) ---
        // নোট: পুরোনো স্কিমায় enabled না থাকলে ALTER দিয়ে যোগ করব
        $pdo->exec("
            CREATE TABLE IF NOT EXISTS switches (
              id INT AUTO_INCREMENT PRIMARY KEY,
              label      VARCHAR(100) NOT NULL,
              mgmt_ip    VARCHAR(64)  NOT NULL,
              api_user   VARCHAR(64)  NOT NULL,
              api_pass   VARCHAR(128) NOT NULL,
              location   VARCHAR(120)     NULL,
              enabled    TINYINT(1) NOT NULL DEFAULT 1,
              created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
              updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
        ");

        // --- schema upgrade: enabled কলাম মিসিং হলে যোগ করুন ---
        if (!column_exists($pdo, 'switches', 'enabled')) {
            $pdo->exec("ALTER TABLE switches ADD COLUMN enabled TINYINT(1) NOT NULL DEFAULT 1 AFTER location;");
        }

        // পুরোনো রো-গুলোর enabled NULL থাকলে 1 করে দিন
        $pdo->exec("UPDATE switches SET enabled=1 WHERE enabled IS NULL;");
    }
}

/* ---------- include হলেই একবার স্কিমা নিশ্চিত করুন ---------- */
try {
    $___pdo = db();
    ensure_schema($___pdo);
} catch (Throwable $e) {
    http_response_code(500);
    echo "Database init error: ".h($e->getMessage());
    exit;
}
