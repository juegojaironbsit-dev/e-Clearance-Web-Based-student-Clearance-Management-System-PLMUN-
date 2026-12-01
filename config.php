<?php
declare(strict_types=1);

// --- Database settings (edit if your MySQL setup differs) ---
const DB_HOST = '127.0.0.1';
const DB_NAME = 'plmun_clearance';
const DB_USER = 'root';
const DB_PASS = '';

const SYSTEM_TITLE = 'Clearance: Web-Based Student Clearance Management System';
const SCHOOL_NAME  = 'Pamantasan ng Lungsod ng Muntinlupa';
const SCHOOL_SHORT = 'PLMun';

session_start();

try {
    $pdo = new PDO(
        'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4',
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $ex) {
    http_response_code(500);
    exit('Database connection failed. Import database/schema.sql first, then check the settings in config.php.');
}

function e($v): string
{
    return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8');
}

function require_role(string $role): void
{
    if (empty($_SESSION['user']) || $_SESSION['user']['role'] !== $role) {
        header('Location: index.php');
        exit;
    }
}

function active_period(PDO $pdo): ?array
{
    $row = $pdo->query('SELECT * FROM clearance_periods WHERE is_active = 1 LIMIT 1')->fetch();
    return $row ?: null;
}

function period_label(array $p): string
{
    $sem = $p['semester'] === 'Summer' ? 'Summer' : $p['semester'] . ' Semester';
    return $sem . ', AY ' . $p['school_year'];
}

function year_label(int $y): string
{
    return [1 => '1st Year', 2 => '2nd Year', 3 => '3rd Year', 4 => '4th Year'][$y] ?? ($y . 'th Year');
}

// Finds the school logo in assets/ whatever its file type (png, jpg, jpeg, webp).
function logo_url(): string
{
    foreach (['png', 'jpg', 'jpeg', 'webp'] as $ext) {
        if (is_file(__DIR__ . '/assets/plmun_logo.' . $ext)) {
            return 'assets/plmun_logo.' . $ext;
        }
    }
    return 'assets/plmun_logo.png'; // missing: the page hides the broken image
}
