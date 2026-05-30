<?php

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/DosenRepository.php';
require_once __DIR__ . '/../src/ActivityLog.php';

Auth::check();

$pdo    = getPDO();
$repo   = new DosenRepository($pdo);
$logger = new ActivityLog($pdo);

$stats = $repo->getStats();
$logs  = $logger->getAll(20);
?>
<!DOCTYPE html>
<html>
<head>
    <title>Dashboard</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 20px; }
        .container { background: #fff; padding: 20px; border: 1px solid #ccc; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #999; padding: 8px; text-align: left; }
        th { background-color: #eee; }
        .nav { margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #ccc; }
        .nav a { margin-right: 15px; text-decoration: none; color: blue; }
        .stat-box { border: 1px solid #ccc; padding: 15px; margin-bottom: 15px; background: #fafafa; }
        .stat-box h3 { margin-top: 0; }
    </style>
</head>
<body>
    <div class="container">
        <div class="nav">
            <strong>SIAKAD Mini</strong> | 
            <a href="index.php">Data Dosen</a> | 
            <a href="dashboard.php">Dashboard</a> | 
            <?php if (Auth::isAdmin()): ?>
                <a href="trash.php">Data Sampah</a> | 
            <?php endif; ?>
            <span>User: <?= htmlspecialchars(Auth::username(), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars(Auth::role(), ENT_QUOTES, 'UTF-8') ?>)</span> | 
            <a href="logout.php">Logout</a>
        </div>

        <h2>Dashboard Statistik</h2>
        
        <div class="stat-box">
            <h3>Ringkasan</h3>
            <ul>
                <li>Total Dosen: <strong><?= $stats['totalDosen'] ?></strong></li>
                <li>Total Mata Kuliah: <strong><?= $stats['totalMk'] ?></strong></li>
                <li>Total SKS Diampu: <strong><?= $stats['totalSks'] ?></strong></li>
            </ul>
        </div>

        <div class="stat-box">
            <h3>Dosen per Program Studi</h3>
            <ul>
                <?php foreach ($stats['perProdi'] as $p): ?>
                    <li><?= htmlspecialchars($p['program_studi'], ENT_QUOTES, 'UTF-8') ?>: <strong><?= $p['total'] ?></strong></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <div class="stat-box">
            <h3>Status Dosen</h3>
            <ul>
                <?php foreach ($stats['perStatus'] as $s): ?>
                    <li><?= ucfirst(htmlspecialchars($s['status'], ENT_QUOTES, 'UTF-8')) ?>: <strong><?= $s['total'] ?></strong></li>
                <?php endforeach; ?>
            </ul>
        </div>

        <?php if (Auth::isAdmin()): ?>
        <div class="stat-box">
            <h3>Aktivitas Terakhir (Audit Log)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Waktu</th>
                        <th>User</th>
                        <th>Aksi</th>
                        <th>Entitas</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="5">Belum ada aktivitas.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $log): ?>
                        <tr>
                            <td><?= htmlspecialchars($log['created_at'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($log['username'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($log['aksi'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($log['entitas'], ENT_QUOTES, 'UTF-8') ?></td>
                            <td><?= htmlspecialchars($log['keterangan'] ?? '-', ENT_QUOTES, 'UTF-8') ?></td>
                        </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php endif; ?>

        <hr>
        <p><small>&copy; UTS Pemrograman Web</small></p>
    </div>
</body>
</html>
