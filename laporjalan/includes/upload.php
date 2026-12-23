<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

function handleReportPhotoUpload(array $file): array
{
    if (!isset($file['error']) || is_array($file['error'])) {
        return ['success' => false, 'message' => 'Parameter unggahan foto tidak valid.'];
    }

    switch ($file['error']) {
        case UPLOAD_ERR_OK:
            break;
        case UPLOAD_ERR_NO_FILE:
            return ['success' => false, 'message' => 'Foto kerusakan jalan wajib diunggah.'];
        case UPLOAD_ERR_INI_SIZE:
        case UPLOAD_ERR_FORM_SIZE:
            return ['success' => false, 'message' => 'Ukuran foto melebihi batas maksimal 5 MB.'];
        default:
            return ['success' => false, 'message' => 'Terjadi kesalahan saat mengunggah foto.'];
    }

    if ($file['size'] > MAX_UPLOAD_SIZE) {
        return ['success' => false, 'message' => 'Ukuran foto maksimal 5 MB.'];
    }

    $finfo = new finfo(FILEINFO_MIME_TYPE);
    $mimeType = $finfo->file($file['tmp_name']);

    if (!array_key_exists($mimeType, ALLOWED_MIME_TYPES)) {
        return ['success' => false, 'message' => 'Format foto harus JPG, JPEG, atau PNG yang valid.'];
    }

    if (@getimagesize($file['tmp_name']) === false) {
        return ['success' => false, 'message' => 'File rusak atau bukan gambar yang sah.'];
    }

    if (!is_dir(UPLOAD_DIR_ABS)) {
        mkdir(UPLOAD_DIR_ABS, 0755, true);
    }

    $ext = ALLOWED_MIME_TYPES[$mimeType];
    $safeFilename = 'rpt_' . date('Ymd_His') . '_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $destination = UPLOAD_DIR_ABS . $safeFilename;

    if (!move_uploaded_file($file['tmp_name'], $destination)) {
        return ['success' => false, 'message' => 'Gagal menyimpan file foto ke server.'];
    }

    return [
        'success'   => true,
        'file_path' => UPLOAD_DIR_REL . $safeFilename,
    ];
}