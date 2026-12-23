<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/response.php';
require_once dirname(__DIR__) . '/includes/validator.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, false, 'Metode HTTP tidak diizinkan. Gunakan POST.');
}

$input = !empty($_POST) ? $_POST : getJsonInput();
$validation = validateRegistrationInput($input);

if (!$validation['valid']) {
    jsonResponse(400, false, 'Validasi data registrasi gagal.', [], $validation['errors']);
}

$pdo = getDBConnection();
$clean = $validation['data'];

try {
    $check = $pdo->prepare('SELECT id FROM users WHERE email = :email LIMIT 1');
    $check->execute(['email' => $clean['email']]);
    if ($check->fetch()) {
        jsonResponse(409, false, 'Email sudah terdaftar.', [], ['email' => 'Email sudah digunakan oleh akun lain.']);
    }

    $hash = password_hash($clean['password'], PASSWORD_DEFAULT);
    $insert = $pdo->prepare("
        INSERT INTO users (name, email, password, role, is_active)
        VALUES (:name, :email, :password, 'masyarakat', 1)
    ");
    $insert->execute([
        'name'     => $clean['name'],
        'email'    => $clean['email'],
        'password' => $hash,
    ]);

    $newId = (int) $pdo->lastInsertId();
    jsonResponse(201, true, 'Registrasi akun masyarakat berhasil.', [
        'user' => [
            'id'    => $newId,
            'name'  => $clean['name'],
            'email' => $clean['email'],
            'role'  => 'masyarakat',
        ],
    ]);
} catch (PDOException $e) {
    error_log('API Register Error: ' . $e->getMessage());
    jsonResponse(500, false, 'Terjadi kesalahan pada server database.');
}