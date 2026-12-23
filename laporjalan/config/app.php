<?php
declare(strict_types=1);

date_default_timezone_set('Asia/Jakarta');

$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';
$scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));

if (preg_match('#^(/laporjalan)#i', $scriptDir, $matches)) {
    $basePath = $matches[1];
} else {
    $basePath = '';
}

define('APP_NAME', 'LaporJalan');
define('APP_TAGLINE', 'Sistem Informasi Pelaporan & Pemetaan Kerusakan Jalan');
define('BASE_URL', $protocol . '://' . $host . $basePath);
define('ROOT_PATH', dirname(__DIR__));

define('UPLOAD_DIR_REL', 'uploads/reports/');
define('UPLOAD_DIR_ABS', ROOT_PATH . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . 'reports' . DIRECTORY_SEPARATOR);
define('MAX_UPLOAD_SIZE', 5 * 1024 * 1024);
define('ALLOWED_MIME_TYPES', [
    'image/jpeg' => 'jpg',
    'image/png'  => 'png',
]);

define('NOMINATIM_ENDPOINT', 'https://nominatim.openstreetmap.org/reverse');
define('NOMINATIM_USER_AGENT', 'LaporJalanWebApp/1.0 (StudentProject; contact@laporjalan.local)');

define('REPORT_CATEGORIES', [
    'Jalan berlubang',
    'Jalan retak',
    'Aspal rusak',
    'Jalan amblas',
    'Jalan rusak berat',
    'Kerusakan lainnya',
]);

define('REPORT_STATUSES', [
    'Menunggu Verifikasi',
    'Diverifikasi',
    'Sedang Diproses',
    'Selesai',
    'Ditolak',
]);