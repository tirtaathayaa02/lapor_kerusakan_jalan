<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';

requireRole('admin');

$pdo = getDBConnection();

$statusFilter = trim((string) ($_GET['new_status'] ?? ''));
$keyword = trim((string) ($_GET['q'] ?? ''));

$sql = "
    SELECT
        h.id,
        h.report_id,
        h.old_status,
        h.new_status,
        h.note,
        h.created_at,
        r.title AS report_title,
        r.address_text,
        u.name AS changed_by_name,
        u.role AS changed_by_role
    FROM report_status_history h
    JOIN reports r ON h.report_id = r.id
    LEFT JOIN users u ON h.changed_by = u.id
    WHERE 1=1
";
$params = [];

if ($statusFilter !== '' && in_array($statusFilter, REPORT_STATUSES, true)) {
    $sql .= " AND h.new_status = :new_status";
    $params['new_status'] = $statusFilter;
}

if ($keyword !== '') {
    if (ctype_digit($keyword)) {
        $sql .= " AND (h.report_id = :exact_id OR r.title LIKE :kw OR h.note LIKE :kw2)";
        $params['exact_id'] = (int) $keyword;
        $params['kw'] = '%' . $keyword . '%';
        $params['kw2'] = '%' . $keyword . '%';
    } else {
        $sql .= " AND (r.title LIKE :kw OR r.address_text LIKE :kw2 OR h.note LIKE :kw3)";
        $params['kw'] = '%' . $keyword . '%';
        $params['kw2'] = '%' . $keyword . '%';
        $params['kw3'] = '%' . $keyword . '%';
    }
}

$sql .= " ORDER BY h.created_at DESC, h.id DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$histories = $stmt->fetchAll();

$pageTitle = 'Riwayat Status';
require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/sidebar_admin.php';

function badgeRiwayat(string $status): string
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

<div class="lj-card p-3 p-md-4 mb-4">
  <form method="GET" action="<?= e(BASE_URL) ?>/admin/riwayat-status.php" class="row g-3 align-items-end">
    <div class="col-sm-6 col-md-4">
      <label class="form-label small fw-semibold mb-1">Filter Status Baru</label>
      <select name="new_status" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <?php foreach (REPORT_STATUSES as $st): ?>
          <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>

    <div class="col-sm-6 col-md-5">
      <label class="form-label small fw-semibold mb-1">Cari ID / Judul Laporan / Catatan</label>
      <input type="text" name="q" class="form-control form-control-sm" placeholder="Contoh: 1, Simpang Lima, survei..." value="<?= e($keyword) ?>">
    </div>

    <div class="col-md-3 d-flex gap-2">
      <button type="submit" class="btn btn-navy btn-sm flex-grow-1">
        <i class="fa-solid fa-magnifying-glass me-1"></i> Cari
      </button>
      <?php if ($statusFilter !== '' || $keyword !== ''): ?>
        <a href="<?= e(BASE_URL) ?>/admin/riwayat-status.php" class="btn btn-light btn-sm border">Reset</a>
      <?php endif; ?>
    </div>
  </form>
</div>

<div class="lj-card p-4">
  <div class="d-flex justify-content-between align-items-center mb-3">
    <h6 class="fw-bold mb-0">Log Perubahan Status Laporan (<?= count($histories) ?>)</h6>
    <a href="<?= e(BASE_URL) ?>/admin/ekspor-laporan.php" class="btn btn-outline-primary btn-sm rounded-3">
      <i class="fa-solid fa-file-csv me-1"></i> Ekspor CSV
    </a>
  </div>

  <?php if (empty($histories)): ?>
    <div class="text-center py-5 text-muted">Belum ada log perubahan status yang cocok.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>Waktu</th>
            <th>Laporan</th>
            <th>Perubahan Status</th>
            <th>Catatan Penanganan</th>
            <th>Oleh</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($histories as $h): ?>
            <tr>
              <td class="text-muted text-nowrap"><?= date('d M Y, H:i', strtotime($h['created_at'])) ?></td>
              <td>
                <div class="fw-semibold">#<?= (int) $h['report_id'] ?> — <?= e($h['report_title']) ?></div>
                <div class="text-muted"><?= e($h['address_text']) ?></div>
              </td>
              <td>
                <?php if (!empty($h['old_status'])): ?>
                  <span class="text-muted"><?= e($h['old_status']) ?></span>
                  <i class="fa-solid fa-arrow-right mx-1 text-secondary"></i>
                <?php endif; ?>
                <?= badgeRiwayat((string) $h['new_status']) ?>
              </td>
              <td><?= !empty($h['note']) ? e($h['note']) : '<span class="text-muted">-</span>' ?></td>
              <td>
                <div class="fw-semibold"><?= e($h['changed_by_name'] ?? 'Sistem') ?></div>
                <?php if (!empty($h['changed_by_role'])): ?>
                  <span class="badge bg-light text-dark border text-capitalize"><?= e($h['changed_by_role']) ?></span>
                <?php endif; ?>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>