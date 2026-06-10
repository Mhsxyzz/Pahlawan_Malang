<?php
// 1. Memulai session agar sistem tahu session mana yang akan dihapus
session_start();

// 2. Bersihkan semua variabel session yang tersimpan
$_SESSION = array();

// 3. Hancurkan/hapus session dari server
session_destroy();

// 4. Alihkan pengguna kembali ke halaman login (atau index.php)
header("Location: login.php");
exit();
?>