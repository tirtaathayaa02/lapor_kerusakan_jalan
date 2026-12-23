<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';

requireRole('masyarakat');

$pdo = getDBConnection();
$user = currentUser();
$userId = (int) $user['id'];

$statStmt = $pdo->prepare("
    SELECT
        COUNT(*) AS total_saya,
        SUM(CASE WHEN status = 'Menunggu Verifikasi' THEN 1 ELSE 0 END) AS menunggu,
        SUM(CASE WHEN status IN ('Diverifikasi', 'Sedang Diproses') THEN 1 ELSE 0 END) AS diproses,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
    FROM reports
    WHERE user_id = :user_id
");
$statStmt->execute(['user_id' => $userId]);
$stats = $statStmt->fetch() ?: ['total_saya' => 0, 'menunggu' => 0, 'diproses' => 0, 'selesai' => 0];

$recentStmt = $pdo->prepare("
    SELECT id, title, category, address_text, status, admin_note, photo_path, created_at
    FROM reports
    WHERE user_id = :user_id
    ORDER BY created_at DESC
    LIMIT 5
");
$recentStmt->execute(['user_id' => $userId]);
$recentReports = $recentStmt->fetchAll();

$pageTitle = 'Dashboard Masyarakat';
$bodyClass = 'has-mobile-nav';

require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/navbar.php';

function badgeStatus(string $status): string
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

<section class="py-4 py-lg-5">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
      <div>
        <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-2">Portal Masyarakat</span>
        <h3 class="fw-bold mb-1">Halo, <?= e($user['name']) ?></h3>
        <p class="text-muted small mb-0">Pantau status laporan kerusakan jalan Anda dan kirim laporan baru kapan saja.</p>
      </div>
      <div class="d-flex gap-2">
        <a href="<?= e(BASE_URL) ?>/masyarakat/peta.php" class="btn btn-outline-primary rounded-3">
          <i class="fa-solid fa-map-location-dot me-1"></i> Peta Jalan
        </a>
        <a href="<?= e(BASE_URL) ?>/masyarakat/buat-laporan.php" class="btn btn-sky">
          <i class="fa-solid fa-plus me-1"></i> Buat Laporan
        </a>
      </div>
    </div>

    <div class="row g-3 g-md-4 mb-4">
      <div class="col-6 col-lg-3">
        <div class="lj-card lj-stat-card p-3 p-md-4 h-100">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="text-muted small fw-semibold">Total Laporan Saya</div>
              <div class="fs-2 fw-bold mt-1"><?= (int) $stats['total_saya'] ?></div>
            </div>
            <span class="lj-stat-icon bg-primary-subtle text-primary"><i class="fa-solid fa-file-lines"></i></span>
          </div>
        </div>
      </div>

      <div class="col-6 col-lg-3">
        <div class="lj-card p-3 p-md-4 h-100" style="border-left:4px solid #d97706;">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="text-muted small fw-semibold">Menunggu Verifikasi</div>
              <div class="fs-2 fw-bold mt-1"><?= (int) $stats['menunggu'] ?></div>
            </div>
            <span class="lj-stat-icon bg-warning-subtle text-warning"><i class="fa-solid fa-clock"></i></span>
          </div>
        </div>
      </div>

      <div class="col-6 col-lg-3">
        <div class="lj-card p-3 p-md-4 h-100" style="border-left:4px solid #7c3aed;">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="text-muted small fw-semibold">Sedang Diproses</div>
              <div class="fs-2 fw-bold mt-1"><?= (int) $stats['diproses'] ?></div>
            </div>
            <span class="lj-stat-icon bg-info-subtle text-info"><i class="fa-solid fa-helmet-safety"></i></span>
          </div>
        </div>
      </div>

      <div class="col-6 col-lg-3">
        <div class="lj-card p-3 p-md-4 h-100" style="border-left:4px solid #16a34a;">
          <div class="d-flex justify-content-between align-items-start">
            <div>
              <div class="text-muted small fw-semibold">Laporan Selesai</div>
              <div class="fs-2 fw-bold mt-1"><?= (int) $stats['selesai'] ?></div>
            </div>
            <span class="lj-stat-icon bg-success-subtle text-success"><i class="fa-solid fa-circle-check"></i></span>
          </div>
        </div>
      </div>
    </div>

    <div class="lj-card p-4">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h5 class="fw-bold mb-0">Laporan Terbaru Saya</h5>
        <a href="<?= e(BASE_URL) ?>/masyarakat/laporan-saya.php" class="small fw-semibold text-primary text-decoration-none">
          Lihat Semua <i class="fa-solid fa-arrow-right ms-1"></i>
        </a>
      </div>

      <?php if (empty($recentReports)): ?>
        <div class="text-center py-5 text-muted">
          <i class="fa-solid fa-road-circle-exclamation fs-1 mb-3 text-secondary"></i>
          <p class="mb-3">Anda belum pernah mengirimkan laporan kerusakan jalan.</p>
          <a href="<?= e(BASE_URL) ?>/masyarakat/buat-laporan.php" class="btn btn-sky">
            <i class="fa-solid fa-plus me-1"></i> Buat Laporan Pertama
          </a>
        </div>
      <?php else: ?>
        <div class="table-responsive d-none d-md-block">
          <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
              <tr>
                <th>Laporan</th>
                <th>Kategori</th>
                <th>Lokasi</th>
                <th>Status</th>
                <th>Tanggal</th>
              </tr>
            </thead>
            <tbody>
              <?php foreach ($recentReports as $rpt): ?>
                <tr>
                  <td>
                    <div class="d-flex align-items-center gap-3">
                      <img src="<?= e(BASE_URL . '/' . ltrim($rpt['photo_path'], '/')) ?>" alt="<?= e($rpt['title']) ?>" class="rounded-3 object-fit-cover" style="width:52px;height:52px;">
                      <div>
                        <div class="fw-semibold"><?= e($rpt['title']) ?></div>
                        <?php if (!empty($rpt['admin_note'])): ?>
                          <small class="text-muted d-block">Catatan: <?= e($rpt['admin_note']) ?></small>
                        <?php endif; ?>
                      </div>
                    </div>
                  </td>
                  <td><span class="badge bg-light text-dark border"><?= e($rpt['category']) ?></span></td>
                  <td class="small text-muted"><?= e($rpt['address_text']) ?></td>
                  <td><?= badgeStatus($rpt['status']) ?></td>
                  <td class="small text-muted text-nowrap"><?= date('d M Y', strtotime($rpt['created_at'])) ?></td>
                </tr>
              <?php endforeach; ?>
            </tbody>
          </table>
        </div>

        <div class="d-grid gap-3 d-md-none">
          <?php foreach ($recentReports as $rpt): ?>
            <div class="p-3 rounded-4 border bg-light bg-opacity-50">
              <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                <span class="badge bg-white text-dark border"><?= e($rpt['category']) ?></span>
                <?= badgeStatus($rpt['status']) ?>
              </div>
              <div class="fw-bold mb-1"><?= e($rpt['title']) ?></div>
              <div class="small text-muted mb-2"><i class="fa-solid fa-location-dot text-danger me-1"></i><?= e($rpt['address_text']) ?></div>
              <?php if (!empty($rpt['admin_note'])): ?>
                <div class="small bg-white p-2 rounded-3 border text-secondary mb-2">
                  <strong>Catatan Admin:</strong> <?= e($rpt['admin_note']) ?>
                </div>
              <?php endif; ?>
              <div class="small text-muted"><?= date('d M Y, H:i', strtotime($rpt['created_at'])) ?></div>
            </div>
          <?php endforeach; ?>
        </div>
      <?php endif; ?>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>