<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

requireRole('admin');

$pdo = getDBConnection();
$currentAdminId = (int) currentUser()['id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Token keamanan tidak valid (CSRF).');
        header('Location: ' . BASE_URL . '/admin/kelola-pengguna.php');
        exit;
    }

    $targetUserId = filter_input(INPUT_POST, 'user_id', FILTER_VALIDATE_INT);
    $newActive = isset($_POST['is_active']) && (string) $_POST['is_active'] === '1' ? 1 : 0;

    if (!$targetUserId || $targetUserId <= 0) {
        setFlash('danger', 'ID pengguna tidak valid.');
    } elseif ($targetUserId === $currentAdminId && $newActive === 0) {
        setFlash('warning', 'Anda tidak dapat menonaktifkan akun admin yang sedang digunakan.');
    } else {
        try {
            $stmt = $pdo->prepare('UPDATE users SET is_active = :is_active WHERE id = :id');
            $stmt->execute([
                'is_active' => $newActive,
                'id'        => $targetUserId,
            ]);
            setFlash('success', 'Status akun pengguna berhasil diperbarui.');
        } catch (PDOException $e) {
            error_log('Toggle User Status Error: ' . $e->getMessage());
            setFlash('danger', 'Gagal memperbarui status pengguna.');
        }
    }

    header('Location: ' . BASE_URL . '/admin/kelola-pengguna.php');
    exit;
}

$usersStmt = $pdo->query("
    SELECT u.id, u.name, u.email, u.role, u.is_active, u.created_at, COUNT(r.id) AS total_reports
    FROM users u
    LEFT JOIN reports r ON u.id = r.user_id
    GROUP BY u.id, u.name, u.email, u.role, u.is_active, u.created_at
    ORDER BY u.created_at DESC
");
$users = $usersStmt->fetchAll();

$pageTitle = 'Kelola Pengguna';
require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/sidebar_admin.php';
?>

<div class="lj-card p-4">
  <h6 class="fw-bold mb-3">Data Pengguna Terdaftar (<?= count($users) ?>)</h6>

  <div class="table-responsive">
    <table class="table table-hover align-middle small mb-0">
      <thead class="table-light">
        <tr>
          <th>#</th>
          <th>Nama</th>
          <th>Email</th>
          <th>Role</th>
          <th>Jumlah Laporan</th>
          <th>Status Akun</th>
          <th>Terdaftar</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php foreach ($users as $u): ?>
          <tr>
            <td class="fw-semibold">#<?= (int) $u['id'] ?></td>
            <td class="fw-semibold"><?= e($u['name']) ?></td>
            <td><?= e($u['email']) ?></td>
            <td>
              <?php if ($u['role'] === 'admin'): ?>
                <span class="badge bg-primary">Admin</span>
              <?php else: ?>
                <span class="badge bg-info-subtle text-dark">Masyarakat</span>
              <?php endif; ?>
            </td>
            <td><?= (int) $u['total_reports'] ?></td>
            <td>
              <?php if ((int) $u['is_active'] === 1): ?>
                <span class="badge bg-success-subtle text-success">Aktif</span>
              <?php else: ?>
                <span class="badge bg-danger-subtle text-danger">Nonaktif</span>
              <?php endif; ?>
            </td>
            <td class="text-muted"><?= date('d M Y', strtotime($u['created_at'])) ?></td>
            <td>
              <?php if ((int) $u['id'] !== $currentAdminId): ?>
                <form method="POST" action="<?= e(BASE_URL) ?>/admin/kelola-pengguna.php" class="d-inline">
                  <?= csrfField() ?>
                  <input type="hidden" name="user_id" value="<?= (int) $u['id'] ?>">
                  <input type="hidden" name="is_active" value="<?= (int) $u['is_active'] === 1 ? '0' : '1' ?>">
                  <button type="submit" class="btn btn-sm <?= (int) $u['is_active'] === 1 ? 'btn-outline-warning' : 'btn-outline-success' ?>">
                    <?= (int) $u['is_active'] === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                  </button>
                </form>
              <?php else: ?>
                <span class="text-muted fst-italic">Akun aktif</span>
              <?php endif; ?>
            </td>
          </tr>
        <?php endforeach; ?>
      </tbody>
    </table>
  </div>
</div>

  </main>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>