<?php
require __DIR__ . '/../src/auth.php';
require_login();
header('Content-Type: application/json');

$allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];
$file = $_FILES['photo'] ?? null;
$ext = ($file && $file['error'] === UPLOAD_ERR_OK)
    ? ($allowed[mime_content_type($file['tmp_name'])] ?? null)
    : null;

if ($ext) {
    $name = bin2hex(random_bytes(8)) . '.' . $ext;
    if (move_uploaded_file($file['tmp_name'], __DIR__ . '/uploadimages/' . $name)) {
        echo json_encode(['path' => 'uploadimages/' . $name]);
        exit;
    }
}
http_response_code(400);
echo json_encode(['path' => null]);