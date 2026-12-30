<?php
// database/database.php

function getDB() {
    static $pdo = null;
    if ($pdo === null) {
        $dbDir = dirname(__DIR__) . '/database';
        if (!file_exists($dbDir)) {
            mkdir($dbDir, 0777, true);
        }
        $dbFile = $dbDir . '/school.sqlite';
        
        try {
            $pdo = new PDO("sqlite:" . $dbFile);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
            // Enable Foreign Keys in SQLite
            $pdo->exec("PRAGMA foreign_keys = ON;");
        } catch (PDOException $e) {
            die("Erreur de connexion à la base de données SQLite : " . $e->getMessage());
        }
    }
    return $pdo;
}
