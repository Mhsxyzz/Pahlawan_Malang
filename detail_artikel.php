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

// Ambil data artikel dari database
$query = mysqli_query($koneksi, "SELECT * FROM artikel WHERE id = $id_artikel");
$artikel = mysqli_fetch_assoc($query);

if (!$artikel) {
    echo "<script>alert('Artikel tidak ditemukan!'); window.location='DashboardAdmin.php';</script>";
    exit();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Detail Artikel - <?php echo htmlspecialchars($artikel['judul']); ?></title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* ===================================================
       DETEKSI TEMA DINAMIS DARI SESSION DASHBOARD
       =================================================== */
    <?php if (isset($_SESSION['theme']) && $_SESSION['theme'] === 'dark'): ?>
    :root {
      --bg-main: #0f172a;       /* Gelap mendalam (Slate 900) */
      --card-bg: #1e293b;       /* Kartu gelap (Slate 800) */
      --text-main: #f8fafc;     /* Teks putih terang (Slate 50) */
      --text-muted: #94a3b8;    /* Teks abu-abu terang (Slate 400) */
      --border-color: #334155;  /* Border gelap (Slate 700) */
      --content-color: #cbd5e1; /* Warna isi teks artikel di mode gelap */
    }
    <?php else: ?>
    :root {
      --bg-main: #f8fafc;       /* Terang bersih (Slate 50) */
      --card-bg: #ffffff;       /* Kartu putih murni */
      --text-main: #0f172a;     /* Teks gelap pekat (Slate 900) */
      --text-muted: #64748b;    /* Teks abu-abu (Slate 500) */
      --border-color: #e2e8f0;  /* Border terang (Slate 200) */
      --content-color: #334155; /* Warna isi teks artikel di mode terang */
    }
    <?php endif; ?>

    :root {
      --accent: #3b82f6;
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
      max-width: 800px; 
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
    
    .article-card { 
      background: var(--card-bg); 
      border: 1px solid var(--border-color); 
      border-radius: 16px; 
      padding: 32px; 
      box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.05); 
      transition: background-color 0.3s, border-color 0.3s;
    }
    
    .meta-info { 
      display: flex; 
      gap: 16px; 
      font-size: 13px; 
      color: var(--text-muted); 
      margin-bottom: 16px; 
      font-weight: 500;
    }
    
    h1 { 
      font-size: 28px; 
      line-height: 1.4; 
      margin-bottom: 24px; 
      color: var(--text-main); 
      font-weight: 700;
    }
    
    /* GAYA UNTUK GAMBAR SAMPUL ARTIKEL */
    .article-image-container {
      width: 100%;
      max-height: 400px;
      overflow: hidden;
      border-radius: 12px;
      margin-bottom: 24px;
      border: 1px solid var(--border-color);
    }
    
    .article-image {
      width: 100%;
      height: 100%;
      object-fit: cover;
    }
    
    .article-content { 
      font-size: 16px; 
      line-height: 1.8; 
      color: var(--content-color); 
      white-space: pre-line; 
      transition: color 0.3s;
    }
  </style>
</head>
<body>
  <div class="container">
    <a href="DashboardAdmin.php" class="btn-back"><i class="fas fa-arrow-left"></i> Kembali ke Dashboard</a>
    
    <div class="article-card">
      
      <?php if (($artikel['status'] ?? '') === 'rejected'): ?>
        <div style="background: #fee2e2; color: #ef4444; padding: 14px 18px; border-radius: 12px; border: 1px solid rgba(239, 68, 68, 0.2); margin-bottom: 24px; font-size: 14px; line-height: 1.5; display: flex; align-items: flex-start; gap: 10px;">
          <i class="fas fa-exclamation-circle" style="margin-top: 3px; font-size: 16px;"></i>
          <div>
            <strong style="font-weight: 700;">Artikel ini Ditolak:</strong> 
            <span style="font-style: italic; color: #b91c1c;">
              "<?php echo !empty($artikel['alasan_tolak']) ? htmlspecialchars($artikel['alasan_tolak']) : 'Tidak ada alasan penolakan spesifik yang dicantumkan.'; ?>"
            </span>
          </div>
        </div>
      <?php endif; ?>

      <div class="meta-info">
        <span><i class="fas fa-tags"></i> Kategori: 
          <strong>
            <?php 
              $cat = $artikel['kategori'] ?? 'sejarah';
              if ($cat === 'biografi') echo 'Biografi Tokoh Pahlawan';
              elseif ($cat === 'monumen') echo 'Situs & Monumen Bersejarah';
              elseif ($cat === 'peristiwa') echo 'Peristiwa & Tragedi Sejarah';
              else echo htmlspecialchars($cat);
            ?>
          </strong>
        </span>
        <span>|</span>
        <span><i class="far fa-eye"></i> <?php echo number_format($artikel['views'] ?? 0); ?> Dilihat</span>
      </div>
      
      <h1><?php echo htmlspecialchars($artikel['judul']); ?></h1>
      
      <?php if (!empty($artikel['gambar']) && file_exists($artikel['gambar'])): ?>
        <div class="article-image-container">
          <img src="<?php echo htmlspecialchars($artikel['gambar']); ?>" alt="<?php echo htmlspecialchars($artikel['judul']); ?>" class="article-image">
        </div>
      <?php endif; ?>

      <div class="article-content">
        <?php echo htmlspecialchars($artikel['isi'] ?? $artikel['konten'] ?? 'Konten kosong.'); ?>
      </div>
    </div>
  </div>
</body>
</html>