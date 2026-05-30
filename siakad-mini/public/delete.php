<?php

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/DosenRepository.php';
require_once __DIR__ . '/../src/ActivityLog.php';


Auth::requireAdmin();

$pdo = getPDO();


$csrfToken = $_GET['csrf'] ?? '';
if (empty($csrfToken) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
    die('Token CSRF tidak valid!');
}

$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    die('ID dosen tidak valid.');
}

$repo = new DosenRepository($pdo);
$dosen = $repo->find($id);

if (!$dosen) {
    die('Dosen tidak ditemukan.');
}


$pdo->beginTransaction();
try {
    $repo->softDelete($id);

    $logger = new ActivityLog($pdo);
    $logger->log(Auth::userId(), 'delete', 'dosen', $id, "Soft delete dosen: {$dosen['nama']}");

    $pdo->commit();
} catch (Exception $e) {
    $pdo->rollBack();
    error_log($e->getMessage());
    die('Gagal menghapus data.');
}


$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

header('Location: index.php?msg=deleted');
exit;
