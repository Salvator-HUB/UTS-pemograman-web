<?php

declare(strict_types=1);

class DosenRepository {
    public function __construct(private PDO $pdo) {}

    
    public function all(
        string $search = '',
        string $prodi = '',
        string $status = '',
        string $sortBy = 'created_at',
        string $sortDir = 'DESC',
        int $page = 1,
        int $perPage = 5
    ): array {
        
        $allowedSort = ['nidn', 'nama', 'program_studi', 'status', 'created_at', 'jumlah_mk'];
        $allowedDir  = ['ASC', 'DESC'];
        $sortBy  = in_array($sortBy, $allowedSort, true) ? $sortBy : 'created_at';
        $sortDir = in_array(strtoupper($sortDir), $allowedDir, true) ? strtoupper($sortDir) : 'DESC';

        $where = ["d.deleted_at IS NULL"];
        $params = [];

        if ($search !== '') {
            $where[] = "(d.nama LIKE :search OR d.nidn LIKE :search2)";
            $params[':search']  = "%{$search}%";
            $params[':search2'] = "%{$search}%";
        }
        if ($prodi !== '') {
            $where[] = "d.program_studi = :prodi";
            $params[':prodi'] = $prodi;
        }
        if ($status !== '') {
            $where[] = "d.status = :status";
            $params[':status'] = $status;
        }

        $whereClause = implode(' AND ', $where);

        
        $countSql = "SELECT COUNT(DISTINCT d.id) FROM dosen d WHERE {$whereClause}";
        $stmtCount = $this->pdo->prepare($countSql);
        $stmtCount->execute($params);
        $total = (int)$stmtCount->fetchColumn();

        $totalPages = max(1, (int)ceil($total / $perPage));
        $page = max(1, min($page, $totalPages));
        $offset = ($page - 1) * $perPage;

        
        $orderClause = ($sortBy === 'jumlah_mk')
            ? "jumlah_mk {$sortDir}"
            : "d.{$sortBy} {$sortDir}";

        
        $sql = "SELECT d.*, COUNT(dm.matakuliah_id) AS jumlah_mk
                FROM dosen d
                LEFT JOIN dosen_matakuliah dm ON d.id = dm.dosen_id
                WHERE {$whereClause}
                GROUP BY d.id
                ORDER BY {$orderClause}
                LIMIT {$perPage} OFFSET {$offset}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $data = $stmt->fetchAll();

        return [
            'data'       => $data,
            'total'      => $total,
            'page'       => $page,
            'perPage'    => $perPage,
            'totalPages' => $totalPages,
        ];
    }

    
    public function find(int $id): ?array {
        $stmt = $this->pdo->prepare("SELECT * FROM dosen WHERE id = :id");
        $stmt->execute([':id' => $id]);
        $result = $stmt->fetch();
        return $result ?: null;
    }

    
    public function create(array $data): int {
        $stmt = $this->pdo->prepare(
            "INSERT INTO dosen (nidn, nama, email, program_studi, foto, status)
             VALUES (:nidn, :nama, :email, :prodi, :foto, :status)"
        );
        $stmt->execute([
            ':nidn'   => $data['nidn'],
            ':nama'   => $data['nama'],
            ':email'  => $data['email'],
            ':prodi'  => $data['program_studi'],
            ':foto'   => $data['foto'] ?? null,
            ':status' => $data['status'] ?? 'aktif',
        ]);
        return (int)$this->pdo->lastInsertId();
    }

    
    public function update(int $id, array $data): void {
        $fields = "nidn = :nidn, nama = :nama, email = :email, program_studi = :prodi, status = :status";
        $params = [
            ':nidn'   => $data['nidn'],
            ':nama'   => $data['nama'],
            ':email'  => $data['email'],
            ':prodi'  => $data['program_studi'],
            ':status' => $data['status'],
            ':id'     => $id,
        ];

        if (isset($data['foto'])) {
            $fields .= ", foto = :foto";
            $params[':foto'] = $data['foto'];
        }

        $stmt = $this->pdo->prepare("UPDATE dosen SET {$fields} WHERE id = :id");
        $stmt->execute($params);
    }

    
    public function softDelete(int $id): void {
        $stmt = $this->pdo->prepare("UPDATE dosen SET deleted_at = CURRENT_TIMESTAMP WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    
    public function getTrashed(): array {
        $stmt = $this->pdo->query("SELECT * FROM dosen WHERE deleted_at IS NOT NULL ORDER BY deleted_at DESC");
        return $stmt->fetchAll();
    }

    
    public function restore(int $id): void {
        $stmt = $this->pdo->prepare("UPDATE dosen SET deleted_at = NULL WHERE id = :id");
        $stmt->execute([':id' => $id]);
    }

    
    public function getMataKuliah(int $dosenId): array {
        $stmt = $this->pdo->prepare(
            "SELECT mk.*, dm.semester
             FROM mata_kuliah mk
             JOIN dosen_matakuliah dm ON mk.id = dm.matakuliah_id
             WHERE dm.dosen_id = :id
             ORDER BY mk.kode"
        );
        $stmt->execute([':id' => $dosenId]);
        return $stmt->fetchAll();
    }

    
    public function syncMataKuliah(int $dosenId, array $matakuliahIds, string $semester): void {
        $this->pdo->beginTransaction();
        try {
            
            $stmtDel = $this->pdo->prepare("DELETE FROM dosen_matakuliah WHERE dosen_id = :id");
            $stmtDel->execute([':id' => $dosenId]);

            
            if (!empty($matakuliahIds)) {
                $stmtIns = $this->pdo->prepare(
                    "INSERT INTO dosen_matakuliah (dosen_id, matakuliah_id, semester) VALUES (?, ?, ?)"
                );
                foreach ($matakuliahIds as $mkId) {
                    $stmtIns->execute([$dosenId, (int)$mkId, $semester]);
                }
            }

            $this->pdo->commit();
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }

    
    public function getStats(): array {
        
        $stmtProdi = $this->pdo->query(
            "SELECT program_studi, COUNT(*) AS total FROM dosen WHERE deleted_at IS NULL GROUP BY program_studi"
        );
        $perProdi = $stmtProdi->fetchAll();

        
        $stmtStatus = $this->pdo->query(
            "SELECT status, COUNT(*) AS total FROM dosen WHERE deleted_at IS NULL GROUP BY status"
        );
        $perStatus = $stmtStatus->fetchAll();

        
        $stmtSks = $this->pdo->query(
            "SELECT SUM(mk.sks) AS total_sks
             FROM dosen_matakuliah dm
             JOIN mata_kuliah mk ON dm.matakuliah_id = mk.id
             JOIN dosen d ON dm.dosen_id = d.id
             WHERE d.deleted_at IS NULL"
        );
        $totalSks = (int)($stmtSks->fetchColumn() ?: 0);

        
        $stmtTotal = $this->pdo->query("SELECT COUNT(*) FROM dosen WHERE deleted_at IS NULL");
        $totalDosen = (int)$stmtTotal->fetchColumn();

        
        $stmtMk = $this->pdo->query("SELECT COUNT(*) FROM mata_kuliah");
        $totalMk = (int)$stmtMk->fetchColumn();

        return [
            'perProdi'   => $perProdi,
            'perStatus'  => $perStatus,
            'totalSks'   => $totalSks,
            'totalDosen' => $totalDosen,
            'totalMk'    => $totalMk,
        ];
    }

    
    public function getForExport(string $search = '', string $prodi = '', string $status = ''): array {
        $where = ["d.deleted_at IS NULL"];
        $params = [];

        if ($search !== '') {
            $where[] = "(d.nama LIKE :search OR d.nidn LIKE :search2)";
            $params[':search']  = "%{$search}%";
            $params[':search2'] = "%{$search}%";
        }
        if ($prodi !== '') {
            $where[] = "d.program_studi = :prodi";
            $params[':prodi'] = $prodi;
        }
        if ($status !== '') {
            $where[] = "d.status = :status";
            $params[':status'] = $status;
        }

        $whereClause = implode(' AND ', $where);
        $sql = "SELECT d.nidn, d.nama, d.email, d.program_studi, d.status, d.created_at,
                       COUNT(dm.matakuliah_id) AS jumlah_mk
                FROM dosen d
                LEFT JOIN dosen_matakuliah dm ON d.id = dm.dosen_id
                WHERE {$whereClause}
                GROUP BY d.id
                ORDER BY d.nama ASC";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
