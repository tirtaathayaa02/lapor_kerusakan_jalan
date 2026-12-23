<?php
declare(strict_types=1);

function jsonResponse(int $statusCode, bool $success, string $message, array $data = [], array $errors = []): void
{
    http_response_code($statusCode);
    header('Content-Type: application/json; charset=utf-8');

    $payload = [
        'success' => $success,
        'message' => $message,
    ];

    if (!empty($data)) {
        $payload['data'] = $data;
    }

    if (!empty($errors)) {
        $payload['errors'] = $errors;
    }

    echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

function getJsonInput(): array
{
    $raw = file_get_contents('php://input');
    if (empty($raw)) {
        return [];
    }
    $decoded = json_decode($raw, true);
    return is_array($decoded) ? $decoded : [];
}