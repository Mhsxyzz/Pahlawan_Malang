<?php
session_start();
require_once 'koneksi.php';

// Keamanan: Cek apakah admin sudah login
if (!isset($_SESSION['admin_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

// Ambil ID user yang mau diedit
if (!isset($_GET['id'])) {
    header("Location: DashboardAdmin.php");
    exit();
}

$id = (int)$_GET['id'];
$query = mysqli_query($koneksi, "SELECT * FROM users WHERE id = $id");
$user = mysqli_fetch_assoc($query);

// Jika user tidak ditemukan di database
if (!$user) {
    echo "<script>alert('Data pengguna tidak ditemukan!'); window.location='DashboardAdmin.php';</script>";
    exit();
}

// Proses simpan perubahan data
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama  = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['nama'])));
    $email = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['email'])));
    $role  = mysqli_real_escape_string($koneksi, $_POST['role']);

    // Gunakan kolom 'status' sesuai dengan yang ada di file testt.php kamu
    $queryUpdate = mysqli_query($koneksi, "UPDATE users SET nama='$nama', email='$email', role='$role' WHERE id=$id");
    
    if ($queryUpdate) {
        echo "<script>alert('Data pengguna berhasil diperbarui!'); window.location='DashboardAdmin.php';</script>";
        exit();
    } else {
        echo "<script>alert('Gagal memperbarui data: " . mysqli_error($koneksi) . "');</script>";
    }
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $_SESSION['theme'] ?? 'light'; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Pengguna - Jejak Pahlawan</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <style>
    /* Mengambil basis variabel warna dari dashboard testt.php agar sinkron */
    :root {
      --bg-body: #f8fafc;
      --card-bg: #ffffff;
      --text-main: #0f172a;
      --text-muted: #64748b;
      --accent: #4f46e5;
      --accent-light: #eef2ff;
      --border: #e2e8f0;
    }

    [data-theme="dark"] {
      --bg-body: #0f172a;
      --card-bg: #1e293b;
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
      --accent: #818cf8;
      --accent-light: #312e81;
      --border: #334155;
    }

    * { margin: 0; padding: 0; box-sizing: border-box; }
    body {
      font-family: 'Plus Jakarta Sans', sans-serif;
      background-color: var(--bg-body);
      color: var(--text-main);
      display: flex;
      justify-content: center;
      align-items: center;
      min-height: 100vh;
      padding: 20px;
    }

    .container {
      width: 100%;
      max-width: 520px;
    }

    .card {
      background: var(--card-bg);
      border-radius: 16px;
      border: 1px solid var(--border);
      padding: 32px;
      box-shadow: 0 10px 25px rgba(0, 0, 0, 0.02);
    }

    .card-header-title {
      display: flex;
      align-items: center;
      gap: 12px;
      margin-bottom: 8px;
    }

    .card-header-title i {
      color: var(--accent);
      background: var(--accent-light);
      width: 38px;
      height: 38px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 10px;
      font-size: 16px;
    }

    .card-header-title h3 {
      font-size: 18px;
      font-weight: 700;
    }

    .card-subtitle {
      color: var(--text-muted);
      font-size: 13px;
      margin-bottom: 24px;
      padding-left: 50px;
    }

    .form-group {
      margin-bottom: 20px;
    }

    .form-group label {
      display: block;
      font-size: 12px;
      font-weight: 600;
      color: var(--text-muted);
      margin-bottom: 8px;
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .form-control {
      width: 100%;
      padding: 12px 16px;
      border: 1px solid var(--border);
      border-radius: 12px;
      font-family: inherit;
      font-size: 14px;
      outline: none;
      background: var(--bg-body);
      color: var(--text-main);
      transition: border-color 0.2s;
    }

    .form-control:focus {
      border-color: var(--accent);
    }

    select.form-control {
      cursor: pointer;
    }

    .form-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 28px;
      gap: 12px;
    }

    .btn-primary {
      background: var(--accent);
      color: white;
      border: none;
      padding: 12px 24px;
      border-radius: 12px;
      font-family: inherit;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      box-shadow: 0 4px 12px rgba(79, 70, 229, 0.15);
    }

    .btn-primary:hover {
      background: #4338ca;
    }

    .btn-secondary {
      background: transparent;
      color: var(--text-muted);
      border: 1px solid var(--border);
      padding: 12px 20px;
      border-radius: 12px;
      font-family: inherit;
      font-size: 14px;
      font-weight: 600;
      cursor: pointer;
      display: inline-flex;
      align-items: center;
      gap: 8px;
      text-decoration: none;
    }

    .btn-secondary:hover {
      background: rgba(0, 0, 0, 0.02);
      color: var(--text-main);
    }
    
    [data-theme="dark"] .btn-secondary:hover {
      background: rgba(255, 255, 255, 0.05);
    }
  </style>
</head>
<body>

  <div class="container">
    <div class="card">
      
      <div class="card-header-title">
        <i class="fas fa-user-edit"></i>
        <h3>Ubah Data Pengguna</h3>
      </div>
      <div class="card-subtitle">
        Perbarui informasi detail hak akses atau profil akun pengguna.
      </div>

      <form method="POST" action="">
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama" class="form-control" value="<?php echo htmlspecialchars($user['nama']); ?>" placeholder="Masukkan nama lengkap" required>
        </div>

        <div class="form-group">
          <label>Alamat Email</label>
          <input type="email" name="email" class="form-control" value="<?php echo htmlspecialchars($user['email']); ?>" placeholder="nama@email.com" required>
        </div>

        <div class="form-group">
          <label>Hak Akses / Role</label>
          <select name="role" class="form-control">
            <option value="user" <?php echo ($user['role'] === 'user') ? 'selected' : ''; ?>>User / Pembaca Umum</option>
            <option value="siswa" <?php echo ($user['role'] === 'siswa') ? 'selected' : ''; ?>>Siswa</option>
          </select>
        </div>

        <div class="form-actions">
          <a href="DashboardAdmin.php" class="btn-secondary">
            <i class="fas fa-arrow-left"></i> Kembali
          </a>
          <button type="submit" class="btn-primary">
            <i class="fas fa-save"></i> Simpan Perubahan
          </button>
        </div>
      </form>

    </div>
  </div>

</body>
</html>