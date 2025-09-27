<?php
// Buat folder uploads jika belum ada
$upload_dir = 'uploads';
if (!file_exists($upload_dir)) {
    mkdir($upload_dir, 0755, true);
    echo "Folder uploads berhasil dibuat<br>";
} else {
    echo "Folder uploads sudah ada<br>";
}

// Cek permission
if (is_writable($upload_dir)) {
    echo "Folder uploads writable (OK)<br>";
} else {
    echo "Folder uploads tidak writable, coba atur permission manual<br>";
}

// Buat .htaccess untuk proteksi
$htaccess_content = "
# Disable directory listing
Options -Indexes

# Only allow specific file types
<FilesMatch \"^(?!(.*\.(pdf|doc|docx|jpg|jpeg|png)$)).*$\">
    Order Allow,Deny
    Deny from all
</FilesMatch>
";

file_put_contents($upload_dir . '/.htaccess', $htaccess_content);
echo "File .htaccess dibuat di folder uploads<br>";

echo "<hr>";
echo "<a href='index.php'>Kembali ke halaman utama</a>";
?>