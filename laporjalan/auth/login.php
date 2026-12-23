<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/csrf.php';

if (isLoggedIn()) {
    $dest = hasRole('admin')
        ? BASE_URL . '/admin/dashboard.php'
        : BASE_URL . '/masyarakat/dashboard.php';
    header('Location: ' . $dest);
    exit;
}

$errors = [];
$oldEmail = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Sesi formulir tidak valid (CSRF token salah). Silakan muat ulang halaman.');
        header('Location: ' . BASE_URL . '/auth/login.php');
        exit;
    }

    $email = strtolower(trim((string) ($_POST['email'] ?? '')));
    $password = (string) ($_POST['password'] ?? '');
    $oldEmail = $email;

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors['email'] = 'Masukkan alamat email yang valid.';
    }
    if ($password === '') {
        $errors['password'] = 'Password wajib diisi.';
    }

    if (empty($errors)) {
        $pdo = getDBConnection();

        try {
            $stmt = $pdo->prepare('
                SELECT id, name, email, password, role, is_active
                FROM users
                WHERE email = :email
                LIMIT 1
            ');
            $stmt->execute(['email' => $email]);
            $userRow = $stmt->fetch();

            if (!$userRow || !password_verify($password, $userRow['password'])) {
                setFlash('danger', 'Email atau password salah.');
            } elseif ((int) $userRow['is_active'] !== 1) {
                setFlash('warning', 'Akun Anda sedang dinonaktifkan. Hubungi administrator.');
            } else {
                session_regenerate_id(true);
                $_SESSION['user'] = [
                    'id'    => (int) $userRow['id'],
                    'name'  => $userRow['name'],
                    'email' => $userRow['email'],
                    'role'  => $userRow['role'],
                ];

                setFlash('success', 'Selamat datang kembali, ' . $userRow['name'] . '!');
                $redirectUrl = ($userRow['role'] === 'admin')
                    ? BASE_URL . '/admin/dashboard.php'
                    : BASE_URL . '/masyarakat/dashboard.php';
                header('Location: ' . $redirectUrl);
                exit;
            }
        } catch (PDOException $e) {
            error_log('Login Error: ' . $e->getMessage());
            setFlash('danger', 'Terjadi kesalahan sistem saat proses login.');
        }
    }
}

$pageTitle = 'Masuk Akun';
require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<section class="py-4 py-lg-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-md-8 col-lg-5">
        <div class="lj-card p-4 p-sm-5 bg-white">
          <div class="text-center mb-4">
            <span class="lj-brand-badge mb-3" style="width:48px;height:48px;font-size:1.3rem;">
              <i class="fa-solid fa-road"></i>
            </span>
            <h4 class="fw-bold mb-1">Masuk ke LaporJalan</h4>
            <p class="text-muted small mb-0">Gunakan akun masyarakat atau petugas admin</p>
          </div>

          <form method="POST" action="<?= e(BASE_URL) ?>/auth/login.php" novalidate>
            <?= csrfField() ?>

            <div class="mb-3">
              <label for="email" class="form-label fw-semibold small">Email</label>
              <input
                type="email"
                id="email"
                name="email"
                class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
                placeholder="nama@email.com"
                value="<?= e($oldEmail) ?>"
                required
                autofocus
              >
              <?php if (isset($errors['email'])): ?>
                <div class="invalid-feedback"><?= e($errors['email']) ?></div>
              <?php endif; ?>
            </div>

            <div class="mb-4">
              <label for="password" class="form-label fw-semibold small">Password</label>
              <input
                type="password"
                id="password"
                name="password"
                class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                placeholder="Masukkan password"
                required
              >
              <?php if (isset($errors['password'])): ?>
                <div class="invalid-feedback"><?= e($errors['password']) ?></div>
              <?php endif; ?>
            </div>

            <button type="submit" class="btn btn-navy w-100 py-2 mb-3">
              <i class="fa-solid fa-right-to-bracket me-1"></i> Masuk Sekarang
            </button>
          </form>

          <div class="text-center small text-muted mb-3">
            Belum punya akun masyarakat?
            <a href="<?= e(BASE_URL) ?>/auth/register.php" class="fw-semibold text-primary text-decoration-none">Daftar di sini</a>
          </div>

          <div class="p-3 rounded-3 bg-light border small text-muted">
            <div class="fw-semibold text-dark mb-1"><i class="fa-solid fa-key text-primary me-1"></i> Akun Uji Coba (Seed SQL)</div>
            <div>Admin: <code>admin@laporjalan.id</code> / <code>password</code></div>
            <div>Warga: <code>rizky@warga.id</code> / <code>password</code></div>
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