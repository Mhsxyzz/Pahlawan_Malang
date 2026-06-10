<?php
// ============================================================
// detail_artikel_penulis.php — Halaman Detail Artikel (Penulis)
// ============================================================
require_once 'penulis_guard.php';

// ===================================================
// KEAMANAN: CEK ID & KEPEMILIKAN ARTIKEL
// ===================================================
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: DashboardPenulis.php"); exit();
}

$id_artikel = (int)$_GET['id'];

// Pastikan artikel ini milik penulis yang login
$query   = mysqli_query($koneksi, "SELECT * FROM artikel WHERE id = $id_artikel AND id_penulis = $user_id");
$artikel = mysqli_fetch_assoc($query);

if (!$artikel) {
    $_SESSION['alert_type']    = 'danger';
    $_SESSION['alert_message'] = 'Artikel tidak ditemukan atau bukan milik Anda!';
    header("Location: DashboardPenulis.php"); exit();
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
    <?php if (isset($_SESSION['theme']) && $_SESSION['theme'] === 'dark'): ?>
    :root {
      --bg-main: #0f172a;
      --card-bg: #1e293b;
      --text-main: #f8fafc;
      --text-muted: #94a3b8;
      --border-color: #334155;
      --content-color: #cbd5e1;
    }
    <?php else: ?>
    :root {
      --bg-main: #f8fafc;
      --card-bg: #ffffff;
      --text-main: #0f172a;
      --text-muted: #64748b;
      --border-color: #e2e8f0;
      --content-color: #334155;
    }
    <?php endif; ?>

    :root { --accent: #4f46e5; }

    * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; }

    body {
      background-color: var(--bg-main);
      color: var(--text-main);
      padding: 40px 20px;
      display: flex;
      justify-content: center;
      transition: background-color 0.3s, color 0.3s;
    }

    .container { width: 100%; max-width: 800px; }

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
    .btn-back:hover { color: var(--accent); }

    .article-card {
      background: var(--card-bg);
      border: 1px solid var(--border-color);
      border-radius: 16px;
      padding: 32px;
      box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
      transition: background-color 0.3s, border-color 0.3s;
    }

    .meta-info {
      display: flex;
      gap: 16px;
      flex-wrap: wrap;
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

    .article-image-container {
      width: 100%;
      max-height: 400px;
      overflow: hidden;
      border-radius: 12px;
      margin-bottom: 24px;
      border: 1px solid var(--border-color);
    }
    .article-image { width: 100%; height: 100%; object-fit: cover; }

    .article-content {
      font-size: 16px;
      line-height: 1.8;
      color: var(--content-color);
      white-space: pre-line;
      transition: color 0.3s;
    }

    .btn-action {
      display: inline-flex;
      align-items: center;
      gap: 8px;
      padding: 10px 18px;
      border-radius: 10px;
      font-size: 13px;
      font-weight: 600;
      text-decoration: none;
      cursor: pointer;
      border: none;
      transition: opacity 0.2s;
    }
    .btn-action:hover { opacity: 0.85; }
    .btn-secondary { background: var(--border-color); color: var(--text-main); }
    .btn-primary   { background: var(--accent); color: #fff; }
    .btn-disabled  { background: var(--accent); color: #fff; opacity: .4; cursor: not-allowed; }
  </style>
</head>
<body>
  <div class="container">
    <a href="DashboardPenulis.php" class="btn-back">
      <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
    </a>

    <div class="article-card">

      <!-- BANNER STATUS -->
      <?php if (($artikel['status'] ?? '') === 'rejected'): ?>
        <div style="background:#fee2e2;color:#ef4444;padding:14px 18px;border-radius:12px;border:1px solid rgba(239,68,68,.2);margin-bottom:24px;font-size:14px;line-height:1.5;display:flex;align-items:flex-start;gap:10px;">
          <i class="fas fa-exclamation-circle" style="margin-top:3px;font-size:16px;"></i>
          <div>
            <strong style="font-weight:700;">Artikel ini Ditolak:</strong>
            <span style="font-style:italic;color:#b91c1c;">
              "<?php echo !empty($artikel['alasan_tolak']) ? htmlspecialchars($artikel['alasan_tolak']) : 'Tidak ada alasan penolakan spesifik yang dicantumkan.'; ?>"
            </span>
          </div>
        </div>
      <?php elseif (($artikel['status'] ?? '') === 'published'): ?>
        <div style="background:#ecfdf5;color:#10b981;padding:14px 18px;border-radius:12px;border:1px solid rgba(16,185,129,.2);margin-bottom:24px;font-size:14px;display:flex;align-items:center;gap:10px;">
          <i class="fas fa-check-circle" style="font-size:16px;"></i>
          <strong>Artikel ini telah disetujui dan dipublikasikan.</strong>
        </div>
      <?php else: ?>
        <div style="background:#eef2ff;color:#4f46e5;padding:14px 18px;border-radius:12px;border:1px solid rgba(79,70,229,.2);margin-bottom:24px;font-size:14px;display:flex;align-items:center;gap:10px;">
          <i class="fas fa-hourglass-half" style="font-size:16px;"></i>
          <strong>Artikel ini sedang menunggu review dari admin.</strong>
        </div>
      <?php endif; ?>

      <!-- META INFO -->
      <div class="meta-info">
        <span>
          <i class="fas fa-tags"></i> Kategori:
          <strong>
            <?php
              $cat = $artikel['kategori'] ?? '';
              if ($cat === 'biografi')      echo 'Biografi Tokoh Pahlawan';
              elseif ($cat === 'monumen')   echo 'Situs & Monumen Bersejarah';
              elseif ($cat === 'peristiwa') echo 'Peristiwa & Tragedi Sejarah';
              else                          echo htmlspecialchars($cat ?: '-');
            ?>
          </strong>
        </span>
        <span>|</span>
        <span><i class="far fa-calendar-alt"></i> <?php echo date('d M Y', strtotime($artikel['created_at'] ?? 'now')); ?></span>
        <span>|</span>
        <span><i class="far fa-eye"></i> <?php echo number_format($artikel['views'] ?? 0); ?> Dilihat</span>
      </div>

      <!-- JUDUL -->
      <h1><?php echo htmlspecialchars($artikel['judul']); ?></h1>

      <!-- GAMBAR SAMPUL -->
      <?php if (!empty($artikel['gambar']) && file_exists($artikel['gambar'])): ?>
        <div class="article-image-container">
          <img src="<?php echo htmlspecialchars($artikel['gambar']); ?>"
               alt="<?php echo htmlspecialchars($artikel['judul']); ?>"
               class="article-image">
        </div>
      <?php endif; ?>

      <!-- ISI ARTIKEL -->
      <div class="article-content">
        <?php echo htmlspecialchars($artikel['isi'] ?? $artikel['konten'] ?? 'Konten kosong.'); ?>
      </div>

    </div>
  </div>
</body>
</html>