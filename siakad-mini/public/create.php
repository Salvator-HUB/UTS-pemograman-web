<?php

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/DosenRepository.php';
require_once __DIR__ . '/../src/Validator.php';
require_once __DIR__ . '/../src/ActivityLog.php';


Auth::requireAdmin();

$pdo = getPDO();


if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$errors = [];
$old = [
    'nidn' => '', 'nama' => '', 'email' => '',
    'program_studi' => '', 'status' => 'aktif'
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

    $errors = $v->errors();

    
    if (empty($errors['nidn'])) {
        $stmtCheck = $pdo->prepare("SELECT id FROM dosen WHERE nidn = :nidn");
        $stmtCheck->execute([':nidn' => $old['nidn']]);
        if ($stmtCheck->fetch()) {
            $errors['nidn'] = 'NIDN sudah terdaftar.';
        }
    }
    if (empty($errors['email'])) {
        $stmtCheck = $pdo->prepare("SELECT id FROM dosen WHERE email = :email");
        $stmtCheck->execute([':email' => $old['email']]);
        if ($stmtCheck->fetch()) {
            $errors['email'] = 'Email sudah terdaftar.';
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
            $mimeAllowed = ['image/jpeg', 'image/png', 'image/webp'];

            if (!in_array($mime, $mimeAllowed, true)) {
                $errors['foto'] = 'Hanya file JPG/PNG/WebP yang diperbolehkan.';
            }
        }

        
        if (empty($errors['foto'])) {
            $ext = pathinfo($file['name'], PATHINFO_EXTENSION);
            $fotoName = hash('sha256', uniqid((string)mt_rand(), true)) . '.' . $ext;
            $uploadDir = __DIR__ . '/uploads/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }
            move_uploaded_file($file['tmp_name'], $uploadDir . $fotoName);
        }
    }

    
    if (empty($errors)) {
        $pdo->beginTransaction();
        try {
            $repo = new DosenRepository($pdo);
            $dosenId = $repo->create([
                'nidn'          => $old['nidn'],
                'nama'          => $old['nama'],
                'email'         => $old['email'],
                'program_studi' => $old['program_studi'],
                'foto'          => $fotoName,
                'status'        => $old['status'],
            ]);

            
            $logger = new ActivityLog($pdo);
            $logger->log(Auth::userId(), 'create', 'dosen', $dosenId, "Menambahkan dosen: {$old['nama']}");

            $pdo->commit();

            
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

            header('Location: index.php?msg=created');
            exit;
        } catch (Exception $e) {
            $pdo->rollBack();
            error_log($e->getMessage());
            $errors['general'] = 'Gagal menyimpan data. Silakan coba lagi.';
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
    <title>Tambah Dosen — SIAKAD Mini</title>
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
            <a href="trash.php" class="nav-link">🗑️ Sampah</a>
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
                <h1>➕ Tambah Dosen Baru</h1>
                <p class="subtitle">Isi formulir berikut untuk menambahkan data dosen.</p>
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
                        <input type="text" id="nidn" name="nidn" maxlength="10" placeholder="10 digit angka"
                               value="<?= htmlspecialchars($old['nidn'], ENT_QUOTES, 'UTF-8') ?>"
                               class="<?= !empty($errors['nidn']) ? 'input-error' : '' ?>">
                        <?php if (!empty($errors['nidn'])): ?>
                            <span class="error-text"><?= htmlspecialchars($errors['nidn'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="nama">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" id="nama" name="nama" maxlength="100" placeholder="Masukkan nama lengkap"
                               value="<?= htmlspecialchars($old['nama'], ENT_QUOTES, 'UTF-8') ?>"
                               class="<?= !empty($errors['nama']) ? 'input-error' : '' ?>">
                        <?php if (!empty($errors['nama'])): ?>
                            <span class="error-text"><?= htmlspecialchars($errors['nama'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>
                </div>

                <div class="form-group">
                    <label for="email">Email <span class="required">*</span></label>
                    <input type="email" id="email" name="email" maxlength="120" placeholder="contoh@unsiq.ac.id"
                           value="<?= htmlspecialchars($old['email'], ENT_QUOTES, 'UTF-8') ?>"
                           class="<?= !empty($errors['email']) ? 'input-error' : '' ?>">
                    <?php if (!empty($errors['email'])): ?>
                        <span class="error-text"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-row">
                    <div class="form-group">
                        <label for="program_studi">Program Studi <span class="required">*</span></label>
                        <select id="program_studi" name="program_studi" class="<?= !empty($errors['program_studi']) ? 'input-error' : '' ?>">
                            <option value="">— Pilih Prodi —</option>
                            <option value="Teknik Informatika" <?= $old['program_studi'] === 'Teknik Informatika' ? 'selected' : '' ?>>Teknik Informatika</option>
                            <option value="Sistem Informasi" <?= $old['program_studi'] === 'Sistem Informasi' ? 'selected' : '' ?>>Sistem Informasi</option>
                            <option value="Teknik Elektro" <?= $old['program_studi'] === 'Teknik Elektro' ? 'selected' : '' ?>>Teknik Elektro</option>
                        </select>
                        <?php if (!empty($errors['program_studi'])): ?>
                            <span class="error-text"><?= htmlspecialchars($errors['program_studi'], ENT_QUOTES, 'UTF-8') ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="form-group">
                        <label for="status">Status</label>
                        <select id="status" name="status">
                            <option value="aktif" <?= $old['status'] === 'aktif' ? 'selected' : '' ?>>Aktif</option>
                            <option value="nonaktif" <?= $old['status'] === 'nonaktif' ? 'selected' : '' ?>>Nonaktif</option>
                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label for="foto">Foto (opsional)</label>
                    <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                    <small class="help-text">Format: JPG, PNG, WebP. Maks 2MB.</small>
                    <?php if (!empty($errors['foto'])): ?>
                        <span class="error-text"><?= htmlspecialchars($errors['foto'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php endif; ?>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">💾 Simpan Data</button>
                    <a href="index.php" class="btn btn-secondary">Batal</a>
                </div>
            </form>
        </div>
    </main>
</body>
</html>
