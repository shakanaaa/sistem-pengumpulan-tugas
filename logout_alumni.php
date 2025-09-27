<?php
session_start();

// Hapus semua session alumni
unset($_SESSION['alumni_id']);
unset($_SESSION['username']);
unset($_SESSION['nama_lengkap']);
unset($_SESSION['jurusan']);
unset($_SESSION['kelas']);
unset($_SESSION['role']);

// Bisa juga pakai session_destroy();
// session_destroy();

header("Location: login_alumni.php");
exit();
