<?php
declare(strict_types=1);

require_once __DIR__ . '/config/database.php';
require_once __DIR__ . '/includes/session.php';

$pdo = getDBConnection();

$stats = $pdo->query("
    SELECT
        COUNT(*) AS total,
        SUM(CASE WHEN status = 'Menunggu Verifikasi' THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status IN ('Diverifikasi', 'Sedang Diproses') THEN 1 ELSE 0 END) AS proses,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
    FROM reports
")->fetch() ?: ['total' => 0, 'menunggu' => 0, 'proses' => 0, 'selesai' => 0];

$recentReports = $pdo->query("
    SELECT r.id, r.title, r.category, r.address_text, r.status, r.photo_path, r.created_at, u.name AS reporter_name
    FROM reports r
    JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
    LIMIT 3
")->fetchAll();

$user = currentUser();
$pageTitle = 'Beranda';
$bodyClass = ($user && $user['role'] === 'masyarakat') ? 'has-mobile-nav' : '';

require_once __DIR__ . '/includes/layout_head.php';
require_once __DIR__ . '/includes/navbar.php';

function renderStatusBadge(string $status): string
{
    $map = [
        'Menunggu Verifikasi' => 'status-menunggu',
        'Diverifikasi'        => 'status-diverifikasi',
        'Sedang Diproses'     => 'status-diproses',
        'Selesai'             => 'status-selesai',
        'Ditolak'             => 'status-ditolak',
    ];
    return '<span class="badge-status ' . ($map[$status] ?? 'status-menunggu') . '">' . e($status) . '</span>';
}
?>
<section class="lj-hero py-5">
  <div class="container py-lg-4">
    <div class="row align-items-center g-4">
      <div class="col-lg-7">
        <div class="lj-pill-badge mb-3">
          <i class="fa-solid fa-satellite-dish text-info"></i>
          <span>Pelaporan Kerusakan Jalan Berbasis GPS &amp; Peta</span>
        </div>
        <h1 class="display-5 fw-bold mb-3">Laporkan Jalan Rusak Lebih Cepat, Pantau Perbaikan Real-Time.</h1>
        <p class="lead text-white-50 mb-4">
          Tersedia untuk ponsel dan desktop dengan dukungan GPS, peta interaktif OpenStreetMap, dan pembaruan status transparan.
        </p>
        <div class="d-grid d-sm-flex gap-3">
          <?php if ($user && $user['role'] === 'masyarakat'): ?>
            <a href="<?= e(BASE_URL) ?>/masyarakat/buat-laporan.php" class="btn btn-sky btn-lg">Buat Laporan Baru</a>
            <a href="<?= e(BASE_URL) ?>/masyarakat/peta.php" class="btn btn-outline-light btn-lg rounded-3">Lihat Peta</a>
          <?php elseif ($user && $user['role'] === 'admin'): ?>
            <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="btn btn-sky btn-lg">Dashboard Admin</a>
          <?php else: ?>
            <a href="<?= e(BASE_URL) ?>/auth/register.php" class="btn btn-sky btn-lg">Daftar &amp; Laporkan</a>
            <a href="<?= e(BASE_URL) ?>/auth/login.php" class="btn btn-outline-light btn-lg rounded-3">Masuk</a>
          <?php endif; ?>
        </div>
      </div>
      <div class="col-lg-5">
        <div class="lj-hero-preview">
          <div class="row g-3 text-center">
            <div class="col-6">
              <div class="p-3 rounded-4 bg-white bg-opacity-10">
                <div class="text-info small">Total Laporan</div>
                <div class="fs-2 fw-bold"><?= (int) $stats['total'] ?></div>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-4 bg-white bg-opacity-10">
                <div class="text-warning small">Menunggu</div>
                <div class="fs-2 fw-bold"><?= (int) $stats['menunggu'] ?></div>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-4 bg-white bg-opacity-10">
                <div class="text-info small">Diproses</div>
                <div class="fs-2 fw-bold"><?= (int) $stats['proses'] ?></div>
              </div>
            </div>
            <div class="col-6">
              <div class="p-3 rounded-4 bg-white bg-opacity-10">
                <div class="text-success small">Selesai</div>
                <div class="fs-2 fw-bold"><?= (int) $stats['selesai'] ?></div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<section class="py-5">
  <div class="container">
    <h3 class="fw-bold mb-4">Laporan Terbaru</h3>
    <div class="row g-4">
      <?php foreach ($recentReports as $item): ?>
        <div class="col-md-6 col-lg-4">
          <div class="lj-card lj-card-hover overflow-hidden h-100 d-flex flex-column">
            <img src="<?= e(BASE_URL . '/' . ltrim($item['photo_path'], '/')) ?>" alt="<?= e($item['title']) ?>" class="w-100 object-fit-cover" style="height:190px;">
            <div class="p-4 flex-grow-1 d-flex flex-column">
              <div class="d-flex justify-content-between align-items-center gap-2 mb-2">
                <span class="badge bg-light text-dark border"><?= e($item['category']) ?></span>
                <?= renderStatusBadge($item['status']) ?>
              </div>
              <h5 class="fw-bold"><?= e($item['title']) ?></h5>
              <p class="text-muted small mb-3"><i class="fa-solid fa-location-dot text-danger me-1"></i><?= e($item['address_text']) ?></p>
              <div class="mt-auto pt-2 border-top d-flex justify-content-between small text-muted">
                <span><?= e($item['reporter_name']) ?></span>
                <span><?= date('d M Y', strtotime($item['created_at'])) ?></span>
              </div>
            </div>
          </div>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>