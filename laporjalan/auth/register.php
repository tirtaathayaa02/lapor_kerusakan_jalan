<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/validator.php';

if (isLoggedIn()) {
    $user = currentUser();
    $target = ($user['role'] === 'admin')
        ? BASE_URL . '/admin/dashboard.php'
        : BASE_URL . '/masyarakat/dashboard.php';
    header('Location: ' . $target);
    exit;
}

$errors = [];
$old = [
    'name'  => '',
    'email' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['general'] = 'Sesi formulir tidak valid (CSRF token salah). Silakan muat ulang halaman.';
    } else {
        $old['name'] = trim((string) ($_POST['name'] ?? ''));
        $old['email'] = strtolower(trim((string) ($_POST['email'] ?? '')));

        $validation = validateRegistrationInput($_POST);
        if (!$validation['valid']) {
            $errors = $validation['errors'];
        } else {
            $pdo = getDBConnection();
            $clean = $validation['data'];

            try {
                $checkStmt = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
                $checkStmt->execute(['email' => $clean['email']]);

                if ($checkStmt->fetch()) {
                    $errors['email'] = 'Email sudah terdaftar. Silakan gunakan email lain atau masuk.';
                } else {
                    $passwordHash = password_hash($clean['password'], PASSWORD_DEFAULT);

                    $insertStmt = $pdo->prepare("
                        INSERT INTO users (name, email, password, role, is_active)
                        VALUES (:name, :email, :password, 'masyarakat', 1)
                    ");
                    $insertStmt->execute([
                        'name'     => $clean['name'],
                        'email'    => $clean['email'],
                        'password' => $passwordHash,
                    ]);

                    setFlash('success', 'Pendaftaran akun masyarakat berhasil. Silakan masuk menggunakan email dan password Anda.');
                    header('Location: ' . BASE_URL . '/auth/login.php');
                    exit;
                }
            } catch (PDOException $e) {
                error_log('Register Error: ' . $e->getMessage());
                $errors['general'] = 'Terjadi kesalahan saat menyimpan akun. Silakan coba lagi.';
            }
        }
    }
}

$pageTitle = 'Daftar Akun Masyarakat';
require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<section class="py-4 py-lg-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-xl-10">
        <div class="bg-white border rounded-4 overflow-hidden shadow-sm">
          <div class="row g-0">
            <div class="col-lg-5 p-4 p-lg-5 d-flex flex-column justify-content-between" style="background-color: #1e293b; color: #f8fafc;">
              <div>
                <span class="d-inline-block small fw-semibold text-uppercase px-2 py-1 rounded mb-3" style="background-color: rgba(255,255,255,0.12); color: #e2e8f0; letter-spacing: 0.04em;">
                  Portal Masyarakat
                </span>
                <h2 class="fw-bold mb-3" style="color: #ffffff;">Pelaporan Kerusakan Jalan Publik</h2>
                <p class="small mb-4" style="color: #cbd5e1; line-height: 1.65;">
                  Buat akun warga untuk mengirimkan laporan kerusakan jalan disertai koordinat lokasi, dokumentasi foto, dan pemantauan status penanganan.
                </p>

                <ul class="list-unstyled small d-grid gap-2 mb-4" style="color: #f1f5f9;">
                  <li><i class="fa-solid fa-check me-2" style="color: #f59e0b;"></i>Penandaan koordinat lokasi &amp; alamat jalan</li>
                  <li><i class="fa-solid fa-check me-2" style="color: #f59e0b;"></i>Riwayat status &amp; catatan penanganan petugas</li>
                  <li><i class="fa-solid fa-check me-2" style="color: #f59e0b;"></i>Peta persebaran kerusakan terbuka</li>
                </ul>
              </div>

              <div class="small pt-3" style="border-top: 1px solid rgba(255,255,255,0.15); color: #cbd5e1;">
                Sudah punya akun?
                <a href="<?= e(BASE_URL) ?>/auth/login.php" class="fw-semibold text-decoration-underline ms-1" style="color: #ffffff;">Masuk di sini</a>
              </div>
            </div>

            <div class="col-lg-7 p-4 p-lg-5" style="background-color: #ffffff; color: #111827;">
              <h3 class="fw-bold mb-1" style="color: #111827;">Buat Akun Baru</h3>
              <p class="small mb-4" style="color: #64748b;">Khusus pendaftaran pelapor masyarakat LaporJalan.</p>

              <?php if (!empty($errors['general'])): ?>
                <div class="alert alert-danger py-2 px-3 small" role="alert">
                  <?= e($errors['general']) ?>
                </div>
              <?php endif; ?>

              <form method="POST" action="<?= e(BASE_URL) ?>/auth/register.php" novalidate>
                <?= csrfField() ?>

                <div class="mb-3">
                  <label for="name" class="form-label small fw-semibold" style="color: #111827;">Nama Lengkap</label>
                  <div class="input-group">
                    <span class="input-group-text" style="background-color: #f8fafc; color: #475569;"><i class="fa-regular fa-user"></i></span>
                    <input
                      type="text"
                      id="name"
                      name="name"
                      class="form-control <?= isset($errors['name']) ? 'is-invalid' : '' ?>"
                      placeholder="Contoh: Budi Santoso"
                      value="<?= e($old['name']) ?>"
                      required
                    >
                    <?php if (isset($errors['name'])): ?>
                      <div class="invalid-feedback"><?= e($errors['name']) ?></div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="mb-3">
                  <label for="email" class="form-label small fw-semibold" style="color: #111827;">Alamat Email</label>
                  <div class="input-group">
                    <span class="input-group-text" style="background-color: #f8fafc; color: #475569;"><i class="fa-regular fa-envelope"></i></span>
                    <input
                      type="email"
                      id="email"
                      name="email"
                      class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                      placeholder="nama@email.com"
                      value="<?= e($old['email']) ?>"
                      required
                    >
                    <?php if (isset($errors['email'])): ?>
                      <div class="invalid-feedback"><?= e($errors['email']) ?></div>
                    <?php endif; ?>
                  </div>
                </div>

                <div class="row g-3 mb-4">
                  <div class="col-sm-6">
                    <label for="password" class="form-label small fw-semibold" style="color: #111827;">Password</label>
                    <input
                      type="password"
                      id="password"
                      name="password"
                      class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                      placeholder="Minimal 6 karakter"
                      required
                    >
                    <?php if (isset($errors['password'])): ?>
                      <div class="invalid-feedback"><?= e($errors['password']) ?></div>
                    <?php endif; ?>
                  </div>

                  <div class="col-sm-6">
                    <label for="password_confirmation" class="form-label small fw-semibold" style="color: #111827;">Konfirmasi Password</label>
                    <input
                      type="password"
                      id="password_confirmation"
                      name="password_confirmation"
                      class="form-control <?= isset($errors['password_confirmation']) ? 'is-invalid' : '' ?>"
                      placeholder="Ulangi password"
                      required
                    >
                    <?php if (isset($errors['password_confirmation'])): ?>
                      <div class="invalid-feedback"><?= e($errors['password_confirmation']) ?></div>
                    <?php endif; ?>
                  </div>
                </div>

                <button type="submit" class="btn w-100 py-2 fw-semibold" style="background-color: #111827; color: #ffffff; border: none; border-radius: 8px;">
                  <i class="fa-solid fa-user-plus me-1"></i> Daftar Akun Masyarakat
                </button>
              </form>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
</body>
</html>