<?php
session_start();
require_once 'koneksi.php';

// Keamanan: Cek apakah admin sudah login
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// Ambil ID artikel dari URL
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: DashboardAdmin.php");
    exit();
}

$id_artikel = (int)$_GET['id'];
$alert_type = '';
$alert_message = '';

// Ambil data lama dari database
$query = mysqli_query($koneksi, "SELECT * FROM artikel WHERE id = $id_artikel");
$artikel = mysqli_fetch_assoc($query);

if (!$artikel) {
    echo "<script>alert('Artikel tidak ditemukan!'); window.location='DashboardAdmin.php';</script>";
    exit();
}

// Proses Update ketika Form di-submit (POST)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul    = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['judul'])));
    $kategori = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['kategori'])));
    $isi      = mysqli_real_escape_string($koneksi, trim($_POST['isi']));

    if (empty($judul) || empty($isi)) {
        $alert_type = 'danger';
        $alert_message = "Judul dan isi artikel wajib diisi!";
    } else {
        // Jalankan query update data ke database
        $queryUpdate = mysqli_query($koneksi, "UPDATE artikel SET judul = '$judul', kategori = '$kategori', isi = '$isi' WHERE id = $id_artikel");

        if ($queryUpdate) {
            $_SESSION['active_page'] = 'pengelola-artikel';
            header("Location: DashboardAdmin.php?status=success_edit");
            exit();
        } else {
            $alert_type = 'danger';
            $alert_message = "Gagal memperbarui artikel: " . mysqli_error($koneksi);
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Edit Artikel — Jejak Pahlawan</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* ===================================================
       DETEKSI TEMA DINAMIS DARI SESSION DASHBOARD UTAMA
       =================================================== */
    <?php if (isset($_SESSION['theme']) && $_SESSION['theme'] === 'dark'): ?>
    :root {
      --bg-main: #0f172a;       /* Gelap mendalam (Slate 900) */
      --card-bg: #1e293b;       /* Kartu gelap (Slate 800) */
      --text-main: #f8fafc;     /* Teks putih terang (Slate 50) */
      --text-muted: #94a3b8;    /* Teks abu-abu terang (Slate 400) */
      --border-color: #334155;  /* Border gelap (Slate 700) */
      --input-bg: #1e293b;      /* Latar input gelap */
    }
    <?php else: ?>
    :root {
      --bg-main: #f8fafc;       /* Terang bersih (Slate 50) */
      --card-bg: #ffffff;       /* Kartu putih murni */
      --text-main: #0f172a;     /* Teks gelap pekat (Slate 900) */
      --text-muted: #64748b;    /* Teks abu-abu (Slate 500) */
      --border-color: #e2e8f0;  /* Border terang (Slate 200) */
      --input-bg: #ffffff;      /* Latar input putih */
    }
    <?php endif; ?>

    :root {
      --accent: #3b82f6;
      --danger: #ef4444;
      --success: #10b981;
    }

    * { 
      margin: 0; 
      padding: 0; 
      box-sizing: border-box; 
      font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; 
    }
    
    body { 
      background-color: var(--bg-main); 
      color: var(--text-main);
      padding: 40px 20px; 
      display: flex; 
      justify-content: center; 
      transition: background-color 0.3s, color 0.3s;
    }
    
    .container { 
      width: 100%; 
      max-width: 700px; 
    }
    
    .btn-back { 
      display: inline-flex; 
      align-items: center; 
      gap: 8px; 
      color: var(--text-muted); 
      text-decoration: none; 
      font-size: 14px;
      font-weight: 600;
      margin-bottom: 20px; 
      transition: color 0.2s;
    }
    
    .btn-back:hover {
      color: var(--accent);
    }
    
    .card { 
      background: var(--card-bg); 
      border: 1px solid var(--border-color); 
      border-radius: 12px; 
      padding: 30px; 
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); 
      transition: background-color 0.3s, border-color 0.3s;
    }
    
    .alert { 
      padding: 12px 16px; 
      border-radius: 8px; 
      margin-bottom: 20px; 
      font-size: 14px; 
      font-weight: 500;
    }
    
    .alert.success { 
      background: rgba(16, 185, 129, 0.1); 
      color: var(--success); 
      border: 1px solid var(--success); 
    }
    
    .alert.danger { 
      background: rgba(239, 68, 68, 0.1); 
      color: var(--danger); 
      border: 1px solid var(--danger); 
    }
    
    .form-group { 
      margin-bottom: 20px; 
    }
    
    .form-group label { 
      display: block; 
      font-size: 14px; 
      font-weight: 600; 
      margin-bottom: 8px; 
      color: var(--text-main);
    }
    
    .form-control { 
      width: 100%; 
      padding: 11px 14px; 
      border: 1px solid var(--border-color); 
      border-radius: 8px; 
      background: var(--input-bg); 
      color: var(--text-main);
      outline: none; 
      font-size: 14px;
      transition: border-color 0.2s, background-color 0.3s, color 0.3s;
    }
    
    .form-control:focus { 
      border-color: var(--accent); 
    }
    
    textarea.form-control { 
      min-height: 220px; 
      resize: vertical; 
      line-height: 1.6;
    }
    
    .btn-submit { 
      background: var(--accent); 
      color: #fff; 
      border: none; 
      padding: 12px 24px; 
      border-radius: 8px; 
      font-weight: 600; 
      font-size: 14px;
      cursor: pointer; 
      transition: opacity 0.2s;
    }
    
    .btn-submit:hover {
      opacity: 0.9;
    }
  </style>
</head>
<body>
  <div class="container">
    <a href="DashboardAdmin.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
    
    <div class="card">
      <h3 style="margin-bottom: 6px; font-weight: 700;"><i class="fas fa-pencil-alt" style="color: var(--accent); margin-right: 4px;"></i> Edit Konten Artikel</h3>
      <p style="color: var(--text-muted); font-size: 13px; margin-bottom: 24px;">Lakukan pembaruan pada data informasi artikel sejarah pahlawan di bawah ini.</p>
      
      <?php if (!empty($alert_message)): ?>
        <div class="alert <?php echo $alert_type; ?>">
          <i class="fas <?php echo ($alert_type === 'success') ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i> 
          <?php echo $alert_message; ?>
        </div>
      <?php endif; ?>

      <form method="POST" action="">
        
        <div class="form-group">
          <label>Judul Artikel</label>
          <input type="text" name="judul" class="form-control" value="<?php echo htmlspecialchars($artikel['judul']); ?>" placeholder="Masukkan judul artikel..." required>
        </div>
        
        <div class="form-group">
          <label>Kategori Artikel</label>
          <select name="kategori" class="form-control" required style="cursor: pointer;">
            <?php $current_cat = $artikel['kategori'] ?? ''; ?>
            <option value="biografi" <?php echo ($current_cat === 'biografi') ? 'selected' : ''; ?>>Biografi Tokoh Pahlawan</option>
            <option value="monumen" <?php echo ($current_cat === 'monumen') ? 'selected' : ''; ?>>Situs & Monumen Bersejarah</option>
            <option value="peristiwa" <?php echo ($current_cat === 'peristiwa') ? 'selected' : ''; ?>>Peristiwa & Tragedi Sejarah</option>
          </select>
        </div>
        
        <div class="form-group">
          <label>Isi Konten Utama</label>
          <textarea name="isi" class="form-control" placeholder="Tulis pembahasan sejarah lengkap di sini..." required><?php echo htmlspecialchars($artikel['isi'] ?? $artikel['konten'] ?? ''); ?></textarea>
        </div>
        
        <div style="display: flex; justify-content: flex-end; gap: 10px; margin-top: 10px; padding-top: 20px; border-top: 1px solid var(--border-color);">
          <a href="DashboardAdmin.php" style="display:inline-flex; align-items:center; gap:8px; padding:10px 20px; border-radius:8px; border:1px solid var(--border-color); color:var(--text-muted); font-size:14px; font-weight:600; text-decoration:none; transition:0.2s;">
            <i class="fas fa-times"></i> Batal
          </a>
          <button type="submit" class="btn-submit"><i class="fas fa-save"></i> Simpan Perubahan</button>
        </div>

      </form>
    </div>
  </div>
</body>
</html>