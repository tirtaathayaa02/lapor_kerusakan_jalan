<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

requireRole('admin');

$pdo = getDBConnection();
$adminId = (int) currentUser()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Token keamanan tidak valid (CSRF). Silakan coba lagi.');
        header('Location: ' . BASE_URL . '/admin/kelola-laporan.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    $reportId = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);

    if (!$reportId || $reportId <= 0) {
        setFlash('danger', 'ID laporan tidak valid.');
        header('Location: ' . BASE_URL . '/admin/kelola-laporan.php');
        exit;
    }

    if ($action === 'update_status') {
        $newStatus = trim((string) ($_POST['status'] ?? ''));
        $adminNote = trim((string) ($_POST['admin_note'] ?? ''));

        if (!in_array($newStatus, REPORT_STATUSES, true)) {
            setFlash('danger', 'Status laporan tidak valid.');
            header('Location: ' . BASE_URL . '/admin/kelola-laporan.php');
            exit;
        }

        try {
            $findStmt = $pdo->prepare('SELECT id, status FROM reports WHERE id = :id LIMIT 1');
            $findStmt->execute(['id' => $reportId]);
            $currentReport = $findStmt->fetch();

            if (!$currentReport) {
                setFlash('warning', 'Laporan tidak ditemukan.');
            } else {
                $oldStatus = (string) $currentReport['status'];
                $pdo->beginTransaction();

                $updStmt = $pdo->prepare('
                    UPDATE reports
                    SET status = :status, admin_note = :admin_note, verified_by = :verified_by
                    WHERE id = :id
                ');
                $updStmt->execute([
                    'status'      => $newStatus,
                    'admin_note'  => $adminNote !== '' ? $adminNote : null,
                    'verified_by' => $adminId,
                    'id'          => $reportId,
                ]);

                $histStmt = $pdo->prepare('
                    INSERT INTO report_status_history (report_id, changed_by, old_status, new_status, note)
                    VALUES (:report_id, :changed_by, :old_status, :new_status, :note)
                ');
                $histStmt->execute([
                    'report_id'  => $reportId,
                    'changed_by' => $adminId,
                    'old_status' => $oldStatus,
                    'new_status' => $newStatus,
                    'note'       => $adminNote !== '' ? $adminNote : "Status diperbarui menjadi {$newStatus}.",
                ]);

                $pdo->commit();
                setFlash('success', "Status laporan #{$reportId} berhasil diperbarui menjadi \"{$newStatus}\".");
            }
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('Admin Update Status Error: ' . $e->getMessage());
            setFlash('danger', 'Gagal memperbarui status laporan.');
        }
    } elseif ($action === 'delete_report') {
        try {
            $stmt = $pdo->prepare('SELECT photo_path FROM reports WHERE id = :id LIMIT 1');
            $stmt->execute(['id' => $reportId]);
            $row = $stmt->fetch();

            if (!$row) {
                setFlash('warning', 'Laporan tidak ditemukan.');
            } else {
                $delStmt = $pdo->prepare('DELETE FROM reports WHERE id = :id');
                $delStmt->execute(['id' => $reportId]);

                $photoRel = (string) ($row['photo_path'] ?? '');
                if (str_starts_with($photoRel, 'uploads/reports/')) {
                    $absFile = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photoRel);
                    if (is_file($absFile)) {
                        @unlink($absFile);
                    }
                }

                setFlash('success', "Laporan #{$reportId} yang tidak valid telah dihapus.");
            }
        } catch (PDOException $e) {
            error_log('Admin Delete Report Error: ' . $e->getMessage());
            setFlash('danger', 'Gagal menghapus laporan.');
        }
    }

    header('Location: ' . BASE_URL . '/admin/kelola-laporan.php');
    exit;
}

$filterStatus = trim((string) ($_GET['status'] ?? ''));
$filterCategory = trim((string) ($_GET['category'] ?? ''));

$sql = "
    SELECT r.*, u.name AS reporter_name, u.email AS reporter_email
    FROM reports r
    JOIN users u ON r.user_id = u.id
    WHERE 1=1
";
$params = [];

if ($filterStatus !== '' && in_array($filterStatus, REPORT_STATUSES, true)) {
    $sql .= " AND r.status = :status";
    $params['status'] = $filterStatus;
}
if ($filterCategory !== '' && in_array($filterCategory, REPORT_CATEGORIES, true)) {
    $sql .= " AND r.category = :category";
    $params['category'] = $filterCategory;
}

$sql .= " ORDER BY r.created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$pageTitle = 'Kelola Laporan';
require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/sidebar_admin.php';

function badgeKelolaStatus(string $status): string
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
  <form method="GET" action="<?= e(BASE_URL) ?>/admin/kelola-laporan.php" class="row g-3 align-items-end">
    <div class="col-sm-6 col-md-4">
      <label class="form-label small fw-semibold mb-1">Filter Status</label>
      <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Semua Status</option>
        <?php foreach (REPORT_STATUSES as $st): ?>
          <option value="<?= e($st) ?>" <?= $filterStatus === $st ? 'selected' : '' ?>><?= e($st) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-sm-6 col-md-4">
      <label class="form-label small fw-semibold mb-1">Filter Kategori</label>
      <select name="category" class="form-select form-select-sm" onchange="this.form.submit()">
        <option value="">Semua Kategori</option>
        <?php foreach (REPORT_CATEGORIES as $cat): ?>
          <option value="<?= e($cat) ?>" <?= $filterCategory === $cat ? 'selected' : '' ?>><?= e($cat) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="col-md-4">
      <a href="<?= e(BASE_URL) ?>/admin/kelola-laporan.php" class="btn btn-light btn-sm border">Reset Filter</a>
    </div>
  </form>
</div>

<div class="lj-card p-4">
  <h6 class="fw-bold mb-3">Daftar Seluruh Laporan (<?= count($reports) ?>)</h6>

  <?php if (empty($reports)): ?>
    <div class="text-center py-5 text-muted">Tidak ada laporan yang sesuai dengan filter.</div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle small mb-0">
        <thead class="table-light">
          <tr>
            <th>#</th>
            <th>Foto &amp; Judul</th>
            <th>Pelapor</th>
            <th>Kategori &amp; Lokasi</th>
            <th>Status</th>
            <th style="min-width: 260px;">Verifikasi / Ubah Status</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($reports as $r): ?>
            <tr>
              <td class="fw-semibold">#<?= (int) $r['id'] ?></td>
              <td>
                <div class="d-flex align-items-start gap-2">
                  <img src="<?= e(BASE_URL . '/' . ltrim($r['photo_path'], '/')) ?>" alt="<?= e($r['title']) ?>" class="rounded-3 object-fit-cover flex-shrink-0" style="width:58px;height:58px;">
                  <div>
                    <div class="fw-bold text-dark"><?= e($r['title']) ?></div>
                    <div class="text-muted"><?= e($r['description']) ?></div>
                  </div>
                </div>
              </td>
              <td>
                <div class="fw-semibold"><?= e($r['reporter_name']) ?></div>
                <div class="text-muted"><?= e($r['reporter_email']) ?></div>
              </td>
              <td>
                <span class="badge bg-light text-dark border mb-1"><?= e($r['category']) ?></span>
                <div class="text-muted"><i class="fa-solid fa-location-dot text-danger me-1"></i><?= e($r['address_text']) ?></div>
                <div class="text-secondary" style="font-size:0.75rem;">GPS: <?= e((string) $r['latitude']) ?>, <?= e((string) $r['longitude']) ?></div>
              </td>
              <td>
                <?= badgeKelolaStatus($r['status']) ?>
                <?php if (!empty($r['admin_note'])): ?>
                  <div class="text-muted mt-1" style="max-width:180px;">Catatan: <?= e($r['admin_note']) ?></div>
                <?php endif; ?>
              </td>
              <td>
                <form method="POST" action="<?= e(BASE_URL) ?>/admin/kelola-laporan.php" class="d-grid gap-2">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="update_status">
                  <input type="hidden" name="report_id" value="<?= (int) $r['id'] ?>">
                  <select name="status" class="form-select form-select-sm">
                    <?php foreach (REPORT_STATUSES as $st): ?>
                      <option value="<?= e($st) ?>" <?= $r['status'] === $st ? 'selected' : '' ?>><?= e($st) ?></option>
                    <?php endforeach; ?>
                  </select>
                  <input type="text" name="admin_note" class="form-control form-control-sm" placeholder="Catatan penanganan..." value="<?= e($r['admin_note'] ?? '') ?>">
                  <button type="submit" class="btn btn-navy btn-sm">
                    <i class="fa-solid fa-check me-1"></i> Simpan Status
                  </button>
                </form>
              </td>
              <td>
                <form method="POST" action="<?= e(BASE_URL) ?>/admin/kelola-laporan.php" onsubmit="return confirm('Hapus laporan #<?= (int) $r['id'] ?> secara permanen?');">
                  <?= csrfField() ?>
                  <input type="hidden" name="action" value="delete_report">
                  <input type="hidden" name="report_id" value="<?= (int) $r['id'] ?>">
                  <button type="submit" class="btn btn-outline-danger btn-sm" title="Hapus Laporan">
                    <i class="fa-solid fa-trash"></i>
                  </button>
                </form>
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