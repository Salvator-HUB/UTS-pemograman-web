<?php

declare(strict_types=1);
session_start();
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../src/Auth.php';
require_once __DIR__ . '/../src/DosenRepository.php';

Auth::check();

$pdo  = getPDO();
$repo = new DosenRepository($pdo);


$search = trim($_GET['search'] ?? '');
$prodi  = trim($_GET['prodi'] ?? '');
$status = trim($_GET['status'] ?? '');

$data = $repo->getForExport($search, $prodi, $status);


header('Content-Type: text/csv; charset=utf-8');
header('Content-Disposition: attachment; filename="dosen_export_' . date('Y-m-d_His') . '.csv"');

$output = fopen('php://output', 'w');


fwrite($output, "\xEF\xBB\xBF");


fputcsv($output, ['NIDN', 'Nama', 'Email', 'Program Studi', 'Status', 'Jumlah MK', 'Dibuat Pada']);


foreach ($data as $row) {
    fputcsv($output, [
        $row['nidn'],
        $row['nama'],
        $row['email'],
        $row['program_studi'],
        $row['status'],
        $row['jumlah_mk'],
        $row['created_at'],
    ]);
}

fclose($output);
exit;
