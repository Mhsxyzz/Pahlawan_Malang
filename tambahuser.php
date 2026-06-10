<?php
session_start();
require_once 'koneksi.php';

// Keamanan: Cek login admin
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$alert_type = '';
$alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama     = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['nama'])));
    $email    = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['email'])));
    $password = trim($_POST['password']);
    $role     = mysqli_real_escape_string($koneksi, $_POST['role']);

    if (empty($nama) || empty($email) || empty($password) || empty($role)) {
        $alert_type = 'danger';
        $alert_message = "Semua bidang formulir wajib diisi!";
    } else {
        // Cek apakah email sudah terdaftar sebelumnya
        $cek_email = mysqli_query($koneksi, "SELECT id FROM users WHERE email = '$email'");
        if (mysqli_num_rows($cek_email) > 0) {
            $alert_type = 'danger';
            $alert_message = "Gagal! Alamat Email sudah digunakan oleh akun lain.";
        } else {
            // HASH PASSWORD: Mengamankan password sebelum masuk ke database
            $password_aman = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert ke database sesuai dengan kolom baru kamu (id, nama, email, password, status_aktif, role)
            $queryInsert = mysqli_query($koneksi, "INSERT INTO users (nama, email, password, role, status_aktif) VALUES ('$nama', '$email', '$password_aman', '$role', 'aktif')");
            
            if ($queryInsert) {
                $alert_type = 'success';
                $alert_message = "Berhasil! Akun user baru telah didaftarkan dengan aman.";
            } else {
                $alert_type = 'danger';
                $alert_message = "Gagal mendaftarkan user: " . mysqli_error($koneksi);
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Tambah User Baru — Jejak Pahlawan</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    <?php if (isset($_SESSION['theme']) && $_SESSION['theme'] === 'dark'): ?>
    :root { --bg-main: #0f172a; --card-bg: #1e293b; --text-main: #f8fafc; --text-muted: #94a3b8; --border-color: #334155; --input-bg: #1e293b; }
    <?php else: ?>
    :root { --bg-main: #f8fafc; --card-bg: #ffffff; --text-main: #0f172a; --text-muted: #64748b; --border-color: #e2e8f0; --input-bg: #ffffff; }
    <?php endif; ?>
    :root { --accent: #3b82f6; --danger: #ef4444; --success: #10b981; }
    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }
    body { background-color: var(--bg-main); color: var(--text-main); padding: 40px 20px; display: flex; justify-content: center; transition: background-color 0.3s, color 0.3s; }
    .container { width: 100%; max-width: 500px; }
    .btn-back { display: inline-flex; align-items: center; gap: 8px; color: var(--text-muted); text-decoration: none; font-size: 14px; font-weight: 600; margin-bottom: 20px; transition: color 0.2s; }
    .btn-back:hover { color: var(--accent); }
    .card { background: var(--card-bg); border: 1px solid var(--border-color); border-radius: 12px; padding: 30px; box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); }
    .alert { padding: 12px 16px; border-radius: 8px; margin-bottom: 20px; font-size: 14px; font-weight: 500; }
    .alert.success { background: rgba(16, 185, 129, 0.1); color: var(--success); border: 1px solid var(--success); }
    .alert.danger { background: rgba(239, 68, 68, 0.1); color: var(--danger); border: 1px solid var(--danger); }
    .form-group { margin-bottom: 18px; }
    .form-group label { display: block; font-size: 14px; font-weight: 600; margin-bottom: 8px; }
    .form-control { width: 100%; padding: 11px 14px; border: 1px solid var(--border-color); border-radius: 8px; background: var(--input-bg); color: var(--text-main); outline: none; font-size: 14px; }
    .form-control:focus { border-color: var(--accent); }
    .btn-submit { background: var(--accent); color: #fff; border: none; padding: 12px 24px; border-radius: 8px; font-weight: 600; font-size: 14px; cursor: pointer; width: 100%; margin-top: 10px; }
  </style>
</head>
<body>
  <div class="container">
    <a href="DashboardAdmin.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
    <div class="card">
      <h3 style="margin-bottom: 6px; font-weight: 700;"><i class="fas fa-user-plus" style="color: var(--accent); margin-right: 4px;"></i> Tambah Pengguna Baru</h3>
      <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 24px;">Daftarkan akun pengguna atau siswa baru beserta password loginnya.</p>

      <?php if (!empty($alert_message)): ?>
        <div class="alert <?php echo $alert_type; ?>"><?php echo $alert_message; ?></div>
      <?php endif; ?>

      <form method="POST" action="">
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama" class="form-control" placeholder="Nama lengkap user..." required>
        </div>
        
        <div class="form-group">
          <label>Alamat Email</label>
          <input type="email" name="email" class="form-control" placeholder="Email aktif user..." required>
        </div>

        <div class="form-group">
          <label>Password Login</label>
          <input type="password" name="password" class="form-control" placeholder="Masukkan password akun..." required>
        </div>
        
        <div class="form-group">
          <label>Hak Akses (Role)</label>
          <select name="role" class="form-control" style="cursor: pointer;" required>
            <option value="user">User / Pembaca Umum</option>
            <option value="siswa">Siswa</option>
          </select>
        </div>

        <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Daftarkan Pengguna</button>
      </form>
    </div>
  </div>
</body>
</html>