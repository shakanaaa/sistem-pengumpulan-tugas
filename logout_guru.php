<?php
session_start();

// hapus semua session
session_unset();
session_destroy();

// redirect ke halaman login guru
header("Location: guru_login.php");
exit;
?>
