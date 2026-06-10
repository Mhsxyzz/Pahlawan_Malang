<?php
// koneksi.php

$host     = "localhost";
$username = "root";      // Default XAMPP
$password = "";          // Default XAMPP kosong
$database = "db_pjbl"; // Sesuaikan dengan nama database yang kamu buat di phpMyAdmin

$koneksi = mysqli_connect($host, $username, $password, $database);

// Periksa apakah koneksi berhasil
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
// Fungsi Otomatis untuk Mencatat Aktivitas Terbaru
function catatAktivitas($deskripsi, $tipe = 'dot-orange') {
    global $koneksi; // Mengambil variabel koneksi database di luar fungsi
    
    // Mengamankan teks dari karakter aneh (SQL Injection)
    $deskripsiClean = mysqli_real_escape_string($koneksi, $deskripsi);
    $tipeClean = mysqli_real_escape_string($koneksi, $tipe);
    
    // Query untuk langsung memasukkan ke database
    $query = "INSERT INTO aktivitas (deskripsi, tipe) VALUES ('$deskripsiClean', '$tipeClean')";
    mysqli_query($koneksi, $query);
}
?>