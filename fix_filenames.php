<?php
require_once 'includes/functions.php';

if (!isLoggedIn()) {
    redirect('login.php');
}

require_once 'config/database.php';

// Cek apakah user adalah admin
// if ($_SESSION['role'] != 'admin') {
//     die('Hanya admin yang bisa mengakses halaman ini');
// }

echo "<h1>Fix Filenames</h1>";

// Ambil semua pengumpulan tugas yang memiliki file_tugas
$stmt = $pdo->query("SELECT id, file_tugas FROM pengumpulan_tugas WHERE file_tugas IS NOT NULL AND file_tugas != ''");
$submissions = $stmt->fetchAll(PDO::FETCH_ASSOC);

echo "<p>Ditemukan " . count($submissions) . " pengumpulan dengan file</p>";

foreach ($submissions as $submission) {
    $old_filename = $submission['file_tugas'];
    
    // Cek apakah file ada di folder uploads
    $old_path = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $old_filename;
    
    if (file_exists($old_path)) {
        echo "<div class='alert alert-success'>";
        echo "<strong>File ditemukan:</strong> " . htmlspecialchars($old_filename) . "<br>";
        
        // Dapatkan info file
        $file_info = pathinfo($old_path);
        $ext = strtolower($file_info['extension']);
        
        // Generate new filename
        $new_filename = 'tugas_' . $submission['id'] . '_' . time() . '.' . $ext;
        $new_path = __DIR__ . DIRECTORY_SEPARATOR . 'uploads' . DIRECTORY_SEPARATOR . $new_filename;
        
        echo "<strong>New filename:</strong> " . $new_filename . "<br>";
        
        // Rename file
        if (rename($old_path, $new_path)) {
            echo "<span class='badge bg-success'>File renamed</span><br>";
            
            // Update database
            $stmt = $pdo->prepare("UPDATE pengumpulan_tugas SET file_tugas = ? WHERE id = ?");
            if ($stmt->execute([$new_filename, $submission['id']])) {
                echo "<span class='badge bg-success'>Database updated</span>";
            } else {
                echo "<span class='badge bg-danger'>Database update failed</span>";
            }
        } else {
            echo "<span class='badge bg-danger'>Rename failed</span>";
        }
        
        echo "</div>";
    } else {
        echo "<div class='alert alert-warning'>";
        echo "<strong>File tidak ditemukan:</strong> " . htmlspecialchars($old_filename) . "<br>";
        echo "<span class='badge bg-warning'>File missing</span>";
        echo "</div>";
    }
}

echo "<hr>";
echo "<a href='admin/dashboard.php' class='btn btn-primary'>Kembali ke Dashboard</a>";

include 'includes/footer.php';
?>