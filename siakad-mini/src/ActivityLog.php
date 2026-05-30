<?php

declare(strict_types=1);

class ActivityLog {
    public function __construct(private PDO $pdo) {}

    
    public function log(
        ?int $userId,
        string $aksi,
        string $entitas,
        ?int $entitasId = null,
        ?string $keterangan = null
    ): void {
        $stmt = $this->pdo->prepare(
            "INSERT INTO activity_log (user_id, aksi, entitas, entitas_id, keterangan)
             VALUES (:user_id, :aksi, :entitas, :entitas_id, :keterangan)"
        );
        $stmt->execute([
            ':user_id'     => $userId,
            ':aksi'        => $aksi,
            ':entitas'     => $entitas,
            ':entitas_id'  => $entitasId,
            ':keterangan'  => $keterangan,
        ]);
    }

    
    public function getAll(int $limit = 50): array {
        $stmt = $this->pdo->prepare(
            "SELECT al.*, u.username 
             FROM activity_log al 
             LEFT JOIN users u ON al.user_id = u.id 
             ORDER BY al.created_at DESC 
             LIMIT {$limit}"
        );
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
