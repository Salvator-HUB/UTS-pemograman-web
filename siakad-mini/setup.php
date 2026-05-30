<?php


declare(strict_types=1);

echo "<h1>🔧 Setup SIAKAD Mini</h1>";
echo "<style>body{font-family:Inter,sans-serif;max-width:700px;margin:2rem auto;padding:0 1rem}
.ok{color:green;font-weight:bold}.err{color:red;font-weight:bold}
code{background:#f1f5f9;padding:2px 6px;border-radius:4px;font-size:0.85em}</style>";

try {
    
    $pdo = new PDO("mysql:host=localhost;charset=utf8mb4", "root", "", [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    ]);
    echo "<p class='ok'>✅ Koneksi MySQL berhasil</p>";

    
    $pdo->exec("CREATE DATABASE IF NOT EXISTS siakad_mini CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
    $pdo->exec("USE siakad_mini");
    echo "<p class='ok'>✅ Database <code>siakad_mini</code> dibuat/ditemukan</p>";

    
    $pdo->exec("CREATE TABLE IF NOT EXISTS users (
        id            INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        username      VARCHAR(50)  NOT NULL UNIQUE,
        password_hash VARCHAR(255) NOT NULL,
        role          ENUM('admin','operator') NOT NULL DEFAULT 'operator',
        login_attempts INT UNSIGNED NOT NULL DEFAULT 0,
        locked_until   TIMESTAMP NULL,
        created_at    TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS dosen (
        id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        nidn           CHAR(10)     NOT NULL UNIQUE,
        nama           VARCHAR(100) NOT NULL,
        email          VARCHAR(120) NOT NULL UNIQUE,
        program_studi  ENUM('Teknik Informatika','Sistem Informasi','Teknik Elektro') NOT NULL,
        foto           VARCHAR(255) NULL,
        status         ENUM('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
        created_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at     TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        deleted_at     TIMESTAMP    NULL,
        INDEX idx_status (status),
        INDEX idx_deleted (deleted_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS mata_kuliah (
        id    INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        kode  VARCHAR(12)  NOT NULL UNIQUE,
        nama  VARCHAR(100) NOT NULL,
        sks   TINYINT UNSIGNED NOT NULL CHECK (sks BETWEEN 1 AND 6)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS dosen_matakuliah (
        dosen_id       INT UNSIGNED NOT NULL,
        matakuliah_id  INT UNSIGNED NOT NULL,
        semester       ENUM('Ganjil','Genap') NOT NULL,
        PRIMARY KEY (dosen_id, matakuliah_id, semester),
        FOREIGN KEY (dosen_id)      REFERENCES dosen(id)        ON DELETE CASCADE,
        FOREIGN KEY (matakuliah_id) REFERENCES mata_kuliah(id)  ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $pdo->exec("CREATE TABLE IF NOT EXISTS activity_log (
        id          INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_id     INT UNSIGNED NULL,
        aksi        VARCHAR(20)  NOT NULL,
        entitas     VARCHAR(50)  NOT NULL,
        entitas_id  INT UNSIGNED NULL,
        keterangan  VARCHAR(255) NULL,
        created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    echo "<p class='ok'>✅ 5 tabel berhasil dibuat (users, dosen, mata_kuliah, dosen_matakuliah, activity_log)</p>";

    
    $check = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
    if ($check == 0) {
        $adminHash    = password_hash('admin123', PASSWORD_BCRYPT);
        $operatorHash = password_hash('operator123', PASSWORD_BCRYPT);

        $stmt = $pdo->prepare("INSERT INTO users (username, password_hash, role) VALUES (?, ?, ?)");
        $stmt->execute(['admin', $adminHash, 'admin']);
        $stmt->execute(['operator', $operatorHash, 'operator']);
        echo "<p class='ok'>✅ Akun admin &amp; operator berhasil dibuat</p>";
        echo "<p>🔑 <code>admin / admin123</code> | <code>operator / operator123</code></p>";
    } else {
        echo "<p>ℹ️ Akun user sudah ada, skip seeding users.</p>";
    }

    
    $check = $pdo->query("SELECT COUNT(*) FROM mata_kuliah")->fetchColumn();
    if ($check == 0) {
        $mataKuliah = [
            ['TI101', 'Pemrograman Web', 3],
            ['TI102', 'Basis Data', 3],
            ['TI103', 'Algoritma & Pemrograman', 4],
            ['TI104', 'Jaringan Komputer', 3],
            ['TI105', 'Sistem Operasi', 3],
            ['TI106', 'Struktur Data', 3],
            ['TI107', 'Rekayasa Perangkat Lunak', 3],
            ['TI108', 'Kecerdasan Buatan', 3],
        ];
        $stmt = $pdo->prepare("INSERT INTO mata_kuliah (kode, nama, sks) VALUES (?, ?, ?)");
        foreach ($mataKuliah as $mk) {
            $stmt->execute($mk);
        }
        echo "<p class='ok'>✅ 8 mata kuliah berhasil di-seed</p>";
    }

    
    $check = $pdo->query("SELECT COUNT(*) FROM dosen")->fetchColumn();
    if ($check == 0) {
        $dosenData = [
            ['0001234567', 'Dr. Ahmad Fauzi, M.Kom', 'ahmad.fauzi@unsiq.ac.id', 'Teknik Informatika', 'aktif'],
            ['0001234568', 'Siti Nurhaliza, M.T.', 'siti.nurhaliza@unsiq.ac.id', 'Sistem Informasi', 'aktif'],
            ['0001234569', 'Budi Santoso, M.Cs.', 'budi.santoso@unsiq.ac.id', 'Teknik Informatika', 'aktif'],
            ['0001234570', 'Dewi Kartini, Ph.D.', 'dewi.kartini@unsiq.ac.id', 'Teknik Elektro', 'aktif'],
            ['0001234571', 'M. Alif Baihaqy, M.Kom', 'alif.baihaqy@unsiq.ac.id', 'Teknik Informatika', 'aktif'],
            ['0001234572', 'Ratna Sari, M.Kom', 'ratna.sari@unsiq.ac.id', 'Sistem Informasi', 'nonaktif'],
        ];
        $stmt = $pdo->prepare("INSERT INTO dosen (nidn, nama, email, program_studi, status) VALUES (?, ?, ?, ?, ?)");
        foreach ($dosenData as $d) {
            $stmt->execute($d);
        }
        echo "<p class='ok'>✅ 6 dosen contoh berhasil di-seed</p>";
    }

    
    $check = $pdo->query("SELECT COUNT(*) FROM dosen_matakuliah")->fetchColumn();
    if ($check == 0) {
        $relasi = [
            [1, 1, 'Genap'], [1, 2, 'Genap'],
            [2, 3, 'Ganjil'], [2, 4, 'Ganjil'],
            [3, 5, 'Genap'], [3, 6, 'Ganjil'],
            [4, 7, 'Genap'],
            [5, 1, 'Ganjil'], [5, 8, 'Genap'],
        ];
        $stmt = $pdo->prepare("INSERT INTO dosen_matakuliah (dosen_id, matakuliah_id, semester) VALUES (?, ?, ?)");
        foreach ($relasi as $r) {
            $stmt->execute($r);
        }
        echo "<p class='ok'>✅ Relasi dosen-matakuliah berhasil di-seed</p>";
    }

    
    $uploadDir = __DIR__ . '/public/uploads';
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
        echo "<p class='ok'>✅ Folder <code>uploads/</code> berhasil dibuat</p>";
    }

    echo "<hr>";
    echo "<h2>🎉 Setup Selesai!</h2>";
    echo "<p>➡️ <a href='public/login.php'><strong>Klik di sini untuk masuk ke SIAKAD Mini</strong></a></p>";

} catch (PDOException $e) {
    echo "<p class='err'>❌ Error: " . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . "</p>";
    echo "<p>Pastikan XAMPP/Laragon sudah menyala dan MySQL berjalan di port default (3306).</p>";
}
