<?php
session_start();

/**
 * =====================
 * AUTHENTICATION & ROLE
 * =====================
 */
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

function requireAdmin() {
    if (!isAdmin()) {
        $_SESSION['error'] = "Anda tidak memiliki akses ke halaman ini!";
        redirect('dashboard.php');
    }
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function redirect($url) {
    header("Location: $url");
    exit();
}

/**
 * =====================
 * UI HELPERS
 * =====================
 */
function getJurusanColor($jurusan) {
    $colors = [
        'RPL'     => 'primary',
        'KULINER' => 'warning',
        'BUSANA'  => 'danger',
        'ATPH'    => 'success'
    ];
    return $colors[$jurusan] ?? 'secondary';
}

function getStatusBadge($status) {
    $badges = [
        'BELUM_DIKUMPULKAN' => '<span class="badge bg-secondary">Belum Dikumpulkan</span>',
        'DIKUMPULKAN'       => '<span class="badge bg-info">Dikumpulkan</span>',
        'DINILAI'           => '<span class="badge bg-success">Dinilai</span>'
    ];
    return $badges[$status] ?? $status;
}

function formatTanggal($tanggal) {
    return date('d M Y H:i', strtotime($tanggal));
}

function isDeadlinePassed($deadline) {
    return strtotime($deadline) < time();
}

/**
 * =====================
 * GRADING HELPERS
 * =====================
 */
function getGradeBadgeColor($nilai) {
    if ($nilai >= 90) return 'success';
    if ($nilai >= 80) return 'primary';
    if ($nilai >= 70) return 'info';
    if ($nilai >= 60) return 'warning';
    return 'danger';
}

function getGradeLabel($nilai) {
    if ($nilai >= 90) return 'A (Sangat Baik)';
    if ($nilai >= 80) return 'B (Baik)';
    if ($nilai >= 70) return 'C (Cukup)';
    if ($nilai >= 60) return 'D (Kurang)';
    return 'E (Sangat Kurang)';
}

function getGradeColor($grade) {
    $colors = [
        'A' => 'success',
        'B' => 'primary',
        'C' => 'info',
        'D' => 'warning',
        'E' => 'danger'
    ];
    return $colors[$grade] ?? 'secondary';
}

/**
 * =====================
 * FILE HELPERS
 * =====================
 */
function generateDownloadLink($filename, $isAdmin = false) {
    $token = bin2hex(random_bytes(16));

    if (!isset($_SESSION['download_tokens'])) {
        $_SESSION['download_tokens'] = [];
    }

    $_SESSION['download_tokens'][$token] = [
        'filename' => $filename,
        'expires'  => time() + 3600
    ];

    foreach ($_SESSION['download_tokens'] as $k => $v) {
        if ($v['expires'] < time()) unset($_SESSION['download_tokens'][$k]);
    }

    $prefix = $isAdmin ? '../' : '';
    return $prefix . 'download_handler.php?file=' . urlencode($filename) . '&token=' . $token;
}

function isImageFile($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    return in_array($ext, ['jpg', 'jpeg', 'png']);
}

function getFileIcon($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $icons = [
        'pdf'  => 'bi-file-earmark-pdf',
        'doc'  => 'bi-file-earmark-word',
        'docx' => 'bi-file-earmark-word',
        'jpg'  => 'bi-file-earmark-image',
        'jpeg' => 'bi-file-earmark-image',
        'png'  => 'bi-file-earmark-image',
        'default' => 'bi-file-earmark'
    ];
    return $icons[$ext] ?? $icons['default'];
}

function formatFileSize($size) {
    $units = ['B', 'KB', 'MB', 'GB'];
    $i = 0;
    while ($size >= 1024 && $i < 3) {
        $size /= 1024;
        $i++;
    }
    return round($size, 2) . ' ' . $units[$i];
}

/**
 * =====================
 * CERTIFICATE HELPERS
 * =====================
 */
function generate_cert_no($pdo) {
    $year = date('Y');
    do {
        $rand = strtoupper(substr(bin2hex(random_bytes(4)), 0, 6));
        $cert_no = "SMKMI-{$year}-{$rand}";

        $stmt = $pdo->prepare("SELECT id FROM certificates WHERE cert_no = :cert_no LIMIT 1");
        $stmt->execute([':cert_no' => $cert_no]);
        $exists = $stmt->fetch(PDO::FETCH_ASSOC);
    } while ($exists);

    return $cert_no;
}

/**
 * Create certificate for alumni
 */
function create_certificate_for_alumni(PDO $pdo, int $alumni_id, ?int $created_by = null) {
    // Ambil data alumni dari tabel alumni
    $stmt = $pdo->prepare("SELECT * FROM alumni WHERE id = :id LIMIT 1");
    $stmt->execute([':id' => $alumni_id]);
    $alumni = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$alumni) {
        return false; // alumni tidak ditemukan
    }

    // Generate nomor sertifikat unik
    $cert_no = generate_cert_no($pdo);
    $issued_at = date('Y-m-d H:i:s');

    // Simpan ke tabel certificates
    $ins = $pdo->prepare("INSERT INTO certificates (alumni_id, cert_no, issued_at, created_by) 
                          VALUES (:alumni_id, :cert_no, :issued_at, :created_by)");
    $ins->execute([
        ':alumni_id'  => $alumni_id,
        ':cert_no'    => $cert_no,
        ':issued_at'  => $issued_at,
        ':created_by' => $created_by
    ]);
    $cert_id = $pdo->lastInsertId();

    // ---- Persiapan variabel untuk template ----
    $user      = $alumni;   // supaya template bisa akses $user['nama_lengkap'], dsb
    $issued_at = $issued_at;
    $cert_no   = $cert_no;

    // Render template jadi HTML
    ob_start();
    include __DIR__ . '/certificate_template.php';
    $html = ob_get_clean();

    // Konversi ke PDF pakai Dompdf
    require_once __DIR__ . '/../vendor/autoload.php';
    $dompdf = new \Dompdf\Dompdf();
    $dompdf->setPaper('A4', 'landscape');
    $dompdf->loadHtml($html);
    $dompdf->render();

    // Simpan file PDF
    $out_dir = __DIR__ . '/../uploads/certificates';
    if (!is_dir($out_dir)) mkdir($out_dir, 0755, true);

    $filename  = "sertifikat_{$cert_no}.pdf";
    $file_path = $out_dir . '/' . $filename;
    file_put_contents($file_path, $dompdf->output());

    // Update tabel certificates dengan path file
    $upd = $pdo->prepare("UPDATE certificates 
                          SET file_path = :fp, claimed_at = :claimed 
                          WHERE id = :id");
    $upd->execute([
        ':fp'     => 'uploads/certificates/' . $filename,
        ':claimed'=> date('Y-m-d H:i:s'),
        ':id'     => $cert_id
    ]);

    return [
        'cert_id' => $cert_id,
        'file'    => 'uploads/certificates/' . $filename,
        'cert_no' => $cert_no
    ];
}