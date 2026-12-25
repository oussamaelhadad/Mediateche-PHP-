<?php

$env = parse_ini_file(__DIR__ . '/../../.env');

define('DB_HOST', $env['DB_HOST']);
define('DB_NAME', $env['DB_NAME']);
define('DB_USER', $env['DB_USER']);
define('DB_PASSWORD', $env['DB_PASSWORD']);

define('APP_ENV', $env['APP_ENV']);
define('APP_DEBUG', $env['APP_DEBUG']);



try {

    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASSWORD,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
        ]
    );

} catch (PDOException $e) {


    error_log($e->getMessage());

    die("Une erreur est survenue lors de la connexion.");

}