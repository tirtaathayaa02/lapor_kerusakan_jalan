<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(405, false, 'Metode HTTP tidak diizinkan. Gunakan GET.');
}

$category = trim((string) ($_GET['category'] ?? ''));
$status = trim((string) ($_GET['status'] ?? ''));

$pdo = getDBConnection();

$sql = "
    SELECT id, title, category, description, photo_path, latitude, longitude, address_text, status, admin_note, created_at
    FROM reports
    WHERE 1=1
";
$params = [];

if ($category !== '' && in_array($category, REPORT_CATEGORIES, true)) {
    $sql .= " AND category = :category";
    $params['category'] = $category;
}

if ($status !== '' && in_array($status, REPORT_STATUSES, true)) {
    $sql .= " AND status = :status";
    $params['status'] = $status;
}

$sql .= " ORDER BY created_at DESC";

try {
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $markers = $stmt->fetchAll();

    jsonResponse(200, true, 'Data marker peta berhasil diambil.', [
        'count'   => count($markers),
        'markers' => $markers,
    ], []);
} catch (PDOException $e) {
    error_log('API Map Markers Error: ' . $e->getMessage());
    jsonResponse(500, false, 'Gagal mengambil data marker peta.');
}