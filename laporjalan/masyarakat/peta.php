<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';

$pdo = getDBConnection();

$markerStmt = $pdo->query("
    SELECT id, title, category, description, photo_path, latitude, longitude, address_text, status, admin_note, created_at
    FROM reports
    ORDER BY created_at DESC
");
$initialMarkers = $markerStmt->fetchAll();

$user = currentUser();
$pageTitle = 'Peta Kerusakan Jalan';
$useLeaflet = true;
$bodyClass = ($user && $user['role'] === 'masyarakat') ? 'has-mobile-nav' : '';

require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<section class="py-4 py-lg-5">
  <div class="container">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-4">
      <div>
        <h3 class="fw-bold mb-1">Peta Persebaran Kerusakan Jalan</h3>
        <p class="text-muted small mb-0">Klik titik marker untuk melihat foto, alamat, dan status penanganan kerusakan.</p>
      </div>
      <div class="d-flex flex-wrap align-items-center gap-2">
        <span class="badge bg-primary-subtle text-primary px-3 py-2 rounded-pill fw-semibold" id="markerCountBadge">
          <?= count($initialMarkers) ?> Titik Laporan
        </span>
        <button type="button" class="btn btn-navy btn-sm" id="btnLocateMe">
          <i class="fa-solid fa-location-crosshairs me-1"></i> Lokasi Saya
        </button>
      </div>
    </div>

    <div class="lj-card p-3 p-md-4 mb-4">
      <div class="row g-3 align-items-end">
        <div class="col-sm-6 col-md-4">
          <label for="filterCategory" class="form-label small fw-semibold mb-1">Filter Kategori</label>
          <select id="filterCategory" class="form-select form-select-sm">
            <option value="">Semua Kategori</option>
            <?php foreach (REPORT_CATEGORIES as $cat): ?>
              <option value="<?= e($cat) ?>"><?= e($cat) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-sm-6 col-md-4">
          <label for="filterStatus" class="form-label small fw-semibold mb-1">Filter Status</label>
          <select id="filterStatus" class="form-select form-select-sm">
            <option value="">Semua Status</option>
            <?php foreach (REPORT_STATUSES as $st): ?>
              <option value="<?= e($st) ?>"><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>

        <div class="col-md-4">
          <div class="d-flex flex-wrap gap-2 small">
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#d97706;"></span> Menunggu</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#0284c7;"></span> Diverifikasi</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#7c3aed;"></span> Diproses</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#16a34a;"></span> Selesai</span>
            <span class="d-inline-flex align-items-center gap-1"><span class="rounded-circle d-inline-block" style="width:10px;height:10px;background:#dc2626;"></span> Ditolak</span>
          </div>
        </div>
      </div>
    </div>

    <div class="lj-card p-2 p-md-3">
      <div id="laporJalanMap" class="lj-map-box"></div>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" crossorigin=""></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/map-view.js"></script>
<script>
  document.addEventListener('DOMContentLoaded', () => {
    LaporJalanMap.init({
      containerId: 'laporJalanMap',
      baseUrl: <?= json_encode(BASE_URL) ?>,
      initialMarkers: <?= json_encode($initialMarkers, JSON_UNESCAPED_UNICODE) ?>
    });
  });
</script>
</body>
</html>