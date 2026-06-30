<?php
define('DB_HOST', 'sql206.infinityfree.com'); // ganti sesuai yang dikasih
define('DB_NAME', 'if0_42296680_wardrobetracker');   // ganti
define('DB_USER', 'if0_42296680');             // ganti
define('DB_PASS', 'passwordkamu');            // ganti
define('DB_CHAR', 'utf8mb4');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHAR;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
    }
    return $pdo;
}