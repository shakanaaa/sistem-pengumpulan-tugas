<?php
// TIDAK BOLEH ADA SPASI ATAU OUTPUT SEBARANG INI
session_start();

// Cek login
if (!isset($_SESSION['user_id'])) {
    http_response_code(403);
    die('Anda harus login untuk mendownload file');
}

// Ambil parameter
$file = $_GET['file'] ?? '';
$token = $_GET['token'] ?? '';

// Validasi token untuk keamanan
if (empty($token) || !isset($_SESSION['download_tokens'][$token])) {
    http_response_code(403);
    die('Akses ditolak');
}

// Validasi file
if (empty($file)) {
    http_response_code(400);
    die('File tidak valid');
}

// Security check - hanya izinkan karakter tertentu
if (!preg_match('/^[a-zA-Z0-9_\-]+\.(pdf|doc|docx|jpg|jpeg|png)$/', $file)) {
    http_response_code(400);
    die('Format file tidak valid');
}

// Path lengkap ke file
$filePath = __DIR__ . '/uploads/' . $file;

// Cek apakah file ada
if (!file_exists($filePath)) {
    http_response_code(404);
    die('File tidak ditemukan');
}

// Cek file size
$fileSize = filesize($filePath);
if ($fileSize === 0) {
    http_response_code(400);
    die('File rusak');
}

// Get file extension
$fileExt = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

// Set content type berdasarkan ekstensi
$contentTypes = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png'
];

$contentType = $contentTypes[$fileExt] ?? 'application/octet-stream';

// Clear output buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Set headers
header('Content-Description: File Transfer');
header('Content-Type: ' . $contentType);
header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . $fileSize);

// Hapus token setelah digunakan
unset($_SESSION['download_tokens'][$token]);

// Output file
readfile($filePath);
exit;
?>