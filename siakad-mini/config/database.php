<?php

declare(strict_types=1);

function getPDO(): PDO {
    static $pdo = null;

    if ($pdo === null) {
        $dsn = "mysql:host=localhost;dbname=siakad_mini;charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];

        try {
            $pdo = new PDO($dsn, 'root', '', $options);
        } catch (PDOException $e) {
            error_log($e->getMessage());
            die('Koneksi database gagal. Pastikan XAMPP/Laragon sudah menyala.');
        }
    }
    return $pdo;
}
