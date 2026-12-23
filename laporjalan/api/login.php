<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config/database.php';
require_once dirname(__DIR__) . '/includes/session.php';
require_once dirname(__DIR__) . '/includes/response.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(405, false, 'Metode HTTP tidak diizinkan. Gunakan POST.');
}

$input = !empty($_POST) ? $_POST : getJsonInput();
$email = strtolower(trim((string) ($input['email'] ?? '')));
$password = (string) ($input['password'] ?? '');

$errors = [];
if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors['email'] = 'Format email tidak valid.';
}
if ($password === '') {
    $errors['password'] = 'Password wajib diisi.';
}
if (!empty($errors)) {
    jsonResponse(400, false, 'Input login tidak valid.', [], $errors);
}

$pdo = getDBConnection();

try {
    $stmt = $pdo->prepare('SELECT id, name, email, password, role, is_active FROM users WHERE email = :email LIMIT 1');
    $stmt->execute(['email' => $email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        jsonResponse(401, false, 'Email atau password salah.');
    }

    if ((int) $user['is_active'] !== 1) {
        jsonResponse(403, false, 'Akun sedang dinonaktifkan.');
    }

    session_regenerate_id(true);
    $_SESSION['user'] = [
        'id'    => (int) $user['id'],
        'name'  => $user['name'],
        'email' => $user['email'],
        'role'  => $user['role'],
    ];

    jsonResponse(200, true, 'Login berhasil.', [
        'user' => $_SESSION['user'],
    ]);
} catch (PDOException $e) {
    error_log('API Login Error: ' . $e->getMessage());
    jsonResponse(500, false, 'Terjadi kesalahan saat memproses login.');
}