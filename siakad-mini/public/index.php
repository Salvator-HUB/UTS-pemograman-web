<?php

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/DosenRepository.php';

Auth::check();

$pdo  = getPDO();
$repo = new DosenRepository($pdo);


$search  = trim($_GET['search'] ?? '');
$prodi   = trim($_GET['prodi'] ?? '');
$status  = trim($_GET['status'] ?? '');
$sortBy  = trim($_GET['sort'] ?? 'created_at');
$sortDir = trim($_GET['dir'] ?? 'DESC');
$page    = max(1, (int)($_GET['page'] ?? 1));

$result = $repo->all($search, $prodi, $status, $sortBy, $sortDir, $page);
$dosen_list = $result['data'];
$total      = $result['total'];
$totalPages = $result['totalPages'];
$currentPage = $result['page'];


function buildQuery(array $override = []): string {
    $params = array_merge($_GET, $override);
    return http_build_query($params);
}


function sortLink(string $col, string $label): string {
    global $sortBy, $sortDir;
    $newDir = ($sortBy === $col && $sortDir === 'ASC') ? 'DESC' : 'ASC';
    $arrow  = '';
    if ($sortBy === $col) {
        $arrow = $sortDir === 'ASC' ? ' ▲' : ' ▼';
    }
    $url = '?' . buildQuery(['sort' => $col, 'dir' => $newDir, 'page' => 1]);
    return "<a href=\"{$url}\" class=\"sort-link\">{$label}{$arrow}</a>";
}

$msg = $_GET['msg'] ?? '';
?>
<!DOCTYPE html>
<html>
<head>
    <title>Daftar Dosen</title>
    <style>
        body { font-family: Arial, sans-serif; background: #f4f4f4; margin: 20px; }
        .container { background: #fff; padding: 20px; border: 1px solid #ccc; }
        table { width: 100%; border-collapse: collapse; margin-top: 15px; }
        th, td { border: 1px solid #999; padding: 8px; text-align: left; }
        th { background-color: #eee; }
        .nav { margin-bottom: 20px; padding-bottom: 10px; border-bottom: 2px solid #ccc; }
        .nav a { margin-right: 15px; text-decoration: none; color: blue; }
        .btn { padding: 5px 10px; background: #0066cc; color: #fff; text-decoration: none; border: none; cursor: pointer; }
        .btn-danger { background: red; }
        .btn-warning { background: orange; color: black; }
        .alert { background: #d4edda; color: #155724; padding: 10px; border: 1px solid #c3e6cb; margin-bottom: 15px; }
        .filter-bar { margin: 15px 0; padding: 10px; background: #f9f9f9; border: 1px solid #ddd; }
        .foto-thumb { width: 50px; height: auto; }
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

        <h2>Daftar Dosen Teknik Informatika</h2>
        
        <div style="margin-bottom: 15px;">
            <?php if (Auth::isAdmin()): ?>
                <a href="create.php" class="btn">Tambah Dosen</a>
            <?php endif; ?>
            <a href="export.php?<?= htmlspecialchars(buildQuery(), ENT_QUOTES, 'UTF-8') ?>" class="btn">Export CSV</a>
        </div>

        <?php if ($msg): ?>
            <div class="alert">
                <?= match($msg) {
                    'created' => 'Data dosen berhasil ditambahkan!',
                    'updated' => 'Data dosen berhasil diperbarui!',
                    'deleted' => 'Data dosen berhasil dihapus!',
                    'restored' => 'Data dosen berhasil di-restore!',
                    default => 'Operasi berhasil!',
                } ?>
            </div>
        <?php endif; ?>

        <div class="filter-bar">
            <form method="GET">
                Cari: <input type="text" name="search" value="<?= htmlspecialchars($search, ENT_QUOTES, 'UTF-8') ?>">
                Prodi: 
                <select name="prodi">
                    <option value="">Semua Prodi</option>
                    <option value="Teknik Informatika" <?= $prodi === 'Teknik Informatika' ? 'selected' : '' ?>>Teknik Informatika</option>
                    <option value="Sistem Informasi" <?= $prodi === 'Sistem Informasi' ? 'selected' : '' ?>>Sistem Informasi</option>
                    <option value="Teknik Elektro" <?= $prodi === 'Teknik Elektro' ? 'selected' : '' ?>>Teknik Elektro</option>
                </select>
                Status:
                <select name="status">
                    <option value="">Semua Status</option>
                    <option value="aktif" <?= $status === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                    <option value="nonaktif" <?= $status === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                </select>
                <button type="submit" class="btn">Filter</button>
                <a href="index.php">Reset</a>
            </form>
        </div>

        <p>Menampilkan <?= count($dosen_list) ?> dari <?= $total ?> data (Halaman <?= $currentPage ?> / <?= $totalPages ?>)</p>

        <table>
            <thead>
                <tr>
                    <th>No</th>
                    <th>Foto</th>
                    <th><?= sortLink('nidn', 'NIDN') ?></th>
                    <th><?= sortLink('nama', 'Nama') ?></th>
                    <th><?= sortLink('program_studi', 'Prodi') ?></th>
                    <th><?= sortLink('status', 'Status') ?></th>
                    <th><?= sortLink('jumlah_mk', 'Jml MK') ?></th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($dosen_list)): ?>
                    <tr><td colspan="8" style="text-align:center;">Tidak ada data</td></tr>
                <?php else: ?>
                    <?php $no = ($currentPage - 1) * $result['perPage'] + 1; ?>
                    <?php foreach ($dosen_list as $d): ?>
                    <tr>
                        <td><?= $no++ ?></td>
                        <td>
                            <?php if ($d['foto']): ?>
                                <img src="uploads/<?= htmlspecialchars($d['foto'], ENT_QUOTES, 'UTF-8') ?>" class="foto-thumb">
                            <?php else: ?>
                                Kosong
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($d['nidn'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($d['nama'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($d['program_studi'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($d['status'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= (int)$d['jumlah_mk'] ?></td>
                        <td>
                            <a href="edit.php?id=<?= $d['id'] ?>" class="btn btn-warning">Edit</a>
                            <?php if (Auth::isAdmin()): ?>
                                <a href="delete.php?id=<?= $d['id'] ?>&csrf=<?= urlencode($_SESSION['csrf_token'] ?? '') ?>" 
                                   class="btn btn-danger" 
                                   onclick="return confirm('Hapus data?')">Hapus</a>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>

        <?php if ($totalPages > 1): ?>
        <div style="margin-top: 15px;">
            Halaman: 
            <?php for ($i = 1; $i <= $totalPages; $i++): ?>
                <a href="?<?= buildQuery(['page' => $i]) ?>" style="<?= $i === $currentPage ? 'font-weight:bold;' : '' ?>">
                    [<?= $i ?>]
                </a>
            <?php endfor; ?>
        </div>
        <?php endif; ?>
        
        <hr>
        <p><small>&copy; UTS Pemrograman Web</small></p>
    </div>
</body>
</html>
