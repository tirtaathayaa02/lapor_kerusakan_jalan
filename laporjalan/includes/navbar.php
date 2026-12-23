<?php
declare(strict_types=1);

$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$user = currentUser();
$flash = getFlash();
?>
<nav class="navbar navbar-expand-lg navbar-dark lj-navbar sticky-top">
  <div class="container">
    <a class="navbar-brand d-flex align-items-center gap-2 fw-bold" href="<?= e(BASE_URL) ?>/index.php">
      <span class="lj-brand-badge"><i class="fa-solid fa-road"></i></span>
      <span class="brand-font">Lapor<span style="color:#38bdf8;">Jalan</span></span>
    </a>

    <button class="navbar-toggler border-0" type="button" data-bs-toggle="collapse" data-bs-target="#ljTopNavbar">
      <span class="navbar-toggler-icon"></span>
    </button>

    <div class="collapse navbar-collapse" id="ljTopNavbar">
      <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3 gap-1">
        <li class="nav-item">
          <a class="nav-link <?= $currentScript === 'index.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/index.php">Beranda</a>
        </li>
        <li class="nav-item">
          <a class="nav-link <?= $currentScript === 'peta.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/masyarakat/peta.php">Peta Kerusakan</a>
        </li>
        <?php if ($user && $user['role'] === 'masyarakat'): ?>
          <li class="nav-item">
            <a class="nav-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/masyarakat/dashboard.php">Dashboard</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?= $currentScript === 'laporan-saya.php' ? 'active' : '' ?>" href="<?= e(BASE_URL) ?>/masyarakat/laporan-saya.php">Laporan Saya</a>
          </li>
        <?php elseif ($user && $user['role'] === 'admin'): ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= e(BASE_URL) ?>/admin/dashboard.php">Panel Admin</a>
          </li>
        <?php endif; ?>
      </ul>

      <div class="d-flex align-items-center gap-2">
        <?php if ($user): ?>
          <?php if ($user['role'] === 'masyarakat'): ?>
            <a href="<?= e(BASE_URL) ?>/masyarakat/buat-laporan.php" class="btn btn-sky btn-sm d-none d-lg-inline-flex">
              <i class="fa-solid fa-plus me-1"></i> Buat Laporan
            </a>
          <?php endif; ?>
          <span class="text-white-50 small d-none d-md-inline"><?= e($user['name']) ?></span>
          <a href="<?= e(BASE_URL) ?>/auth/logout.php" class="btn btn-outline-light btn-sm rounded-3">Keluar</a>
        <?php else: ?>
          <a href="<?= e(BASE_URL) ?>/auth/login.php" class="btn btn-outline-light btn-sm px-3 rounded-3">Masuk</a>
          <a href="<?= e(BASE_URL) ?>/auth/register.php" class="btn btn-sky btn-sm px-3">Daftar Akun</a>
        <?php endif; ?>
      </div>
    </div>
  </div>
</nav>

<?php if ($user && $user['role'] === 'masyarakat'): ?>
<nav class="mobile-bottom-nav" aria-label="Navigasi Mobile">
  <a href="<?= e(BASE_URL) ?>/masyarakat/dashboard.php" class="mobile-nav-item <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
    <i class="fa-solid fa-house"></i>
    <span>Home</span>
  </a>
  <a href="<?= e(BASE_URL) ?>/masyarakat/peta.php" class="mobile-nav-item <?= $currentScript === 'peta.php' ? 'active' : '' ?>">
    <i class="fa-solid fa-map-location-dot"></i>
    <span>Peta</span>
  </a>
  <a href="<?= e(BASE_URL) ?>/masyarakat/buat-laporan.php" class="mobile-nav-item">
    <span class="mobile-nav-fab"><i class="fa-solid fa-camera fs-5"></i></span>
    <span class="text-primary fw-bold">Lapor</span>
  </a>
  <a href="<?= e(BASE_URL) ?>/masyarakat/laporan-saya.php" class="mobile-nav-item <?= $currentScript === 'laporan-saya.php' ? 'active' : '' ?>">
    <i class="fa-solid fa-list-check"></i>
    <span>Riwayat</span>
  </a>
  <a href="<?= e(BASE_URL) ?>/auth/logout.php" class="mobile-nav-item text-danger">
    <i class="fa-solid fa-right-from-bracket"></i>
    <span>Keluar</span>
  </a>
</nav>
<?php endif; ?>

<?php if ($flash): ?>
<div class="container mt-3">
  <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show rounded-3" role="alert">
    <?= e($flash['message']) ?>
    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
  </div>
</div>
<?php endif; ?>