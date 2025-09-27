<?php
// Versi sederhana tanpa includes
session_start();

// Cek login
if (!isset($_SESSION['user_id'])) {
    die('Anda harus login');
}

$file = $_GET['file'] ?? '';
if (empty($file)) {
    die('File tidak valid');
}

$filePath = __DIR__ . '/uploads/' . $file;

if (!file_exists($filePath)) {
    die('File tidak ditemukan');
}

// Clear buffer
if (ob_get_level()) {
    ob_end_clean();
}

// Get file extension
$ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));

// Set content type
switch ($ext) {
    case 'pdf':
        header('Content-Type: application/pdf');
        break;
    case 'doc':
        header('Content-Type: application/msword');
        break;
    case 'docx':
        header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
        break;
    case 'jpg':
    case 'jpeg':
        header('Content-Type: image/jpeg');
        break;
    case 'png':
        header('Content-Type: image/png');
        break;
    default:
        header('Content-Type: application/octet-stream');
}

// Force download
header('Content-Disposition: attachment; filename="' . basename($filePath) . '"');
header('Content-Length: ' . filesize($filePath));

// Output file
readfile($filePath);
exit;
?>