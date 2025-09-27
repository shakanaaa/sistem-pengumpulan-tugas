<?php
// Koneksi database
$host = "localhost";
$user = "root";
$pass = "";
$db   = "sistem_tugas_online";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

// Cek tanggal hari ini (hanya jalan 30 Juni, kecuali testing manual)
$tanggal_hari_ini = date("m-d");
if ($tanggal_hari_ini === "06-30") {

    // Ambil semua siswa kelas XII
    $result = $conn->query("SELECT * FROM users WHERE kelas = 'XII' AND role = 'siswa'");
    
    while ($row = $result->fetch_assoc()) {
        $username     = $row['username'];
        $nama_lengkap = $row['nama_lengkap'];
        $jurusan      = $row['jurusan'];
        $kelas        = $row['kelas'];
        $email        = $row['email'];
        $tahun_lulus  = date("Y");

        // Masukkan ke tabel alumni
        $stmt = $conn->prepare("INSERT INTO alumni (username, nama_lengkap, jurusan, kelas, email, tahun_lulus) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssssi", $username, $nama_lengkap, $jurusan, $kelas, $email, $tahun_lulus);
        $stmt->execute();
        $stmt->close();

        // Hapus dari tabel users
        $conn->query("DELETE FROM users WHERE id = " . $row['id']);
    }

    echo "Proses pemindahan siswa kelas XII ke alumni selesai.";
} else {
    echo "Hari ini bukan tanggal 30 Juni. Proses tidak dijalankan.";
}

$conn->close();
?>
