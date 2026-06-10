<?php
// ============================================================
// penulis_guard.php
// Di-require di AWAL setiap file dashboard penulis.
// Berisi: cek login, ambil data user, sinkron session,
//         fungsi render_penulis_shell() & render_penulis_footer()
// ============================================================

if (session_status() === PHP_SESSION_NONE) session_start();
require_once 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// ----- CEK LOGIN -----
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

$user_id = (int)$_SESSION['admin_id'];

// ----- AMBIL DATA PENULIS -----
$queryUser = mysqli_query($koneksi, "SELECT * FROM users WHERE id = $user_id");
$dataUser  = mysqli_fetch_assoc($queryUser);

if (!$dataUser) {
    header("Location: logout.php");
    exit();
}

// ----- SINKRON TEMA -----
if (!isset($_SESSION['theme'])) {
    $_SESSION['theme'] = $dataUser['theme'] ?? 'light';
}

// ----- PATH AVATAR -----
$path_avatar = (!empty($dataUser['avatar']) && file_exists($dataUser['avatar']))
    ? $dataUser['avatar']
    : 'uploads/default-avatar.png';

// ----- AMBIL ALERT DARI SESSION (PRG PATTERN) -----
$alert_type    = $_SESSION['alert_type']    ?? '';
$alert_message = $_SESSION['alert_message'] ?? '';
unset($_SESSION['alert_type'], $_SESSION['alert_message']);

// ============================================================
// RENDER: <head> + CSS + SIDEBAR + HEADER
// ============================================================
function render_penulis_shell(string $active_file, string $page_title, string $waktu = '', string $alert_type = '', string $alert_message = ''): void {
    global $path_avatar, $dataUser;
    $theme = $_SESSION['theme'] ?? 'light';

    $menus = [
        'DashboardPenulis.php' => ['icon' => 'fa-chart-pie',  'label' => 'Dashboard'],
        'TambahArtikel.php'    => ['icon' => 'fa-pen-nib',    'label' => 'Tulis Artikel'],
        'artikel_saya.php'     => ['icon' => 'fa-book-open',  'label' => 'Artikel Saya'],
        // 'profil_penulis.php'   => ['icon' => 'fa-user-cog',   'label' => 'Profil Saya'],
        'settings_penulis.php' => ['icon' => 'fa-cog',        'label' => 'Pengaturan'],
    ];
    ?>
<!DOCTYPE html>
<html lang="id" data-theme="<?= $theme ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?= htmlspecialchars($page_title) ?> — Jejak Ruang</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* ===== VARIABEL WARNA LIGHT ===== */
    :root {
      --bg-body:#f8fafc; --bg-sidebar:#ffffff; --card-bg:#ffffff;
      --text-main:#0f172a; --text-muted:#64748b;
      --accent:#4f46e5; --accent-light:#eef2ff;
      --border:#e2e8f0;
      --success:#10b981; --success-light:#ecfdf5;
      --danger:#ef4444;  --danger-light:#fef2f2;
      --warning:#f59e0b;
    }
    /* ===== VARIABEL WARNA DARK ===== */
    [data-theme="dark"] {
      --bg-body:#0f172a; --bg-sidebar:#1e293b; --card-bg:#1e293b;
      --text-main:#f8fafc; --text-muted:#94a3b8;
      --accent:#818cf8; --accent-light:#312e81;
      --border:#334155;
      --success-light:#064e3b; --danger-light:#7f1d1d;
    }
    *{margin:0;padding:0;box-sizing:border-box;}
    body{font-family:'Plus Jakarta Sans',sans-serif;background:var(--bg-body);color:var(--text-main);display:flex;min-height:100vh;letter-spacing:-0.01em;}
    /* SIDEBAR */
    .sidebar{width:260px;background:var(--bg-sidebar);border-right:1px solid var(--border);display:flex;flex-direction:column;padding:32px 24px;position:fixed;height:100%;}
    .sidebar-brand h2{font-size:20px;font-weight:700;margin-bottom:40px;display:flex;align-items:center;gap:10px;color:var(--text-main);}
    .sidebar-brand h2 i{color:var(--accent);}
    .sidebar-menu{list-style:none;}
    .sidebar-menu li{margin-bottom:6px;}
    .sidebar-btn{width:100%;background:none;border:none;color:var(--text-muted);font-family:inherit;font-size:14px;font-weight:500;display:flex;align-items:center;gap:12px;padding:12px 16px;border-radius:10px;cursor:pointer;text-align:left;text-decoration:none;}
    .sidebar-btn:hover,.sidebar-btn.active{background:var(--accent-light);color:var(--accent);font-weight:600;}
    .sidebar-btn.danger{color:var(--danger);}
    .sidebar-btn.danger:hover{background:var(--danger-light);}
    /* MAIN */
    .main-content{margin-left:260px;flex:1;padding:40px;}
    header{display:flex;justify-content:space-between;align-items:center;margin-bottom:32px;}
    .header-title-area{display:flex;flex-direction:column;gap:4px;}
    header h2{font-size:24px;font-weight:700;text-transform:capitalize;line-height:1.2;}
    .live-clock{font-size:13px;color:var(--text-muted);font-weight:500;display:flex;align-items:center;gap:6px;}
    .live-clock i{color:var(--accent);}
    .header-right-area{display:flex;align-items:center;gap:20px;}
    .user-wrapper{display:flex;align-items:center;gap:12px;cursor:pointer;padding:6px 12px;border-radius:12px;transition:.2s;text-decoration:none;}
    .user-wrapper:hover{background:var(--accent-light);}
    .user-wrapper img{border-radius:50%;width:40px;height:40px;object-fit:cover;border:2px solid var(--accent);}
    .user-wrapper h4{font-size:14px;font-weight:600;color:var(--text-main);}
    .user-wrapper small{color:var(--text-muted);font-size:12px;display:block;}
    /* ALERT */
    .alert-banner{padding:14px 20px;border-radius:12px;margin-bottom:24px;font-size:14px;font-weight:600;display:flex;align-items:center;gap:10px;}
    .alert-banner.success{background:var(--success-light);color:var(--success);border:1px solid var(--success);}
    .alert-banner.danger{background:var(--danger-light);color:var(--danger);border:1px solid var(--danger);}
    /* CARDS */
    .cards-grid{display:grid;grid-template-columns:repeat(3,1fr);gap:20px;margin-bottom:32px;}
    .card-single{background:var(--card-bg);padding:20px;border-radius:16px;border:1px solid var(--border);display:flex;justify-content:space-between;align-items:flex-start;}
    .card-single span{color:var(--text-muted);font-size:13px;font-weight:500;display:block;margin-bottom:6px;}
    .card-single h1{font-size:26px;font-weight:700;margin-bottom:6px;}
    .card-icon{font-size:16px;color:var(--accent);background:var(--accent-light);width:38px;height:38px;display:flex;align-items:center;justify-content:center;border-radius:10px;}
    /* CARD KONTEN */
    .card{background:var(--card-bg);border-radius:16px;border:1px solid var(--border);padding:24px;display:flex;flex-direction:column;}
    .card-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;}
    .card-header h3{font-size:16px;font-weight:700;}
    /* TABEL */
    .laporan-table-container{width:100%;overflow-x:auto;margin-top:16px;}
    .laporan-table{width:100%;border-collapse:collapse;text-align:left;}
    .laporan-table th,.laporan-table td{padding:14px 16px;border-bottom:1px solid var(--border);font-size:13px;}
    .laporan-table th{font-weight:600;color:var(--text-muted);background:rgba(0,0,0,.01);}
    /* BADGE */
    .badge-status{padding:4px 10px;border-radius:20px;font-size:11px;font-weight:700;display:inline-block;}
    .badge-status.off{background:var(--success-light);color:var(--success);}
    .badge-status.on{background:#fffbeb;color:var(--warning);}
    .badge-status.rejected{background:var(--danger-light);color:var(--danger);}
    /* FORMS */
    .form-group{margin-bottom:16px;}
    .form-group label{display:block;font-size:12px;font-weight:600;color:var(--text-muted);margin-bottom:6px;}
    .form-group input,.form-group textarea,.form-group select{padding:12px 14px;border:1px solid var(--border);border-radius:10px;font-family:inherit;font-size:13px;outline:none;background:var(--bg-body);color:var(--text-main);width:100%;}
    .form-group input:focus,.form-group textarea:focus{border-color:var(--accent);}
    .form-group textarea{resize:vertical;}
    /* BUTTONS */
    .btn-primary{background:var(--accent);color:white;border:none;padding:10px 16px;border-radius:10px;font-family:inherit;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:8px;text-decoration:none;}
    .btn-primary:hover{background:#4338ca;}
    .btn-secondary{background:var(--border);color:var(--text-main);border:none;padding:10px 16px;border-radius:10px;font-family:inherit;font-size:13px;font-weight:600;cursor:pointer;display:inline-flex;align-items:center;gap:8px;text-decoration:none;}
    .btn-secondary:hover{opacity:.9;}
    /* PROFIL */
    .profile-container{display:grid;grid-template-columns:240px 1fr;gap:32px;margin-top:12px;}
    .profile-avatar-box{display:flex;flex-direction:column;align-items:center;text-align:center;}
    .profile-avatar-box img{width:130px;height:130px;border-radius:50%;object-fit:cover;margin-bottom:16px;border:3px solid var(--accent);}
    .file-upload-btn{position:relative;overflow:hidden;display:inline-block;}
    .file-upload-btn input[type=file]{position:absolute;left:0;top:0;opacity:0;cursor:pointer;}
    /* SETTINGS */
    .placeholder-card{background:var(--card-bg);padding:30px;border-radius:16px;border:1px solid var(--border);margin-bottom:24px;}
    .theme-switch-container{margin-top:20px;display:flex;gap:16px;}
    .theme-btn{padding:12px 24px;border-radius:10px;border:1px solid var(--border);background:var(--card-bg);color:var(--text-main);font-family:inherit;font-size:14px;font-weight:600;cursor:pointer;display:flex;align-items:center;gap:8px;transition:.2s;}
    .theme-btn:hover{background:var(--accent-light);color:var(--accent);}
    .theme-btn.active-theme{background:var(--accent);color:white;border-color:var(--accent);}
    /* MODAL */
    .modal-overlay{position:fixed;top:0;left:0;width:100%;height:100%;background:rgba(0,0,0,.4);display:flex;align-items:center;justify-content:center;opacity:0;pointer-events:none;transition:.3s ease;z-index:9999;}
    .modal-overlay:target{opacity:1;pointer-events:auto;}
    .modal-card{background:var(--card-bg);width:440px;padding:28px;border-radius:16px;border:1px solid var(--border);transform:scale(.9);transition:.3s ease;}
    .modal-overlay:target .modal-card{transform:scale(1);}
    .modal-title{font-size:16px;font-weight:700;margin-bottom:18px;display:flex;align-items:center;gap:8px;}
    .modal-actions{display:flex;justify-content:flex-end;gap:10px;margin-top:20px;}
  </style>
</head>
<body>

  <!-- ===== SIDEBAR ===== -->
  <aside class="sidebar">
    <div class="sidebar-brand">
      <h2><i class="fas fa-feather-alt"></i> <span>Jejak Ruang</span></h2>
    </div>
    <ul class="sidebar-menu">
      <?php foreach ($menus as $file => $info):
        $isActive = ($active_file === $file) ? 'active' : '';
      ?>
        <li>
          <a href="<?= $file ?>" class="sidebar-btn <?= $isActive ?>">
            <i class="fas <?= $info['icon'] ?>"></i>
            <span><?= $info['label'] ?></span>
          </a>
        </li>
      <?php endforeach; ?>
      <li style="margin-top:16px;">
        <a href="#modal-logout" class="sidebar-btn danger">
          <i class="fas fa-sign-out-alt"></i> <span>Keluar</span>
        </a>
      </li>
    </ul>
  </aside>

  <!-- ===== MAIN CONTENT ===== -->
  <main class="main-content">
    <header>
      <div class="header-title-area">
        <h2><?= htmlspecialchars($page_title) ?></h2>
        <?php if ($waktu): ?>
          <div class="live-clock"><i class="far fa-clock"></i> <span><?= $waktu ?></span></div>
        <?php endif; ?>
      </div>
      <div class="header-right-area">
        <a href="profil_penulis.php" class="user-wrapper">
          <img src="<?= htmlspecialchars($path_avatar) ?>" alt="Avatar">
          <div>
            <h4><?= htmlspecialchars($dataUser['nama']) ?></h4>
            <small>Kontributor Penulis</small>
          </div>
        </a>
      </div>
    </header>

    <?php if (!empty($alert_message)): ?>
      <div class="alert-banner <?= $alert_type ?>">
        <i class="fas <?= $alert_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
        <?= htmlspecialchars($alert_message) ?>
      </div>
    <?php endif; ?>

    <?php
}

// ============================================================
// RENDER: MODAL LOGOUT + TUTUP BODY
// ============================================================
function render_penulis_footer(): void {
    ?>
  </main>

  <!-- MODAL LOGOUT -->
  <div class="modal-overlay" id="modal-logout">
    <div class="modal-card">
      <div class="modal-title" style="justify-content:center;">
        <i class="fas fa-sign-out-alt"></i> Keluar dari Dashboard?
      </div>
      <p style="text-align:center;color:var(--text-muted);font-size:14px;margin-bottom:20px;">
        Apakah Anda yakin ingin mengakhiri sesi kontributor ini?
      </p>
      <div class="modal-actions" style="justify-content:center;gap:12px;">
        <a href="#" class="btn-secondary" style="text-decoration:none;padding:10px 24px;">Batal</a>
        <a href="logout.php" class="btn-primary" style="background:#dc3545;text-decoration:none;padding:10px 24px;">
          Ya, Keluar
        </a>
      </div>
    </div>
  </div>

</body>
</html>
    <?php
}