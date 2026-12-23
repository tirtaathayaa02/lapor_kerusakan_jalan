<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/csrf.php';
require_once dirname(__DIR__) . '/includes/validator.php';
require_once dirname(__DIR__) . '/includes/upload.php';

requireRole('masyarakat');

$errors = [];
$old = [
    'title'        => '',
    'category'     => '',
    'description'  => '',
    'latitude'     => '',
    'longitude'    => '',
    'address_text' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        setFlash('danger', 'Sesi formulir tidak valid (CSRF token salah). Silakan coba lagi.');
        header('Location: ' . BASE_URL . '/masyarakat/buat-laporan.php');
        exit;
    }

    $old = [
        'title'        => sanitizeText($_POST['title'] ?? ''),
        'category'     => trim((string) ($_POST['category'] ?? '')),
        'description'  => trim((string) ($_POST['description'] ?? '')),
        'latitude'     => trim((string) ($_POST['latitude'] ?? '')),
        'longitude'    => trim((string) ($_POST['longitude'] ?? '')),
        'address_text' => sanitizeText($_POST['address_text'] ?? ''),
    ];

    $validation = validateReportInput($_POST);
    $uploadResult = handleReportPhotoUpload($_FILES['photo'] ?? []);

    if (!$validation['valid']) {
        $errors = $validation['errors'];
    }

    if (!$uploadResult['success']) {
        $errors['photo'] = $uploadResult['message'];
    }

    if (empty($errors)) {
        $pdo = getDBConnection();
        $clean = $validation['data'];
        $photoPath = $uploadResult['file_path'];
        $userId = (int) currentUser()['id'];

        try {
            $pdo->beginTransaction();

            $insertReport = $pdo->prepare("
                INSERT INTO reports (
                    user_id, title, category, description, photo_path,
                    latitude, longitude, address_text, status
                ) VALUES (
                    :user_id, :title, :category, :description, :photo_path,
                    :latitude, :longitude, :address_text, 'Menunggu Verifikasi'
                )
            ");
            $insertReport->execute([
                'user_id'      => $userId,
                'title'        => $clean['title'],
                'category'     => $clean['category'],
                'description'  => $clean['description'],
                'photo_path'   => $photoPath,
                'latitude'     => $clean['latitude'],
                'longitude'    => $clean['longitude'],
                'address_text' => $clean['address_text'],
            ]);

            $reportId = (int) $pdo->lastInsertId();

            $insertHistory = $pdo->prepare("
                INSERT INTO report_status_history (report_id, changed_by, old_status, new_status, note)
                VALUES (:report_id, :changed_by, NULL, 'Menunggu Verifikasi', 'Laporan dikirim oleh masyarakat.')
            ");
            $insertHistory->execute([
                'report_id'  => $reportId,
                'changed_by' => $userId,
            ]);

            $pdo->commit();

            setFlash('success', 'Laporan kerusakan jalan berhasil dikirim dan sedang menunggu verifikasi admin.');
            header('Location: ' . BASE_URL . '/masyarakat/laporan-saya.php');
            exit;
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            $absFile = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photoPath);
            if (is_file($absFile)) {
                @unlink($absFile);
            }
            error_log('Create Report Error: ' . $e->getMessage());
            setFlash('danger', 'Gagal menyimpan laporan ke database. Silakan coba lagi.');
        }
    }
}

$pageTitle = 'Buat Laporan Kerusakan';
$bodyClass = 'has-mobile-nav';

require_once dirname(__DIR__) . '/includes/layout_head.php';
require_once dirname(__DIR__) . '/includes/navbar.php';
?>

<section class="py-4 py-lg-5">
  <div class="container">
    <div class="row justify-content-center">
      <div class="col-lg-9">
        <div class="d-flex justify-content-between align-items-center mb-4">
          <div>
            <h3 class="fw-bold mb-1">Buat Laporan Kerusakan Jalan</h3>
            <p class="text-muted small mb-0">Lengkapi data kondisi jalan, foto bukti (JPG/PNG maks 5 MB), dan titik lokasi GPS.</p>
          </div>
          <a href="<?= e(BASE_URL) ?>/masyarakat/dashboard.php" class="btn btn-outline-secondary btn-sm rounded-3">
            <i class="fa-solid fa-arrow-left me-1"></i> Kembali
          </a>
        </div>

        <div class="lj-card p-4 p-sm-5">
          <form method="POST" action="<?= e(BASE_URL) ?>/masyarakat/buat-laporan.php" enctype="multipart/form-data" id="reportForm" novalidate>
            <?= csrfField() ?>

            <div class="mb-3">
              <label for="title" class="form-label fw-semibold">Judul Laporan <span class="text-danger">*</span></label>
              <input
                type="text"
                id="title"
                name="title"
                class="form-control <?= isset($errors['title']) ? 'is-invalid' : '' ?>"
                placeholder="Contoh: Jalan berlubang dalam di depan sekolah"
                value="<?= e($old['title']) ?>"
                required
              >
              <?php if (isset($errors['title'])): ?>
                <div class="invalid-feedback"><?= e($errors['title']) ?></div>
              <?php endif; ?>
            </div>

            <div class="row g-3 mb-3">
              <div class="col-md-6">
                <label for="category" class="form-label fw-semibold">Kategori Kerusakan <span class="text-danger">*</span></label>
                <select
                  id="category"
                  name="category"
                  class="form-select <?= isset($errors['category']) ? 'is-invalid' : '' ?>"
                  required
                >
                  <option value="">-- Pilih Kategori --</option>
                  <?php foreach (REPORT_CATEGORIES as $cat): ?>
                    <option value="<?= e($cat) ?>" <?= $old['category'] === $cat ? 'selected' : '' ?>>
                      <?= e($cat) ?>
                    </option>
                  <?php endforeach; ?>
                </select>
                <?php if (isset($errors['category'])): ?>
                  <div class="invalid-feedback"><?= e($errors['category']) ?></div>
                <?php endif; ?>
              </div>

              <div class="col-md-6">
                <label for="photo" class="form-label fw-semibold">Foto Kerusakan <span class="text-danger">*</span></label>
                <input
                  type="file"
                  id="photo"
                  name="photo"
                  accept="image/jpeg,image/png,.jpg,.jpeg,.png"
                  class="form-control <?= isset($errors['photo']) ? 'is-invalid' : '' ?>"
                  required
                >
                <div class="form-text">Format JPG, JPEG, atau PNG. Ukuran maksimal 5 MB.</div>
                <?php if (isset($errors['photo'])): ?>
                  <div class="invalid-feedback"><?= e($errors['photo']) ?></div>
                <?php endif; ?>
              </div>
            </div>

            <div class="mb-3 d-none" id="photoPreviewWrapper">
              <label class="form-label small fw-semibold text-muted">Pratinjau Foto</label>
              <div>
                <img id="photoPreviewImg" src="" alt="Pratinjau Foto" class="rounded-3 border object-fit-cover" style="max-height:220px;">
              </div>
            </div>

            <div class="mb-4">
              <label for="description" class="form-label fw-semibold">Deskripsi Kerusakan <span class="text-danger">*</span></label>
              <textarea
                id="description"
                name="description"
                rows="4"
                class="form-control <?= isset($errors['description']) ? 'is-invalid' : '' ?>"
                placeholder="Jelaskan perkiraan ukuran kerusakan, dampak lalu lintas, atau kondisi sekitar..."
                required
              ><?= e($old['description']) ?></textarea>
              <?php if (isset($errors['description'])): ?>
                <div class="invalid-feedback"><?= e($errors['description']) ?></div>
              <?php endif; ?>
            </div>

            <div class="p-3 p-sm-4 rounded-4 bg-light border mb-4">
              <div class="d-flex flex-column flex-sm-row justify-content-between align-items-sm-center gap-2 mb-3">
                <div>
                  <h6 class="fw-bold mb-0"><i class="fa-solid fa-location-crosshairs text-primary me-1"></i> Lokasi GPS &amp; Alamat</h6>
                  <small class="text-muted">Gunakan GPS perangkat atau isi koordinat dan alamat secara manual.</small>
                </div>
                <button type="button" class="btn btn-navy btn-sm" id="btnGetGps">
                  <i class="fa-solid fa-crosshairs me-1"></i> Ambil Lokasi GPS
                </button>
              </div>

              <div id="gpsStatusAlert" class="alert alert-info py-2 px-3 small d-none mb-3"></div>

              <div class="row g-3 mb-3">
                <div class="col-sm-6">
                  <label for="latitude" class="form-label small fw-semibold">Latitude <span class="text-danger">*</span></label>
                  <input
                    type="text"
                    id="latitude"
                    name="latitude"
                    class="form-control <?= isset($errors['latitude']) ? 'is-invalid' : '' ?>"
                    placeholder="Contoh: 5.554630"
                    value="<?= e($old['latitude']) ?>"
                    required
                  >
                  <?php if (isset($errors['latitude'])): ?>
                    <div class="invalid-feedback"><?= e($errors['latitude']) ?></div>
                  <?php endif; ?>
                </div>

                <div class="col-sm-6">
                  <label for="longitude" class="form-label small fw-semibold">Longitude <span class="text-danger">*</span></label>
                  <input
                    type="text"
                    id="longitude"
                    name="longitude"
                    class="form-control <?= isset($errors['longitude']) ? 'is-invalid' : '' ?>"
                    placeholder="Contoh: 95.317150"
                    value="<?= e($old['longitude']) ?>"
                    required
                  >
                  <?php if (isset($errors['longitude'])): ?>
                    <div class="invalid-feedback"><?= e($errors['longitude']) ?></div>
                  <?php endif; ?>
                </div>
              </div>

              <div>
                <label for="address_text" class="form-label small fw-semibold">Alamat / Nama Lokasi <span class="text-danger">*</span></label>
                <input
                  type="text"
                  id="address_text"
                  name="address_text"
                  class="form-control <?= isset($errors['address_text']) ? 'is-invalid' : '' ?>"
                  placeholder="Nama jalan, kelurahan/kecamatan, atau patokan lokasi"
                  value="<?= e($old['address_text']) ?>"
                  required
                >
                <?php if (isset($errors['address_text'])): ?>
                  <div class="invalid-feedback"><?= e($errors['address_text']) ?></div>
                <?php endif; ?>
              </div>
            </div>

            <div class="d-grid d-sm-flex justify-content-end gap-2">
              <button type="submit" class="btn btn-sky btn-lg px-4" id="btnSubmitReport">
                <i class="fa-solid fa-paper-plane me-1"></i> Kirim Laporan
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
</section>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/app.js"></script>
<script src="<?= e(BASE_URL) ?>/assets/js/report-form.js"></script>
</body>
</html>