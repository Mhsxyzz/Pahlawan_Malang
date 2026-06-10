<?php
session_start();
require_once 'koneksi.php';

// Keamanan: Cek apakah admin sudah login
if (!isset($_SESSION['admin_id'])) { 
    header("Location: login.php"); 
    exit(); 
}

// Ambil ID user yang mau dilihat detailnya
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

// Ambil inisial nama untuk avatar (Contoh: Siti Kontributor -> SK)
$nama_words = explode(" ", $user['nama']);
$inisial = strtoupper(substr($nama_words[0], 0, 1));
if (count($nama_words) > 1) {
    $inisial .= strtoupper(substr($nama_words[1], 0, 1));
}
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $_SESSION['theme'] ?? 'light'; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Pengguna - Jejak Pahlawan</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  
  <style>
    :root {
      --bg-body: #f8fafc;
      --card-bg: #ffffff;
      --text-main: #0f172a;
      --text-muted: #64748b;
      --accent: #4f46e5;
      --accent-light: #eef2ff;
      --border: #e2e8f0;
      --success: #10b981;
      --success-light: #ecfdf5;
      --danger: #ef4444;
      --danger-light: #fef2f2;
    }

    [data-theme="dark"] {
      --bg-body: #0f172a;
      --card-bg: #1e293b;
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
      --accent: #818cf8;
      --accent-light: #312e81;
      --border: #334155;
      --success: #34d399;
      --success-light: #064e3b;
      --danger: #f87171;
      --danger-light: #7f1d1d;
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
      position: relative;
    }

    /* Avatar Badge Styling */
    .avatar-wrapper {
      display: flex;
      flex-direction: column;
      align-items: center;
      margin-bottom: 28px;
      text-align: center;
    }

    .avatar-circle {
      width: 80px;
      height: 80px;
      background: var(--accent-light);
      color: var(--accent);
      font-size: 28px;
      font-weight: 700;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 50%;
      margin-bottom: 12px;
      border: 3px solid var(--card-bg);
      box-shadow: 0 4px 10px rgba(0,0,0,0.05);
    }

    .user-name {
      font-size: 20px;
      font-weight: 700;
      color: var(--text-main);
    }

    .user-role-badge {
      display: inline-block;
      font-size: 11px;
      font-weight: 700;
      background: var(--bg-body);
      color: var(--text-muted);
      padding: 4px 12px;
      border-radius: 20px;
      margin-top: 6px;
      text-transform: uppercase;
      letter-spacing: 0.05em;
      border: 1px solid var(--border);
    }

    /* Detail Info List */
    .info-list {
      display: flex;
      flex-direction: column;
      gap: 16px;
      background: var(--bg-body);
      padding: 20px;
      border-radius: 12px;
      border: 1px solid var(--border);
    }

    .info-item {
      display: flex;
      flex-direction: column;
      gap: 4px;
    }

    .info-item:not(:last-child) {
      border-bottom: 1px solid var(--border);
      padding-bottom: 12px;
    }

    .info-label {
      font-size: 11px;
      font-weight: 700;
      color: var(--text-muted);
      text-transform: uppercase;
      letter-spacing: 0.03em;
    }

    .info-value {
      font-size: 14px;
      font-weight: 600;
      color: var(--text-main);
      display: flex;
      align-items: center;
      gap: 8px;
    }

    .badge-status {
      font-size: 12px;
      font-weight: 700;
      padding: 2px 8px;
      border-radius: 6px;
    }

    .badge-status.aktif {
      background: var(--success-light);
      color: var(--success);
    }

    .badge-status.nonaktif {
      background: var(--danger-light);
      color: var(--danger);
    }

    .form-actions {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-top: 28px;
      gap: 12px;
    }

    .btn-primary {
      background: #ff9800; /* Warna Orange Edit */
      color: white;
      border: none;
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
      box-shadow: 0 4px 12px rgba(255, 152, 0, 0.15);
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
      
      <!-- Profil Header -->
      <div class="avatar-wrapper">
        <div class="avatar-circle">
          <?php echo $inisial; ?>
        </div>
        <div class="user-name"><?php echo htmlspecialchars($user['nama']); ?></div>
        <div class="user-role-badge">
          <i class="fas fa-user-shield" style="margin-right: 4px;"></i> <?php echo htmlspecialchars($user['role']); ?>
        </div>
      </div>

      <!-- Detail Box Konten -->
      <div class="info-list">
        <div class="info-item">
          <div class="info-label">ID Akun (Sistem)</div>
          <div class="info-value" style="font-family: monospace; font-size: 13px; color: var(--accent);">
            #USR-<?php echo str_pad($user['id'], 4, "0", STR_PAD_LEFT); ?>
          </div>
        </div>

        <div class="info-item">
          <div class="info-label">Alamat Email Resmi</div>
          <div class="info-value">
            <i class="far fa-envelope" style="color: var(--text-muted);"></i>
            <?php echo htmlspecialchars($user['email']); ?>
          </div>
        </div>

        <div class="info-item">
          <div class="info-label">Status Keaktifan Akun</div>
          <div class="info-value">
            <?php if (($user['status_aktif'] ?? 'aktif') === 'aktif'): ?>
              <span class="badge-status aktif"><i class="fas fa-check-circle"></i> Terverifikasi / Aktif</span>
            <?php else: ?>
              <span class="badge-status nonaktif"><i class="fas fa-ban"></i> Ditangguhkan / Nonaktif</span>
            <?php endif; ?>
          </div>
        </div>

        <div class="info-item">
          <div class="info-label">Jejak Log Masuk (Terakhir Login)</div>
          <div class="info-value">
            <i class="far fa-clock" style="color: var(--text-muted);"></i>
            <?php if (!empty($user['terakhir_login'])): ?>
              <span style="color: var(--text-main); font-weight: 600;">
                <?php echo date('d M Y, H:i', strtotime($user['terakhir_login'])); ?> WIB
              </span>
            <?php else: ?>
              <span style="color: var(--text-muted); font-style: italic; font-weight: 400; font-size: 13px;">
                User belum pernah masuk ke aplikasi
              </span>
            <?php endif; ?>
          </div>
        </div>
      </div>

      <!-- Tombol Navigasi Bawah -->
      <div class="form-actions">
        <a href="DashboardAdmin.php" class="btn-secondary">
          <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
        </a>
        <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn-primary">
          <i class="fas fa-user-edit"></i> Edit Profil
        </a>
      </div>

    </div>
  </div>

</body>
</html>