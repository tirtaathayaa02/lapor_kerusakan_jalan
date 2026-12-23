<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';

requireRole('admin');

$pdo = getDBConnection();

$statusFilter = trim((string) ($_GET['status'] ?? ''));
$categoryFilter = trim((string) ($_GET['category'] ?? ''));

$sql = "
    SELECT
        r.id,
        r.title,
        r.category,
        r.description,
        r.latitude,
        r.longitude,
        r.address_text,
        r.status,
        r.admin_note,
        r.created_at,
        u.name AS reporter_name,
        u.email AS reporter_email
    FROM reports r
    JOIN users u ON r.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, REPORT_STATUSES, true)) {
    $sql .= " AND r.status = :status";
    $params['status'] = $statusFilter;
}

if ($categoryFilter !== '' && in_array($categoryFilter, REPORT_CATEGORIES, true)) {
    $sql .= " AND r.category = :category";
    $params['category'] = $categoryFilter;
}

$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$filename = 'laporjalan_laporan_' . date('Ymd_His') . '.csv';

header('Content-Type: text/csv; charset=UTF-8');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Pragma: no-cache');
header('Expires: 0');

$output = fopen('php://output', 'w');
if ($output === false) {
    http_response_code(500);
    exit('Gagal membuat berkas CSV.');
}

// UTF-8 BOM agar karakter Indonesia tampil rapi saat dibuka di Excel
fwrite($output, "\xEF\xBB\xBF");

fputcsv($output, [
    'ID Laporan',
    'Judul',
    'Kategori',
    'Deskripsi',
    'Nama Pelapor',
    'Email Pelapor',
    'Alamat',
    'Latitude',
    'Longitude',
    'Status',
    'Catatan Admin',
    'Tanggal Dibuat',
]);

foreach ($rows as $row) {
    fputcsv($output, [
        $row['id'],
        $row['title'],
        $row['category'],
        $row['description'],
        $row['reporter_name'],
        $row['reporter_email'],
        $row['address_text'],
        $row['latitude'],
        $row['longitude'],
        $row['status'],
        $row['admin_note'] ?? '',
        $row['created_at'],
    ]);
}

fclose($output);
exit;