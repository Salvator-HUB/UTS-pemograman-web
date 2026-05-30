<?php

declare(strict_types=1);

class Auth {
    
    public static function check(): void {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        if (empty($_SESSION['user_id'])) {
            header('Location: login.php');
            exit;
        }
    }

    
    public static function requireAdmin(): void {
        self::check();
        if (($_SESSION['role'] ?? '') !== 'admin') {
            http_response_code(403);
            die('Akses Ditolak: Halaman ini hanya untuk Admin.');
        }
    }

    
    public static function isAdmin(): bool {
        return ($_SESSION['role'] ?? '') === 'admin';
    }

    
    public static function userId(): ?int {
        return isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : null;
    }

    
    public static function username(): string {
        return $_SESSION['username'] ?? 'Unknown';
    }

    
    public static function role(): string {
        return $_SESSION['role'] ?? '';
    }
}
