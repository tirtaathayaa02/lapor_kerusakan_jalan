<?php
declare(strict_types=1);

$currentScript = basename($_SERVER['SCRIPT_NAME'] ?? '');
$adminUser = currentUser();
$flash = getFlash();
?>
<div class="sidebar-backdrop" id="adminSidebarBackdrop"></div>

<aside class="admin-sidebar" id="adminSidebar">
  <div class="p-4 border-bottom border-white border-opacity-10">
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="text-decoration-none text-white d-flex align-items-center gap-2">
      <span class="lj-brand-badge"><i class="fa-solid fa-road"></i></span>
      <div>
        <div class="fw-bold brand-font">Lapor<span style="color:#38bdf8;">Jalan</span></div>
        <small class="text-info">Admin Panel</small>
      </div>
    </a>
  </div>

  <div class="py-3 flex-grow-1">
    <a href="<?= e(BASE_URL) ?>/admin/dashboard.php" class="sidebar-link <?= $currentScript === 'dashboard.php' ? 'active' : '' ?>">
      <i class="fa-solid fa-chart-pie fa-fw"></i> <span>Dashboard Statistik</span>
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/kelola-laporan.php" class="sidebar-link <?= $currentScript === 'kelola-laporan.php' ? 'active' : '' ?>">
      <i class="fa-solid fa-clipboard-check fa-fw"></i> <span>Kelola Laporan</span>
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/riwayat-status.php" class="sidebar-link <?= $currentScript === 'riwayat-status.php' ? 'active' : '' ?>">
      <i class="fa-solid fa-clock-rotate-left fa-fw"></i> <span>Riwayat Status</span>
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/kelola-pengguna.php" class="sidebar-link <?= $currentScript === 'kelola-pengguna.php' ? 'active' : '' ?>">
      <i class="fa-solid fa-users-gear fa-fw"></i> <span>Kelola Pengguna</span>
    </a>
    <a href="<?= e(BASE_URL) ?>/admin/ekspor-laporan.php" class="sidebar-link">
      <i class="fa-solid fa-file-csv fa-fw"></i> <span>Ekspor CSV</span>
    </a>
    <a href="<?= e(BASE_URL) ?>/masyarakat/peta.php" class="sidebar-link">
      <i class="fa-solid fa-map-location-dot fa-fw"></i> <span>Peta Persebaran</span>
    </a>
    <a href="<?= e(BASE_URL) ?>/index.php" class="sidebar-link">
      <i class="fa-solid fa-globe fa-fw"></i> <span>Halaman Utama</span>
    </a>
  </div>

  <div class="p-3 border-top border-white border-opacity-10">
    <div class="small text-white-50 mb-2 text-truncate"><?= e($adminUser['name'] ?? 'Admin') ?></div>
    <a href="<?= e(BASE_URL) ?>/auth/logout.php" class="btn btn-outline-danger btn-sm w-100 rounded-3">Keluar</a>
  </div>
</aside>

<div class="admin-main">
  <header class="admin-topbar d-flex align-items-center justify-content-between">
    <div class="d-flex align-items-center gap-3">
      <button class="btn btn-light border d-lg-none" id="btnToggleAdminSidebar" type="button">
        <i class="fa-solid fa-bars"></i>
      </button>
      <h5 class="mb-0 fw-bold"><?= e($pageTitle ?? 'Dashboard Admin') ?></h5>
    </div>
    <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2">Admin Aktif</span>
  </header>
  <main class="p-3 p-lg-4 flex-grow-1">
    <?php if ($flash): ?>
      <div class="alert alert-<?= e($flash['type']) ?> alert-dismissible fade show rounded-3" role="alert">
        <?= e($flash['message']) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
      </div>
    <?php endif; ?>