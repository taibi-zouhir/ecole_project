<?php
// config/config.php

if (ob_get_level() === 0) {
    ob_start();
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Error reporting settings
error_reporting(E_ALL);
ini_set('display_errors', '1');

// Base Paths
define('BASE_PATH', dirname(__DIR__));
define('DB_PATH', BASE_PATH . '/database/school.sqlite');

// Load database auto-initializer
require_once BASE_PATH . '/database/database.php';
require_once BASE_PATH . '/database/init.php';

// Ensure database is initialized
initDatabase();

require_once BASE_PATH . '/includes/functions.php';

// Load System Settings from DB
$db = getDB();
$stmtSettings = $db->query("SELECT * FROM settings WHERE id = 1 LIMIT 1");
$systemSettings = $stmtSettings->fetch(PDO::FETCH_ASSOC);

if (!$systemSettings) {
    $systemSettings = [
        'school_name' => 'Établissement Scolaire Excellence',
        'school_address' => '123 Avenue Mohammed V, Casablanca',
        'school_phone' => '+212 5 22 00 11 22',
        'school_email' => 'contact@ecole-excellence.ma',
        'school_logo' => '',
        'academic_year' => '2025-2026',
        'currency' => 'DH',
        'default_lang' => 'fr'
    ];
}

define('SCHOOL_NAME', $systemSettings['school_name']);
define('SCHOOL_ADDRESS', $systemSettings['school_address']);
define('SCHOOL_PHONE', $systemSettings['school_phone']);
define('SCHOOL_EMAIL', $systemSettings['school_email']);
define('ACADEMIC_YEAR', $systemSettings['academic_year']);
define('CURRENCY', $systemSettings['currency']);

// Handle Language Switch
if (isset($_GET['lang'])) {
    $allowedLangs = ['fr', 'ar'];
    if (in_array($_GET['lang'], $allowedLangs)) {
        $_SESSION['lang'] = $_GET['lang'];
    }
}

if (!isset($_SESSION['lang'])) {
    $_SESSION['lang'] = $systemSettings['default_lang'] ?? 'fr';
}

$currentLang = $_SESSION['lang'];

// Load Translations
$langFile = BASE_PATH . "/lang/{$currentLang}.php";
if (file_exists($langFile)) {
    $translations = require $langFile;
} else {
    $translations = require BASE_PATH . "/lang/fr.php";
}

// Global Translation Function
function __($key, $default = '') {
    global $translations;
    return $translations[$key] ?? ($default !== '' ? $default : $key);
}

