<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/app.php';

function sanitizeText(?string $value): string
{
    return trim(preg_replace('/\s+/', ' ', (string) $value));
}

function validateRegistrationInput(array $input): array
{
    $errors = [];
    $name = sanitizeText($input['name'] ?? '');
    $email = trim((string) ($input['email'] ?? ''));
    $password = (string) ($input['password'] ?? '');
    $confirm = (string) ($input['password_confirmation'] ?? '');

    if (mb_strlen($name) < 3 || mb_strlen($name) > 100) {
        $errors['name'] = 'Nama lengkap wajib diisi antara 3 hingga 100 karakter.';
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 150) {
        $errors['email'] = 'Format alamat email tidak valid.';
    }

    if (strlen($password) < 6) {
        $errors['password'] = 'Password minimal 6 karakter.';
    }

    if ($password !== $confirm) {
        $errors['password_confirmation'] = 'Konfirmasi password tidak cocok.';
    }

    return [
        'valid'  => empty($errors),
        'errors' => $errors,
        'data'   => [
            'name'     => $name,
            'email'    => strtolower($email),
            'password' => $password,
        ],
    ];
}

function validateReportInput(array $input): array
{
    $errors = [];
    $title = sanitizeText($input['title'] ?? '');
    $category = trim((string) ($input['category'] ?? ''));
    $description = trim((string) ($input['description'] ?? ''));
    $addressText = sanitizeText($input['address_text'] ?? '');
    $lat = $input['latitude'] ?? '';
    $lng = $input['longitude'] ?? '';

    if (mb_strlen($title) < 5 || mb_strlen($title) > 150) {
        $errors['title'] = 'Judul laporan harus diisi antara 5 hingga 150 karakter.';
    }

    if (!in_array($category, REPORT_CATEGORIES, true)) {
        $errors['category'] = 'Pilih kategori kerusakan jalan yang valid.';
    }

    if (mb_strlen($description) < 10) {
        $errors['description'] = 'Deskripsi kerusakan minimal 10 karakter.';
    }

    if (!is_numeric($lat) || (float) $lat < -90 || (float) $lat > 90) {
        $errors['latitude'] = 'Koordinat latitude tidak valid.';
    }

    if (!is_numeric($lng) || (float) $lng < -180 || (float) $lng > 180) {
        $errors['longitude'] = 'Koordinat longitude tidak valid.';
    }

    if (mb_strlen($addressText) < 5 || mb_strlen($addressText) > 255) {
        $errors['address_text'] = 'Alamat atau nama lokasi wajib diisi (minimal 5 karakter).';
    }

    return [
        'valid'  => empty($errors),
        'errors' => $errors,
        'data'   => [
            'title'        => $title,
            'category'     => $category,
            'description'  => $description,
            'latitude'     => (float) $lat,
            'longitude'    => (float) $lng,
            'address_text' => $addressText,
        ],
    ];
}