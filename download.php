<?php
// TIDAK BOLEH ADA SPASI ATAU OUTPUT SEBARANG INI
require_once 'includes/functions.php';

// Cek login
if (!isLoggedIn()) {
    die('Anda harus login untuk mendownload file');
}

// Get file name dari parameter
$file = $_GET['file'] ?? '';

// Debug - hapus setelah selesai testing
// error_log("Download request for file: " . $file);

// Security check
if (empty($file)) {
    die('Nama file tidak boleh kosong');
}

// Cek ekstensi file
$file_info = pathinfo($file);
if (!isset($file_info['extension'])) {
    die('File tidak memiliki ekstensi');
}

$file_ext = strtolower($file_info['extension']);
$allowed_extensions = ['pdf', 'doc', 'docx', 'jpg', 'jpeg', 'png'];

if (!in_array($file_ext, $allowed_extensions)) {
    die('Ekstensi file tidak diizinkan');
}

// Path lengkap ke file
$filePath = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $file;

// Debug - hapus setelah selesai testing
// error_log("Looking for file at: " . $filePath);

// Cek apakah file ada
if (!file_exists($filePath)) {
    die('File tidak ditemukan: ' . htmlspecialchars($file));
}

// Cek apakah file benar-benar di folder uploads
$realPath = realpath($filePath);
$uploadsPath = realpath(__DIR__ . DIRECTORY_SEPARATOR . 'uploads');

if (strpos($realPath, $uploadsPath) !== 0) {
    die('Akses ditolak');
}

// Get file info
$fileName = $file_info['basename'];
$fileSize = filesize($filePath);

// Set content type berdasarkan ekstensi
$contentTypes = [
    'pdf' => 'application/pdf',
    'doc' => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'jpg' => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png' => 'image/png'
];

$contentType = $contentTypes[$file_ext] ?? 'application/octet-stream';

// Clear any output buffers
while (ob_get_level()) {
    ob_end_clean();
}

// Set headers
header('Content-Description: File Transfer');
header('Content-Type: ' . $contentType);
header('Content-Disposition: attachment; filename="' . $fileName . '"');
header('Content-Transfer-Encoding: binary');
header('Expires: 0');
header('Cache-Control: must-revalidate, post-check=0, pre-check=0');
header('Pragma: public');
header('Content-Length: ' . $fileSize);

// Output file
readfile($filePath);
exit;
?>