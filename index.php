<?php
// index.php
require_once __DIR__ . '/config/config.php';

if (isset($_SESSION['logged_in']) && $_SESSION['logged_in'] === true) {
    redirect('/dashboard.php');
} else {
    redirect('/login.php');
}
