<?php
$host = "localhost";
$user = "root";
$pass = "";
$db   = "sistem_tugas_online";

$conn = new mysqli($host, $user, $pass, $db);
if ($conn->connect_error) {
    die("Koneksi gagal: " . $conn->connect_error);
}

$tanggal_hari_ini = date("m-d");

// ganti true dengan ($tanggal_hari_ini === "06-30") untuk produksi
if (true) {

    // 1) Pindahkan XII ke alumni dulu
    $result = $conn->query("SELECT * FROM users WHERE kelas = 'XII' AND role = 'siswa'");
    $count = 0;
    while ($row = $result->fetch_assoc()) {
        $stmt = $conn->prepare("INSERT INTO alumni (username, nama_lengkap, jurusan, kelas, email, password, tahun_lulus) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $tahun_lulus = date("Y");
        $stmt->bind_param(
            "ssssssi",
            $row['username'],
            $row['nama_lengkap'],
            $row['jurusan'],
            $row['kelas'],
            $row['email'],
            $row['password'],
            $tahun_lulus
        );
        $stmt->execute();
        $stmt->close();

        $conn->query("DELETE FROM users WHERE id = " . $row['id']);
        $count++;
    }

    // 2) Naikkan XI jadi XII
    $conn->query("UPDATE users SET kelas = 'XII' WHERE kelas = 'XI' AND role = 'siswa'");

    // 3) Naikkan X jadi XI
    $conn->query("UPDATE users SET kelas = 'XI' WHERE kelas = 'X' AND role = 'siswa'");

    echo "Promosi kelas selesai. $count siswa XII dipindahkan ke alumni.";

} else {
    echo "Hari ini bukan 30 Juni. Proses tidak dijalankan.";
}

$conn->close();
?>
