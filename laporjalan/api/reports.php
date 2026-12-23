<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/response.php';
require_once dirname(__DIR__) . '/includes/validator.php';
require_once dirname(__DIR__) . '/includes/upload.php';

$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
$pdo = getDBConnection();

if ($method === 'GET') {
    if (!isLoggedIn()) {
        jsonResponse(401, false, 'Autentikasi diperlukan untuk mengambil data laporan.');
    }

    $user = currentUser();
    $reportId = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
    $statusFilter = trim((string) ($_GET['status'] ?? ''));
    $categoryFilter = trim((string) ($_GET['category'] ?? ''));

    try {
        if ($reportId && $reportId > 0) {
            $stmt = $pdo->prepare("
                SELECT r.*, u.name AS reporter_name
                FROM reports r
                JOIN users u ON r.user_id = u.id
                WHERE r.id = :id
                LIMIT 1
            ");
            $stmt->execute(['id' => $reportId]);
            $report = $stmt->fetch();

            if (!$report) {
                jsonResponse(404, false, 'Laporan tidak ditemukan.');
            }

            if ($user['role'] !== 'admin' && (int) $report['user_id'] !== (int) $user['id']) {
                jsonResponse(403, false, 'Anda tidak berhak melihat laporan milik pengguna lain.');
            }

            $histStmt = $pdo->prepare("
                SELECT h.id, h.old_status, h.new_status, h.note, h.created_at, u.name AS changed_by_name
                FROM report_status_history h
                LEFT JOIN users u ON h.changed_by = u.id
                WHERE h.report_id = :report_id
                ORDER BY h.created_at ASC
            ");
            $histStmt->execute(['report_id' => $reportId]);
            $report['history'] = $histStmt->fetchAll();

            jsonResponse(200, true, 'Detail laporan berhasil diambil.', ['report' => $report]);
        }

        $sql = "
            SELECT r.id, r.user_id, r.title, r.category, r.description, r.photo_path,
                   r.latitude, r.longitude, r.address_text, r.status, r.admin_note,
                   r.created_at, r.updated_at, u.name AS reporter_name
            FROM reports r
            JOIN users u ON r.user_id = u.id
            WHERE 1=1
        ";
        $params = [];

        if ($user['role'] !== 'admin') {
            $sql .= " AND r.user_id = :user_id";
            $params['user_id'] = (int) $user['id'];
        }

        if ($statusFilter !== '' && in_array($statusFilter, REPORT_STATUSES, true)) {
            $sql .= " AND r.status = :status";
            $params['status'] = $statusFilter;
        }

        if ($categoryFilter !== '' && in_array($categoryFilter, REPORT_CATEGORIES, true)) {
            $sql .= " AND r.category = :category";
            $params['category'] = $categoryFilter;
        }

        $sql .= " ORDER BY r.created_at DESC";

        $stmt = $pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll();

        jsonResponse(200, true, 'Daftar laporan berhasil diambil.', [
            'count'   => count($rows),
            'reports' => $rows,
        ]);
    } catch (PDOException $e) {
        error_log('API GET Reports Error: ' . $e->getMessage());
        jsonResponse(500, false, 'Gagal mengambil data laporan.');
    }
}

if ($method === 'POST') {
    if (!isLoggedIn()) {
        jsonResponse(401, false, 'Silakan login terlebih dahulu untuk mengirim laporan.');
    }

    $user = currentUser();
    if (!in_array($user['role'], ['masyarakat', 'admin'], true)) {
        jsonResponse(403, false, 'Role akun tidak diizinkan membuat laporan.');
    }

    $input = !empty($_POST) ? $_POST : getJsonInput();
    $validation = validateReportInput($input);
    $errors = $validation['valid'] ? [] : $validation['errors'];

    $photoPath = '';
    if (!empty($_FILES['photo'])) {
        $upload = handleReportPhotoUpload($_FILES['photo']);
        if (!$upload['success']) {
            $errors['photo'] = $upload['message'];
        } else {
            $photoPath = $upload['file_path'];
        }
    } else {
        $errors['photo'] = 'Foto kerusakan jalan wajib diunggah (multipart/form-data field "photo").';
    }

    if (!empty($errors)) {
        if ($photoPath !== '') {
            $abs = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photoPath);
            if (is_file($abs)) {
                @unlink($abs);
            }
        }
        jsonResponse(400, false, 'Validasi laporan gagal.', [], $errors);
    }

    $clean = $validation['data'];
    $userId = (int) $user['id'];

    try {
        $pdo->beginTransaction();

        $ins = $pdo->prepare("
            INSERT INTO reports (
                user_id, title, category, description, photo_path,
                latitude, longitude, address_text, status
            ) VALUES (
                :user_id, :title, :category, :description, :photo_path,
                :latitude, :longitude, :address_text, 'Menunggu Verifikasi'
            )
        ");
        $ins->execute([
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

        $hist = $pdo->prepare("
            INSERT INTO report_status_history (report_id, changed_by, old_status, new_status, note)
            VALUES (:report_id, :changed_by, NULL, 'Menunggu Verifikasi', 'Laporan dibuat melalui REST API.')
        ");
        $hist->execute([
            'report_id'  => $reportId,
            'changed_by' => $userId,
        ]);

        $pdo->commit();

        jsonResponse(201, true, 'Laporan berhasil ditambahkan.', [
            'id'          => $reportId,
            'photo_path'  => $photoPath,
            'status'      => 'Menunggu Verifikasi',
        ]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        $abs = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photoPath);
        if (is_file($abs)) {
            @unlink($abs);
        }
        error_log('API POST Reports Error: ' . $e->getMessage());
        jsonResponse(500, false, 'Gagal menyimpan laporan ke database.');
    }
}

if ($method === 'PUT') {
    if (!isLoggedIn()) {
        jsonResponse(401, false, 'Autentikasi diperlukan.');
    }
    if (!hasRole('admin')) {
        jsonResponse(403, false, 'Akses ditolak. Hanya admin yang dapat mengubah status laporan.');
    }

    $input = getJsonInput();
    if (empty($input) && !empty($_POST)) {
        $input = $_POST;
    }

    $reportId = filter_var($input['id'] ?? null, FILTER_VALIDATE_INT);
    $newStatus = trim((string) ($input['status'] ?? ''));
    $note = trim((string) ($input['admin_note'] ?? ($input['note'] ?? '')));

    $errors = [];
    if (!$reportId || $reportId <= 0) {
        $errors['id'] = 'ID laporan wajib diisi dan berupa angka valid.';
    }
    if (!in_array($newStatus, REPORT_STATUSES, true)) {
        $errors['status'] = 'Status laporan tidak valid.';
    }
    if (!empty($errors)) {
        jsonResponse(400, false, 'Input pembaruan status tidak valid.', [], $errors);
    }

    $adminId = (int) currentUser()['id'];

    try {
        $find = $pdo->prepare('SELECT id, status FROM reports WHERE id = :id LIMIT 1');
        $find->execute(['id' => $reportId]);
        $existing = $find->fetch();

        if (!$existing) {
            jsonResponse(404, false, 'Laporan tidak ditemukan.');
        }

        $oldStatus = (string) $existing['status'];
        $pdo->beginTransaction();

        $upd = $pdo->prepare('
            UPDATE reports
            SET status = :status, admin_note = :admin_note, verified_by = :verified_by
            WHERE id = :id
        ');
        $upd->execute([
            'status'      => $newStatus,
            'admin_note'  => $note !== '' ? $note : null,
            'verified_by' => $adminId,
            'id'          => $reportId,
        ]);

        $hist = $pdo->prepare('
            INSERT INTO report_status_history (report_id, changed_by, old_status, new_status, note)
            VALUES (:report_id, :changed_by, :old_status, :new_status, :note)
        ');
        $hist->execute([
            'report_id'  => $reportId,
            'changed_by' => $adminId,
            'old_status' => $oldStatus,
            'new_status' => $newStatus,
            'note'       => $note !== '' ? $note : "Status diperbarui menjadi {$newStatus}.",
        ]);

        $pdo->commit();

        jsonResponse(200, true, 'Status laporan berhasil diperbarui.', [
            'id'         => $reportId,
            'old_status' => $oldStatus,
            'status'     => $newStatus,
            'admin_note' => $note !== '' ? $note : null,
        ]);
    } catch (PDOException $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        error_log('API PUT Reports Error: ' . $e->getMessage());
        jsonResponse(500, false, 'Gagal memperbarui status laporan.');
    }
}

if ($method === 'DELETE') {
    if (!isLoggedIn()) {
        jsonResponse(401, false, 'Autentikasi diperlukan.');
    }
    if (!hasRole('admin')) {
        jsonResponse(403, false, 'Akses ditolak. Hanya admin yang dapat menghapus laporan.');
    }

    $input = getJsonInput();
    $reportId = filter_var($_GET['id'] ?? ($input['id'] ?? null), FILTER_VALIDATE_INT);

    if (!$reportId || $reportId <= 0) {
        jsonResponse(400, false, 'ID laporan wajib disertakan.');
    }

    try {
        $stmt = $pdo->prepare('SELECT photo_path FROM reports WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $reportId]);
        $row = $stmt->fetch();

        if (!$row) {
            jsonResponse(404, false, 'Laporan tidak ditemukan.');
        }

        $del = $pdo->prepare('DELETE FROM reports WHERE id = :id');
        $del->execute(['id' => $reportId]);

        $photoRel = (string) ($row['photo_path'] ?? '');
        if (str_starts_with($photoRel, 'uploads/reports/')) {
            $abs = ROOT_PATH . DIRECTORY_SEPARATOR . str_replace('/', DIRECTORY_SEPARATOR, $photoRel);
            if (is_file($abs)) {
                @unlink($abs);
            }
        }

        jsonResponse(200, true, 'Laporan berhasil dihapus.', ['id' => $reportId]);
    } catch (PDOException $e) {
        error_log('API DELETE Reports Error: ' . $e->getMessage());
        jsonResponse(500, false, 'Gagal menghapus laporan.');
    }
}

jsonResponse(405, false, 'Metode HTTP tidak didukung.');