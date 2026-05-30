<?php

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/DosenRepository.php';
require_once __DIR__ . '/../src/Validator.php';
require_once __DIR__ . '/../src/ActivityLog.php';

Auth::check();

$pdo  = getPDO();
$repo = new DosenRepository($pdo);


$id = (int)($_GET['id'] ?? 0);
if ($id <= 0) {
    die('ID dosen tidak valid.');
}

$dosen = $repo->find($id);
if (!$dosen || $dosen['deleted_at'] !== null) {
    die('Data dosen tidak ditemukan.');
}


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}


$stmtMk = $pdo->query("SELECT * FROM mata_kuliah ORDER BY kode");
$allMk = $stmtMk->fetchAll();


$currentMk = $repo->getMataKuliah($id);
$currentMkIds = array_column($currentMk, 'id');
$currentSemester = !empty($currentMk) ? $currentMk[0]['semester'] : 'Ganjil';

$errors = [];
$old = [
    'nidn'          => $dosen['nidn'],
    'nama'          => $dosen['nama'],
    'email'         => $dosen['email'],
    'program_studi' => $dosen['program_studi'],
    'status'        => $dosen['status'],
    'semester'      => $currentSemester,
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    if (!hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'] ?? '')) {
        die('Token CSRF tidak valid!');
    }

    
    $old['nidn']          = trim($_POST['nidn'] ?? '');
    $old['nama']          = trim($_POST['nama'] ?? '');
    $old['email']         = trim($_POST['email'] ?? '');
    $old['program_studi'] = $_POST['program_studi'] ?? '';
    $old['status']        = $_POST['status'] ?? 'aktif';
    $old['semester']      = $_POST['semester'] ?? 'Ganjil';
    $mkPilihan            = $_POST['matakuliah'] ?? [];

    
    $v = new Validator();
    $v->required('nidn', $old['nidn'], 'NIDN')
      ->nidn('nidn', $old['nidn']);
    $v->required('nama', $old['nama'], 'Nama')
      ->minLength('nama', $old['nama'], 3, 'Nama')
      ->maxLength('nama', $old['nama'], 100, 'Nama');
    $v->required('email', $old['email'], 'Email')
      ->email('email', $old['email']);
    $v->required('program_studi', $old['program_studi'], 'Program Studi')
      ->inList('program_studi', $old['program_studi'],
               ['Teknik Informatika', 'Sistem Informasi', 'Teknik Elektro'], 'Program Studi');
    $v->inList('status', $old['status'], ['aktif', 'nonaktif'], 'Status');
    $v->inList('semester', $old['semester'], ['Ganjil', 'Genap'], 'Semester');

    $errors = $v->errors();

    
    if (empty($errors['nidn'])) {
        $stmtCheck = $pdo->prepare("SELECT id FROM dosen WHERE nidn = :nidn AND id != :id");
        $stmtCheck->execute([':nidn' => $old['nidn'], ':id' => $id]);
        if ($stmtCheck->fetch()) {
            $errors['nidn'] = 'NIDN sudah digunakan dosen lain.';
        }
    }
    if (empty($errors['email'])) {
        $stmtCheck = $pdo->prepare("SELECT id FROM dosen WHERE email = :email AND id != :id");
        $stmtCheck->execute([':email' => $old['email'], ':id' => $id]);
        if ($stmtCheck->fetch()) {
            $errors['email'] = 'Email sudah digunakan dosen lain.';
        }
    }

    
    $fotoName = null;
    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['foto'];

        if ($file['size'] > 2 * 1024 * 1024) {
            $errors['foto'] = 'Ukuran file maksimal 2MB.';
        }

        if (empty($errors['foto'])) {
            $finfo = new finfo(FILEINFO_MIME_TYPE);
            $mime = $finfo->file($file['tmp_name']);
            if (!in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
                $errors['foto'] = 'Hanya file JPG/PNG/WebP yang diperbolehkan.';
            }
        }

        if (empty($errors['foto'])) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fotoName = hash('sha256', uniqid((string)mt_rand(), true)) . '.' . $ext;
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) mkdir($uploadDir, 0755, true);
            move_uploaded_file($file['tmp_name'], $uploadDir . $fotoName);
        }
    }

    
    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $updateData = [
                'nidn'          => $old['nidn'],
                'nama'          => $old['nama'],
                'email'         => $old['email'],
                'program_studi' => $old['program_studi'],
                'status'        => $old['status'],
            ];
            if ($fotoName) {
                $updateData['foto'] = $fotoName;
            }

            $repo->update($id, $updateData);

            
            $repo->syncMataKuliah($id, $mkPilihan, $old['semester']);

            
            $logger = new ActivityLog($pdo);
            $logger->log(Auth::userId(), 'update', 'dosen', $id, "Memperbarui dosen: {$old['nama']}");

            $pdo->commit();

            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
            header('Location: index.php?msg=updated');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $errors['general'] = 'Gagal memperbarui data. Silakan coba lagi.';
        }
    }

    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Dosen — SIAKAD Mini</title>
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
            <?php if (Auth::isAdmin()): ?>
                <a href="trash.php" class="nav-link">🗑️ Sampah</a>
            <?php endif; ?>
            <span class="nav-user">
                👤 <?= htmlspecialchars(Auth::username(), ENT_QUOTES, 'UTF-8') ?>
                <span class="badge badge-<?= Auth::role() ?>"><?= htmlspecialchars(Auth::role(), ENT_QUOTES, 'UTF-8') ?></span>
            </span>
            <a href="logout.php" class="nav-link nav-logout">🚪 Logout</a>
        </div>
    </nav>

    <main class="container">
        <div class="page-header">
            <div>
                <h1>✏️ Edit Dosen</h1>
                <p class="subtitle">Perbarui data dosen <strong><?= htmlspecialchars($dosen['nama'], ENT_QUOTES, 'UTF-8') ?></strong></p>
            </div>
            <a href="index.php" class="btn btn-secondary">← Kembali</a>
        </div>

        <?php if (!empty($errors['general'])): ?>
            <div class="alert alert-danger">⚠️ <?= htmlspecialchars($errors['general'], ENT_QUOTES, 'UTF-8') ?></div>
        <?php endif; ?>

        <div class="form-card">
            <form method="POST" enctype="multipart/form-data" novalidate>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">

                <div class="form-row">
                    <div class="form-group">
                        <label for="nidn">NIDN <span class="required">*</span></label>
                        <input type="text" id="nidn" name="nidn" maxlength="10"
                               value="<?= htmlspecialchars($old['nidn'], ENT_QUOTES, 'UTF-8') ?>"
                               class="<?= !empty($errors['nidn']) ? 'input-error' : '' ?>">
                        <?php if (!empty($errors['nidn'])): ?>
                            <span class="error-text"><?= htmlspecialchars($errors['nidn'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="nama">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" id="nama" name="nama" maxlength="100"
                               value="<?= htmlspecialchars($old['nama'], ENT_QUOTES, 'UTF-8') ?>"
                               class="<?= !empty($errors['nama']) ? 'input-error' : '' ?>">
                        <?php if (!empty($errors['nama'])): ?>
                            <span class="error-text"><?= htmlspecialchars($errors['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" maxlength="120"
                           value="<?= htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') ?>"
                           class="<?= !empty($errors['email']) ? 'input-error' : '' ?>">
                    <?php if (!empty($errors['email'])): ?>
                        <span class="error-text"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="program_studi">Program Studi <span class="required">*</span></label>
                        <select id="program_studi" name="program_studi">
                            <option value="Teknik Informatika" <?= $old['program_studi'] === 'Teknik Informatika' ? 'selected' : '' ?>>Teknik Informatika</option>
                            <option value="Sistem Informasi" <?= $old['program_studi'] === 'Sistem Informasi' ? 'selected' : '' ?>>Sistem Informasi</option>
                            <option value="Teknik Elektro" <?= $old['program_studi'] === 'Teknik Elektro' ? 'selected' : '' ?>>Teknik Elektro</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="aktif" <?= $old['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $old['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <!-- Foto -->
                <div class="form-group">
                    <label for="foto">Foto</label>
                    <?php if ($dosen['foto']): ?>
                        <div class="current-foto">
                            <img src="uploads/<?= htmlspecialchars($dosen['foto'], ENT_QUOTES, 'UTF-8') ?>" alt="Foto saat ini" class="foto-preview">
                            <small>Foto saat ini (biarkan kosong jika tidak ingin mengganti)</small>
                        </div>
                    <?php endif; ?>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                    <small class="help-text">Format: JPG, PNG, WebP. Maks 2MB.</small>
                    <?php if (!empty($errors['foto'])): ?>
                        <span class="error-text"><?= htmlspecialchars($errors['foto'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <!-- Relasi Many-to-Many: Mata Kuliah -->
                <div class="form-section">
                    <h3>📚 Mata Kuliah yang Diampu</h3>

                    <div class="form-row">
                        <div class="form-group" style="flex: 2;">
                            <label for="matakuliah">Pilih Mata Kuliah</label>
                            <select id="matakuliah" name="matakuliah[]" multiple size="6" class="multi-select">
                                <?php foreach ($allMk as $mk): ?>
                                    <option value="<?= $mk['id'] ?>"
                                        <?= in_array($mk['id'], $currentMkIds) ? 'selected' : '' ?>>
                                        <?= htmlspecialchars("[{$mk['kode']}] {$mk['nama']} ({$mk['sks']} SKS)", ENT_QUOTES, 'UTF-8') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <small class="help-text">Tahan Ctrl/Cmd untuk memilih lebih dari satu.</small>
                        </div>

                        <div class="form-group">
                            <label for="semester">Semester</label>
                            <select id="semester" name="semester">
                                <option value="Ganjil" <?= $old['semester'] === 'Ganjil' ? 'selected' : '' ?>>Ganjil</option>
                                <option value="Genap" <?= $old['semester'] === 'Genap' ? 'selected' : '' ?>>Genap</option>
                            </select>
                        </div>
                    </div>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 Simpan Perubahan</button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
