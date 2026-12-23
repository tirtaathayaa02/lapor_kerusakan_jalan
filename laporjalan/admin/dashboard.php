<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';

requireRole('admin');

$pdo = getDBConnection();

$reportStats = $pdo->query("
    SELECT
        COUNT(*) AS total_laporan,
        SUM(CASE WHEN status = 'Menunggu Verifikasi' THEN 1 ELSE 0 END) AS laporan_baru,
        SUM(CASE WHEN status = 'Diverifikasi' THEN 1 ELSE 0 END) AS diverifikasi,
        SUM(CASE WHEN status = 'Sedang Diproses' THEN 1 ELSE 0 END) AS sedang_diperbaiki,
        SUM(CASE WHEN status = 'Selesai' THEN 1 ELSE 0 END) AS selesai
    FROM reports
")->fetch() ?: [
    'total_laporan'     => 0,
    'laporan_baru'      => 0,
    'diverifikasi'      => 0,
    'sedang_diperbaiki' => 0,
    'selesai'           => 0,
];

$userCount = (int) $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();

$monthlyStmt = $pdo->query("
    SELECT DATE_FORMAT(created_at, '%Y-%m') AS ym, DATE_FORMAT(created_at, '%b %y') AS label, COUNT(*) AS total
    FROM reports
    WHERE created_at >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
    GROUP BY ym, label
    ORDER BY ym ASC
");
$monthlyRows = $monthlyStmt->fetchAll();
$monthlyLabels = array_column($monthlyRows, 'label');
$monthlyValues = array_map('intval', array_column($monthlyRows, 'total'));

$categoryLabels = REPORT_CATEGORIES;
$categoryCountsMap = array_fill_keys($categoryLabels, 0);
$catStmt = $pdo->query("SELECT category, COUNT(*) AS total FROM reports GROUP BY category");
foreach ($catStmt->fetchAll() as $row) {
    $catName = (string) $row['category'];
    if (array_key_exists($catName, $categoryCountsMap)) {
        $categoryCountsMap[$catName] = (int) $row['total'];
    }
}
$categoryValues = array_values($categoryCountsMap);

$recentStmt = $pdo->query("
    SELECT r.id, r.title, r.category, r.address_text, r.status, r.created_at, u.name AS reporter_name
    FROM reports r
    JOIN users u ON r.user_id = u.id
    ORDER BY r.created_at DESC
    LIMIT 6
");
$recentReports = $recentStmt->fetchAll();

$mapStmt = $pdo->query("
    SELECT id, title, category, description, photo_path, latitude, longitude, address_text, status, admin_note
    FROM reports
    ORDER BY created_at DESC
");
$mapMarkers = $mapStmt->fetchAll();

$pageTitle = 'Dashboard Statistik Admin';
$useLeaflet = true;

require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/sidebar_admin.php';

function adminStatusBadge(string $status): string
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

<div class="row g-3 g-xl-4 mb-4">
  <div class="col-6 col-md-4 col-xl-2">
    <div class="lj-card p-3 h-100">
      <div class="text-muted small fw-semibold">Total Laporan</div>
      <div class="fs-3 fw-bold mt-1 text-primary"><?= (int) $reportStats['total_laporan'] ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="lj-card p-3 h-100">
      <div class="text-muted small fw-semibold">Laporan Baru</div>
      <div class="fs-3 fw-bold mt-1 text-warning"><?= (int) $reportStats['laporan_baru'] ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="lj-card p-3 h-100">
      <div class="text-muted small fw-semibold">Diverifikasi</div>
      <div class="fs-3 fw-bold mt-1 text-info"><?= (int) $reportStats['diverifikasi'] ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="lj-card p-3 h-100">
      <div class="text-muted small fw-semibold">Sedang Diperbaiki</div>
      <div class="fs-3 fw-bold mt-1" style="color:#7c3aed;"><?= (int) $reportStats['sedang_diperbaiki'] ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="lj-card p-3 h-100">
      <div class="text-muted small fw-semibold">Laporan Selesai</div>
      <div class="fs-3 fw-bold mt-1 text-success"><?= (int) $reportStats['selesai'] ?></div>
    </div>
  </div>
  <div class="col-6 col-md-4 col-xl-2">
    <div class="lj-card p-3 h-100">
      <div class="text-muted small fw-semibold">Jumlah Pengguna</div>
      <div class="fs-3 fw-bold mt-1 text-dark"><?= $userCount ?></div>
    </div>
  </div>
</div>

<div class="row g-4 mb-4">
  <div class="col-lg-6">
    <div class="lj-card p-4 h-100">
      <h6 class="fw-bold mb-1">Grafik Laporan per Bulan</h6>
      <p class="text-muted small mb-3">Rekapitulasi jumlah laporan masuk 6 bulan terakhir</p>
      <canvas id="monthlyChartCanvas"></canvas>
    </div>
  </div>
  <div class="col-lg-6">
    <div class="lj-card p-4 h-100">
      <h6 class="fw-bold mb-1">Grafik Kategori Kerusakan</h6>
      <p class="text-muted small mb-3">Distribusi laporan berdasarkan jenis kerusakan jalan</p>
      <canvas id="categoryChartCanvas"></canvas>
    </div>
  </div>
</div>

<div class="row g-4">
  <div class="col-xl-7">
    <div class="lj-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Tabel Laporan Terbaru</h6>
        <a href="<?= e(BASE_URL) ?>/admin/kelola-laporan.php" class="btn btn-navy btn-sm">Kelola Semua</a>
      </div>
      <div class="table-responsive">
        <table class="table table-hover align-middle small mb-0">
          <thead class="table-light">
            <tr>
              <th>Judul &amp; Lokasi</th>
              <th>Kategori</th>
              <th>Pelapor</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php if (empty($recentReports)): ?>
              <tr><td colspan="4" class="text-center text-muted py-4">Belum ada laporan.</td></tr>
            <?php else: ?>
              <?php foreach ($recentReports as $rpt): ?>
                <tr>
                  <td>
                    <div class="fw-semibold"><?= e($rpt['title']) ?></div>
                    <div class="text-muted"><?= e($rpt['address_text']) ?></div>
                  </td>
                  <td><span class="badge bg-light text-dark border"><?= e($rpt['category']) ?></span></td>
                  <td><?= e($rpt['reporter_name']) ?></td>
                  <td><?= adminStatusBadge($rpt['status']) ?></td>
                </tr>
              <?php endforeach; ?>
            <?php endif; ?>
          </tbody>
        </table>
      </div>
    </div>
  </div>

  <div class="col-xl-5">
    <div class="lj-card p-4 h-100">
      <div class="d-flex justify-content-between align-items-center mb-3">
        <h6 class="fw-bold mb-0">Peta Persebaran Laporan</h6>
        <span class="badge bg-primary-subtle text-primary rounded-pill" id="markerCountBadge"><?= count($mapMarkers) ?> Titik Laporan</span>
      </div>
      <div id="adminOverviewMap" class="lj-map-box" style="height: 320px;"></div>
    </div>
  </div>
</div>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/admin-charts.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/map-view.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    LaporJalanCharts.init({
      monthly: {
        labels: <?= json_encode($monthlyLabels, JSON_UNESCAPED_UNICODE) ?>,
        values: <?= json_encode($monthlyValues) ?>
      },
      categories: {
        labels: <?= json_encode($categoryLabels, JSON_UNESCAPED_UNICODE) ?>,
        values: <?= json_encode($categoryValues) ?>
      }
    });

    LaporJalanMap.init({
      containerId: 'adminOverviewMap',
      baseUrl: <?= json_encode(BASE_URL) ?>,
      initialMarkers: <?= json_encode($mapMarkers, JSON_UNESCAPED_UNICODE) ?>
    });
  });
</script>
</body>
</html>