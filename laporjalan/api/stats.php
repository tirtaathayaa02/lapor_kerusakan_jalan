<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    jsonResponse(405, false, 'Metode HTTP tidak diizinkan. Gunakan GET.');
}

if (!isLoggedIn()) {
    jsonResponse(401, false, 'Autentikasi diperlukan untuk mengakses statistik.');
}

$pdo = getDBConnection();
$user = currentUser();

try {
    if ($user['role'] === 'admin') {
        $summary = $pdo->query("
            SELECT
                COUNT(*) AS total_laporan,
                SUM(CASE WHEN status = 'Menunggu Verifikasi' THEN 1 ELSE 0 END) AS laporan_baru,
                SUM(CASE WHEN status = 'Diverifikasi' THEN 1 ELSE 0 END) AS diverifikasi,
                SUM(CASE WHEN status = 'Sedang Diproses' THEN 1 ELSE 0 END) AS sedang_diperbaiki,
                SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
                SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END) AS ditolak
            FROM reports
        ")->fetch() ?: [];

        $totalUsers = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

        $monthly = $pdo->query("
            SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, DATE_FORMAT(created_at, '%b %y') AS label, COUNT(*) AS total
            FROM reports
            WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
            GROUP BY ym, label
            ORDER BY ym ASC
        ")->fetchAll();

        $byCategory = $pdo->query("
            SELECT category, COUNT(*) AS total
            FROM reports
            GROUP BY category
            ORDER BY total DESC
        ")->fetchAll();

        jsonResponse(200, true, 'Statistik admin berhasil diambil.', [
            'role'            => 'admin',
            'summary'         => array_map('intval', $summary),
            'jumlah_pengguna' => $totalUsers,
            'by_month'        => $monthly,
            'by_category'     => $byCategory,
        ]);
    }

    $stmt = $pdo->prepare("
        SELECT
            COUNT(*) AS total_laporan_saya,
            SUM(CASE WHEN status = 'Menunggu Verifikasi' THEN 1 ELSE 0 END) AS menunggu_verifikasi,
            SUM(CASE WHEN status = 'Diverifikasi' THEN 1 ELSE 0 END) AS diverifikasi,
            SUM(CASE WHEN status = 'Sedang Diproses' THEN 1 ELSE 0 END) AS sedang_diproses,
            SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai,
            SUM(CASE WHEN status = 'Ditolak' THEN 1 ELSE 0 END) AS ditolak
        FROM reports
        WHERE user_id = :user_id
    ");
    $stmt->execute(['user_id' => (int) $user['id']]);
    $userStats = $stmt->fetch() ?: [];

    jsonResponse(200, true, 'Statistik laporan pengguna berhasil diambil.', [
        'role'    => 'masyarakat',
        'summary' => array_map('intval', $userStats),
    ]);
} catch (PDOException $e) {
    error_log('API Stats Error: ' . $e->getMessage());
    jsonResponse(500, false, 'Gagal mengambil data statistik.');
}