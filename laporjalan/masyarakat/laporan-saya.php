<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

requireRole('masyarakat');

$pdo = getDBConnection();
$user = currentUser();
$userId = (int) $user['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Sesi formulir tidak valid (CSRF token salah). Silakan coba lagi.');
        header('Location: ' . BASE_URL . '/masyarakat/laporan-saya.php');
        exit;
    }

    $action = (string) ($_POST['action'] ?? '');
    $reportId = filter_input(INPUT_POST, 'report_id', FILTER_VALIDATE_INT);

    if ($action === 'delete_my_report' && $reportId && $reportId > 0) {
        try {
            $findStmt = $pdo->prepare('
                SELECT id, photo_path, status
                FROM reports
                WHERE id = :id AND user_id = :user_id
                LIMIT 1
            ');
            $findStmt->execute([
                'id'      => $reportId,
                'user_id' => $userId,
            ]);
            $target = $findStmt->fetch();

            if (!$target) {
                setFlash('warning', 'Laporan tidak ditemukan atau bukan milik akun Anda.');
            } elseif ($target['status'] !== 'Menunggu Verifikasi') {
                setFlash('warning', 'Laporan yang sudah diverifikasi atau diproses admin tidak dapat dihapus.');
            } else {
                $delStmt = $pdo->prepare('DELETE FROM reports WHERE id = :id AND user_id = :user_id');
                $delStmt->execute([
                    'id'      => $reportId,
                    'user_id' => $userId,
                ]);

                $photoRel = (string) ($target['photo_path'] ?? '');
                if (str_starts_with($photoRel, 'uploads/reports/')) {
                    $absFile = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photoRel);
                    if (is_file($absFile)) {
                        @unlink($absFile);
                    }
                }

                setFlash('success', 'Laporan berhasil dihapus.');
            }
        } catch (PDOException $e) {
            error_log('User Delete Report Error: ' . $e->getMessage());
            setFlash('danger', 'Gagal menghapus laporan. Silakan coba lagi.');
        }
    } else {
        setFlash('danger', 'Permintaan hapus laporan tidak valid.');
    }

    header('Location: ' . BASE_URL . '/masyarakat/laporan-saya.php');
    exit;
}

$statusFilter = trim((string) ($_GET['status'] ?? ''));

$sql = "
    SELECT id, title, category, description, photo_path, latitude, longitude, address_text, status, admin_note, created_at, updated_at
    FROM reports
    WHERE user_id = :user_id
";
$params = ['user_id' => $userId];

if ($statusFilter !== '' && in_array($statusFilter, REPORT_STATUSES, true)) {
    $sql .= " AND status = :status";
    $params['status'] = $statusFilter;
}

$sql .= " ORDER BY created_at DESC";

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$reports = $stmt->fetchAll();

$historyByReport = [];
if (!empty($reports)) {
    $reportIds = array_column($reports, 'id');
    $placeholders = implode(',', array_fill(0, count($reportIds), '?'));
    $histStmt = $pdo->prepare("
        SELECT h.report_id, h.old_status, h.new_status, h.note, h.created_at, u.name AS changed_by_name
        FROM report_status_history h
        LEFT JOIN users u ON h.changed_by = u.id
        WHERE h.report_id IN ($placeholders)
        ORDER BY h.created_at ASC
    ");
    $histStmt->execute($reportIds);
    foreach ($histStmt->fetchAll() as $h) {
        $historyByReport[(int) $h['report_id']][] = $h;
    }
}

$pageTitle = 'Laporan Saya';
$bodyClass = 'has-mobile-nav';

require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/navbar.php';

function renderBadge(string $status): string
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
    <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-3 mb-4">
      <div>
        <h3 class="fw-bold mb-1">Riwayat Laporan Saya</h3>
        <p class="text-muted small mb-0">Lihat detail laporan, catatan penanganan petugas, dan riwayat status.</p>
      </div>
      <a href="<?= e(BASE_URL) ?>/masyarakat/buat-laporan.php" class="btn btn-sky">
        <i class="fa-solid fa-plus me-1"></i> Buat Laporan Baru
      </a>
    </div>

    <?php $flash = getFlash(); ?>
    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show rounded-3 mb-4" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>

    <div class="lj-card p-3 mb-4">
      <form method="GET" action="<?= e(BASE_URL) ?>/masyarakat/laporan-saya.php" class="row g-2 align-items-center">
        <div class="col-sm-8 col-md-5">
          <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
            <option value="">Semua Status</option>
            <?php foreach (REPORT_STATUSES as $st): ?>
              <option value="<?= e($st) ?>" <?= $statusFilter === $st ? 'selected' : '' ?>><?= e($st) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <?php if ($statusFilter !== ''): ?>
          <div class="col-auto">
            <a href="<?= e(BASE_URL) ?>/masyarakat/laporan-saya.php" class="btn btn-light btn-sm border">Reset Filter</a>
          </div>
        <?php endif; ?>
      </form>
    </div>

    <?php if (empty($reports)): ?>
      <div class="lj-card p-5 text-center text-muted">
        <i class="fa-solid fa-folder-open fs-1 mb-3 text-secondary"></i>
        <p class="mb-0">Tidak ada data laporan untuk filter yang dipilih.</p>
      </div>
    <?php else: ?>
      <div class="row g-4">
        <?php foreach ($reports as $r): ?>
          <?php $histories = $historyByReport[(int) $r['id']] ?? []; ?>
          <div class="col-12">
            <div class="lj-card p-4">
              <div class="row g-4 align-items-start">
                <div class="col-md-4 col-lg-3">
                  <img
                    src="<?= e(BASE_URL . '/' . ltrim($r['photo_path'], '/')) ?>"
                    alt="<?= e($r['title']) ?>"
                    class="w-100 rounded-3 border object-fit-cover"
                    style="height: 180px;"
                  >
                </div>

                <div class="col-md-8 col-lg-9">
                  <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <div class="d-flex align-items-center gap-2">
                      <span class="badge bg-light text-dark border"><?= e($r['category']) ?></span>
                      <?= renderBadge($r['status']) ?>
                    </div>
                    <div class="d-flex align-items-center gap-2">
                      <small class="text-muted">Dikirim: <?= date('d M Y, H:i', strtotime($r['created_at'])) ?></small>
                      <?php if ($r['status'] === 'Menunggu Verifikasi'): ?>
                        <form method="POST" action="<?= e(BASE_URL) ?>/masyarakat/laporan-saya.php" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus laporan ini?');">
                          <?= csrfField() ?>
                          <input type="hidden" name="action" value="delete_my_report">
                          <input type="hidden" name="report_id" value="<?= (int) $r['id'] ?>">
                          <button type="submit" class="btn btn-outline-danger btn-sm rounded-3">
                            <i class="fa-solid fa-trash me-1"></i> Hapus
                          </button>
                        </form>
                      <?php endif; ?>
                    </div>
                  </div>

                  <h5 class="fw-bold mb-2"><?= e($r['title']) ?></h5>
                  <p class="text-secondary small mb-2"><?= nl2br(e($r['description'])) ?></p>

                  <div class="small text-muted mb-3">
                    <i class="fa-solid fa-location-dot text-danger me-1"></i>
                    <?= e($r['address_text']) ?>
                    <span class="ms-2 text-secondary">(<?= e((string) $r['latitude']) ?>, <?= e((string) $r['longitude']) ?>)</span>
                  </div>

                  <?php if (!empty($r['admin_note'])): ?>
                    <div class="p-3 rounded-3 bg-primary-subtle bg-opacity-50 border border-primary-subtle small mb-3">
                      <strong class="text-primary"><i class="fa-solid fa-clipboard-user me-1"></i> Catatan Penanganan Terbaru:</strong>
                      <span class="text-dark"><?= e($r['admin_note']) ?></span>
                    </div>
                  <?php endif; ?>

                  <?php if (!empty($histories)): ?>
                    <div class="border-top pt-3">
                      <div class="small fw-semibold text-muted mb-2">Riwayat Perubahan Status</div>
                      <div class="d-grid gap-1 small">
                        <?php foreach ($histories as $h): ?>
                          <div class="d-flex flex-wrap justify-content-between text-secondary">
                            <span>
                              <strong><?= e($h['new_status']) ?></strong>
                              <?php if (!empty($h['note'])): ?>
                                — <?= e($h['note']) ?>
                              <?php endif; ?>
                            </span>
                            <span class="text-muted"><?= date('d/m/y H:i', strtotime($h['created_at'])) ?></span>
                          </div>
                        <?php endforeach; ?>
                      </div>
                    </div>
                  <?php endif; ?>
                </div>
              </div>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>