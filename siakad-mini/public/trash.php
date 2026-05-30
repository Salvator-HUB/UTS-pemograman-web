<?php

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/DosenRepository.php';
require_once __DIR__ . '/../src/ActivityLog.php';


Auth::requireAdmin();

$pdo  = getPDO();
$repo = new DosenRepository($pdo);


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


if (isset($_GET['restore_id'])) {
    $csrfToken = $_GET['csrf'] ?? '';
    if (empty($csrfToken) || !hash_equals($_SESSION['csrf_token'] ?? '', $csrfToken)) {
        die('Token CSRF tidak valid!');
    }

    $restoreId = (int)$_GET['restore_id'];
    
    $pdo->beginTransaction();
    try {
        $dosen = $repo->find($restoreId);
        $repo->restore($restoreId);

        $logger = new ActivityLog($pdo);
        $logger->log(Auth::userId(), 'restore', 'dosen', $restoreId, 
                     "Restore dosen: " . ($dosen['nama'] ?? 'Unknown'));

        $pdo->commit();
    } catch (Exception $e) {
        $pdo->rollBack();
        error_log($e->getMessage());
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    header('Location: trash.php');
    exit;
}

$dosen_terhapus = $repo->getTrashed();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sampah — SIAKAD Mini</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-brand">
            <span class="nav-icon">🎓</span>
            <span>SIAKAD Mini</span>
        </div>
        <div class="nav-links">
            <a href="index.php" class="nav-link">📋 Dosen</a>
            <a href="dashboard.php" class="nav-link">📊 Dashboard</a>
            <a href="trash.php" class="nav-link active">🗑️ Sampah</a>
            <span class="nav-user">
                👤 <?= htmlspecialchars(Auth::username(), ENT_QUOTES, 'UTF-8') ?>
                <span class="badge badge-admin">admin</span>
            </span>
            <a href="logout.php" class="nav-link nav-logout">🚪 Logout</a>
        </div>
    </nav>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>🗑️ Tong Sampah</h1>
                <p class="subtitle">Daftar dosen yang telah dihapus (soft delete). Admin dapat me-restore data.</p>
            </div>
            <a href="index.php" class="btn btn-secondary">← Kembali</a>
        </div>

        <div class="table-wrapper">
            <table class="data-table">
                <thead>
                    <tr>
                        <th>No</th>
                        <th>NIDN</th>
                        <th>Nama</th>
                        <th>Program Studi</th>
                        <th>Dihapus Pada</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($dosen_terhapus)): ?>
                        <tr>
                            <td colspan="6" class="empty-state">
                                ✅ Tong sampah kosong. Tidak ada data yang dihapus.
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($dosen_terhapus as $i => $d): ?>
                        <tr>
                            <td><?= $i + 1 ?></td>
                            <td><code><?= htmlspecialchars($d['nidn'], ENT_QUOTES, 'UTF-8') ?></code></td>
                            <td><?= htmlspecialchars($d['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($d['program_studi'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($d['deleted_at'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td>
                                <a href="trash.php?restore_id=<?= $d['id'] ?>&csrf=<?= urlencode($_SESSION['csrf_token']) ?>" 
                                   class="btn btn-sm btn-success"
                                   onclick="return confirm('Restore dosen ini?')">
                                    ♻️ Restore
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </main>
</body>
</html>
