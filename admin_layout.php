<?php
// ============================================================
// admin_layout.php — Bootstrap bersama untuk semua halaman admin
// Di-require di AWAL setiap file admin (DashboardAdmin.php,
// pengelola_artikel.php, data_user.php, dst.)
//
// Setiap file yang me-require file ini WAJIB mendefinisikan:
//   $page_title  = 'Judul halaman';   (untuk <title>)
//   $active_menu = 'dashboard';       (key menu sidebar yang aktif)
// ============================================================

session_start();
require_once 'koneksi.php';
date_default_timezone_set('Asia/Jakarta');

// --- Cek login ---
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// --- Ambil data admin ---
$admin_id = (int)$_SESSION['admin_id'];

$stmtAdmin = mysqli_prepare($koneksi, "SELECT * FROM users WHERE id = ? AND role = 'admin'");
mysqli_stmt_bind_param($stmtAdmin, "i", $admin_id);
mysqli_stmt_execute($stmtAdmin);
$dataAdmin = mysqli_fetch_assoc(mysqli_stmt_get_result($stmtAdmin));

if (!$dataAdmin) { header("Location: logout.php"); exit(); }

$_SESSION['admin_name']   = $dataAdmin['nama'];
$_SESSION['admin_email']  = $dataAdmin['email'];
$_SESSION['admin_avatar'] = $dataAdmin['avatar'] ?? 'default.png';
$_SESSION['theme']        = $dataAdmin['theme'] ?? 'light';

$stmtAktif = mysqli_prepare($koneksi, "UPDATE users SET status_aktif = 'aktif' WHERE id = ?");
mysqli_stmt_bind_param($stmtAktif, "i", $admin_id);
mysqli_stmt_execute($stmtAktif);

// --- Ambil maintenance ---
$qSet = mysqli_query($koneksi, "SELECT setting_value FROM settings WHERE setting_key = 'maintenance_mode'");
$dSet = mysqli_fetch_assoc($qSet);
$_SESSION['maintenance_mode'] = ($dSet['setting_value'] === '1');

// ============================================================
// FUNGSI RENDER SIDEBAR + HEADER (dipanggil dari setiap file)
// $current = key menu yang sedang aktif, misal 'dashboard'
// $page_heading = teks judul di header, misal 'Dashboard'
// $show_clock = true hanya di halaman dashboard
// ============================================================
function renderAdminLayout($current, $page_heading, $show_clock = false, $clock_text = '') {
    $menus = [
        'dashboard'         => ['icon' => 'fa-th-large',  'label' => 'Dashboard'],
        'pengelola-artikel' => ['icon' => 'fa-edit',       'label' => 'Pengelola Artikel'],
        'data-user'         => ['icon' => 'fa-users',      'label' => 'Data User'],
        'laporan-user'      => ['icon' => 'fa-flag',       'label' => 'Laporan User'],
        'access-request'    => ['icon' => 'fa-key',        'label' => 'Access Request'],
        'settings'          => ['icon' => 'fa-cog',        'label' => 'Pengaturan'],
    ];
    $file_map = [
        'dashboard'         => 'DashboardAdmin.php',
        'pengelola-artikel' => 'pengelola_artikel.php',
        'data-user'         => 'data_user.php',
        'laporan-user'      => 'laporan_user.php',
        'access-request'    => 'access_request.php',
        'settings'          => 'settings.php',
    ];
?>
  <div class="sidebar">
    <div class="sidebar-brand">
      <h2><i class="fas fa-compass"></i> <span>Jejak Pahlawan</span></h2>
    </div>
    <ul class="sidebar-menu">
      <?php foreach ($menus as $key => $m):
        $isActive = ($current === $key) ? 'active' : '';
        $href = $file_map[$key] ?? '#';
      ?>
        <li>
          <a href="<?php echo $href; ?>" class="sidebar-btn <?php echo $isActive; ?>" style="text-decoration:none;">
            <i class="fas <?php echo $m['icon']; ?>"></i>
            <span><?php echo $m['label']; ?></span>
          </a>
        </li>
      <?php endforeach; ?>
      <li>
        <a href="#modal-logout" class="sidebar-btn" style="text-decoration: none;">
          <i class="fas fa-sign-out-alt"></i> <span>Keluar</span>
        </a>
      </li>
    </ul>
  </div>

  <div class="main-content">
    <header>
      <div class="header-title-area">
        <h2><?php echo htmlspecialchars($page_heading); ?></h2>
        <?php if ($show_clock && $clock_text): ?>
          <div class="live-clock">
            <i class="far fa-clock"></i>
            <span><?php echo $clock_text; ?></span>
          </div>
        <?php endif; ?>
      </div>
      <div class="header-right-area">
        <div class="user-wrapper" onclick="window.location='profil_admin.php';" style="cursor:pointer;">
          <img src="<?php echo $_SESSION['admin_avatar']; ?>" id="header-avatar" alt="Admin">
          <div>
            <h4><?php echo $_SESSION['admin_name']; ?></h4>
            <small>Admin</small>
          </div>
        </div>
      </div>
    </header>
<?php
} // end function renderAdminLayout

// ============================================================
// FUNGSI RENDER MODAL LOGOUT (dipanggil sebelum </body>)
// ============================================================
function renderModals() {
?>
  <div class="modal-overlay" id="modal-logout">
    <div class="modal-card" style="text-align: center;">
      <div class="modal-title" style="justify-content: center; color: #dc3545;">
        <i class="fas fa-exclamation-triangle"></i> Konfirmasi Keluar
      </div>
      <p style="color: #6c757d; margin: 15px 0 25px 0; font-size: 14px; line-height: 1.5;">
        Apakah Anda yakin ingin keluar dari Dashboard Admin <br><strong>Jejak Pahlawan</strong>?
      </p>
      <div class="modal-actions" style="justify-content: center; gap: 12px;">
        <a href="#" class="btn-secondary" style="text-decoration: none; padding: 10px 24px;">Batal</a>
        <a href="logout.php" class="btn-primary" style="background: #dc3545; border-color: #dc3545; text-decoration: none; padding: 10px 24px;">
          Ya, Keluar
        </a>
      </div>
    </div>
  </div>
  <div class="modal-overlay" id="modal-password">
    <div class="modal-card">
      <div class="modal-title"><i class="fas fa-key"></i> Ubah Kata Sandi Admin</div>
      <form method="POST" action="">
        <input type="hidden" name="action" value="change_password">
        <div class="form-group">
          <label>Password Lama</label>
          <input type="password" name="old_password" placeholder="Masukkan password lama" required>
        </div>
        <div class="form-group">
          <label>Password Baru</label>
          <input type="password" name="new_password" placeholder="Minimal 6 karakter" required>
        </div>
        <div class="form-group">
          <label>Konfirmasi Password Baru</label>
          <input type="password" name="confirm_password" placeholder="Ulangi password baru" required>
        </div>
        <div class="modal-actions">
          <a href="#" class="btn-secondary">Batal</a>
          <button type="submit" class="btn-primary">Simpan Password</button>
        </div>
      </form>
    </div>
  </div>
<?php
} // end function renderModals

// ============================================================
// FUNGSI CETAK <head> HTML (CSS lengkap dari aslinya)
// ============================================================
function renderHead($title) {
    $theme = $_SESSION['theme'] ?? 'light';
?>
<!DOCTYPE html>
<html lang="id" data-theme="<?php echo $theme; ?>">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title><?php echo htmlspecialchars($title); ?> - Jejak Pahlawan</title>
  <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
  <style>
    /* ===== VARIABEL WARNA (DEFAULT LIGHT MODE) ===== */
    :root {
      --bg-body: #f8fafc; --bg-sidebar: #ffffff; --card-bg: #ffffff;
      --text-main: #0f172a; --text-muted: #64748b;
      --accent: #4f46e5; --accent-light: #eef2ff;
      --border: #e2e8f0;
      --success: #10b981; --success-light: #ecfdf5;
      --danger: #ef4444; --danger-light: #fef2f2;
      --warning: #f59e0b;
    }
    /* ===== VARIABEL WARNA (DARK MODE) ===== */
    [data-theme="dark"] {
      --bg-body: #0f172a; --bg-sidebar: #1e293b; --card-bg: #1e293b;
      --text-main: #f8fafc; --text-muted: #94a3b8;
      --accent: #818cf8; --accent-light: #312e81;
      --border: #334155; --success-light: #064e3b; --danger-light: #7f1d1d;
    }
    * { margin: 0; padding: 0; box-sizing: border-box; }
    body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: var(--bg-body); color: var(--text-main); display: flex; min-height: 100vh; letter-spacing: -0.01em; }
    /* SIDEBAR */
    .sidebar { width: 260px; background-color: var(--bg-sidebar); border-right: 1px solid var(--border); display: flex; flex-direction: column; padding: 32px 24px; position: fixed; height: 100%; }
    .sidebar-brand h2 { font-size: 20px; font-weight: 700; margin-bottom: 40px; display: flex; align-items: center; gap: 10px; color: var(--text-main); }
    .sidebar-brand h2 i { color: var(--accent); }
    .sidebar-menu { list-style: none; }
    .sidebar-menu li { margin-bottom: 6px; }
    .sidebar-btn { width: 100%; background: none; border: none; color: var(--text-muted); font-family: inherit; font-size: 14px; font-weight: 500; display: flex; align-items: center; gap: 12px; padding: 12px 16px; border-radius: 10px; cursor: pointer; text-align: left; }
    .sidebar-btn:hover, .sidebar-btn.active { background-color: var(--accent-light); color: var(--accent); font-weight: 600; }
    /* MAIN */
    .main-content { margin-left: 260px; flex: 1; padding: 40px; }
    header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 32px; }
    .header-title-area { display: flex; flex-direction: column; gap: 4px; }
    header h2 { font-size: 24px; font-weight: 700; text-transform: capitalize; line-height: 1.2; }
    .live-clock { font-size: 13px; color: var(--text-muted); font-weight: 500; display: flex; align-items: center; gap: 6px; }
    .live-clock i { color: var(--accent); }
    .header-right-area { display: flex; align-items: center; gap: 20px; }
    .user-wrapper { display: flex; align-items: center; gap: 12px; cursor: pointer; padding: 6px 12px; border-radius: 12px; transition: 0.2s; }
    .user-wrapper:hover { background-color: var(--accent-light); }
    .user-wrapper img { border-radius: 50%; width: 40px; height: 40px; object-fit: cover; border: 2px solid var(--accent); }
    .user-wrapper h4 { font-size: 14px; font-weight: 600; }
    .user-wrapper small { color: var(--text-muted); font-size: 12px; display: block; }
    /* ALERT */
    .alert-banner { padding: 14px 20px; border-radius: 12px; margin-bottom: 24px; font-size: 14px; font-weight: 600; display: flex; align-items: center; gap: 10px; }
    .alert-banner.success { background-color: var(--success-light); color: var(--success); border: 1px solid var(--success); }
    .alert-banner.danger  { background-color: var(--danger-light);  color: var(--danger);  border: 1px solid var(--danger);  }
    /* CARDS */
    .cards-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 20px; margin-bottom: 32px; }
    .card-single { background: var(--card-bg); padding: 20px; border-radius: 16px; border: 1px solid var(--border); display: flex; justify-content: space-between; align-items: flex-start; }
    .card-single span { color: var(--text-muted); font-size: 13px; font-weight: 500; display: block; margin-bottom: 6px; }
    .card-single h1 { font-size: 26px; font-weight: 700; margin-bottom: 6px; }
    .card-single small { font-size: 11px; font-weight: 600; display: inline-flex; align-items: center; gap: 4px; padding: 2px 6px; border-radius: 6px; }
    .card-single small.success { background: var(--success-light); color: var(--success); }
    .card-icon { font-size: 16px; color: var(--accent); background: var(--accent-light); width: 38px; height: 38px; display: flex; align-items: center; justify-content: center; border-radius: 10px; }
    .recent-grid { display: grid; grid-template-columns: repeat(3, 1fr); gap: 24px; }
    .card { background: var(--card-bg); border-radius: 16px; border: 1px solid var(--border); padding: 24px; display: flex; flex-direction: column; }
    .card-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px; }
    .card-header h3 { font-size: 16px; font-weight: 700; }
    .filter-select { background: var(--accent-light); color: var(--accent); border: none; padding: 6px 12px; border-radius: 8px; font-family: inherit; font-size: 12px; font-weight: 600; outline: none; cursor: pointer; }
    /* GRAFIK BATANG */
    .php-bar-chart { display: flex; justify-content: space-between; align-items: flex-end; height: 200px; padding-top: 20px; border-bottom: 2px solid var(--border); }
    .chart-column { display: flex; flex-direction: column; align-items: center; flex: 1; height: 100%; justify-content: flex-end; gap: 8px; }
    .bar-pill { width: 60%; background: var(--accent); border-radius: 6px 6px 0 0; position: relative; min-height: 5px; }
    .bar-pill-value { position: absolute; top: -20px; left: 50%; transform: translateX(-50%); font-size: 10px; font-weight: 700; color: var(--text-muted); }
    .column-label { font-size: 11px; color: var(--text-muted); font-weight: 500; text-align: center; margin-top: 6px;}
    /* FORMS & INPUTS */
    .notes-form { display: flex; flex-direction: column; gap: 10px; margin-bottom: 16px; }
    .notes-form input[type="text"], .input-field input, .form-group input { padding: 12px 14px; border: 1px solid var(--border); border-radius: 10px; font-family: inherit; font-size: 13px; outline: none; background: var(--bg-body); color: var(--text-main); width: 100%; }
    .notes-form-row { display: flex; gap: 8px; }
    .notes-form input[type="date"] { flex: 1; padding: 8px 12px; border: 1px solid var(--border); border-radius: 10px; font-family: inherit; color: var(--text-main); background: var(--bg-body); }
    .btn-primary { background: var(--accent); color: white; border: none; padding: 10px 16px; border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
    .btn-primary:hover { background: #4338ca; }
    .btn-secondary { background: var(--border); color: var(--text-main); border: none; padding: 10px 16px; border-radius: 10px; font-family: inherit; font-size: 13px; font-weight: 600; cursor: pointer; display: inline-flex; align-items: center; gap: 8px; text-decoration: none; }
    .btn-secondary:hover { opacity: 0.9; }
    .notes-list { list-style: none; overflow-y: auto; max-height: 160px; }
    .note-item { display: flex; justify-content: space-between; align-items: center; padding: 10px 12px; background: var(--bg-body); border-radius: 10px; margin-bottom: 8px; border-left: 3px solid var(--accent); }
    .note-content h5 { font-size: 13px; font-weight: 600; }
    .note-content small { font-size: 11px; color: var(--text-muted); display: flex; align-items: center; gap: 4px; }
    .btn-delete { background: none; border: none; color: var(--text-muted); cursor: pointer; }
    .btn-delete:hover { color: var(--danger); }
    /* PROFIL */
    .profile-container { display: grid; grid-template-columns: 240px 1fr; gap: 32px; margin-top: 12px; }
    .profile-avatar-box { display: flex; flex-direction: column; align-items: center; text-align: center; }
    .profile-avatar-box img { width: 130px; height: 130px; border-radius: 50%; object-fit: cover; margin-bottom: 16px; border: 3px solid var(--accent); }
    .file-upload-btn { position: relative; overflow: hidden; display: inline-block; }
    .file-upload-btn input[type=file] { position: absolute; left: 0; top: 0; opacity: 0; cursor: pointer; }
    .form-group { margin-bottom: 16px; }
    .form-group label { display: block; font-size: 12px; font-weight: 600; color: var(--text-muted); margin-bottom: 6px; }
    /* MODAL */
    .modal-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.4); display: flex; align-items: center; justify-content: center; opacity: 0; pointer-events: none; transition: 0.3s ease; z-index: 9999; }
    .modal-overlay:target { opacity: 1; pointer-events: auto; }
    .modal-card { background: var(--card-bg); width: 440px; padding: 28px; border-radius: 16px; border: 1px solid var(--border); transform: scale(0.9); transition: 0.3s ease; }
    .modal-overlay:target .modal-card { transform: scale(1); }
    .modal-title { font-size: 16px; font-weight: 700; margin-bottom: 18px; display: flex; align-items: center; gap: 8px; }
    .modal-actions { display: flex; justify-content: flex-end; gap: 10px; margin-top: 20px; }
    /* THEME SWITCHER */
    .theme-switch-container { margin-top: 20px; display: flex; gap: 16px; }
    .theme-form { flex: 1; }
    .theme-btn { width: 100%; padding: 16px; border: 2px solid var(--border); background: var(--card-bg); color: var(--text-main); border-radius: 12px; cursor: pointer; font-family: inherit; font-weight: 600; font-size: 14px; display: flex; align-items: center; justify-content: center; gap: 10px; }
    .theme-btn:hover { border-color: var(--accent); }
    .theme-btn.active-theme { background: var(--accent-light); border-color: var(--accent); color: var(--accent); }
    /* ACTIVITY */
    .activity-list ul { list-style: none; }
    .activity-list li { position: relative; padding-left: 22px; margin-bottom: 16px; font-size: 13px; color: var(--text-muted); line-height: 1.4; }
    .activity-list li::before { content: ''; position: absolute; left: 0; top: 5px; width: 8px; height: 8px; border-radius: 50%; }
    .dot-orange::before { background: var(--warning); }
    .dot-red::before { background: var(--danger); }
    /* PLACEHOLDER & MAINTENANCE */
    .placeholder-card { background: var(--card-bg); padding: 30px; border-radius: 16px; border: 1px solid var(--border); margin-bottom: 24px; }
    .maintenance-box { display: flex; align-items: center; justify-content: space-between; background: var(--bg-body); padding: 20px; border-radius: 12px; border: 1px dashed var(--border); margin-top: 16px; }
    .badge-status { padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700; }
    .badge-status.off { background: var(--success-light); color: var(--success); }
    .badge-status.on  { background: var(--danger-light);  color: var(--danger); }
    .btn-toggle { padding: 8px 16px; border: none; border-radius: 8px; font-family: inherit; font-size: 12px; font-weight: 700; cursor: pointer; color: white; }
    .btn-toggle.on-btn  { background: var(--danger); }
    .btn-toggle.off-btn { background: var(--success); }
    /* LAPORAN TABLE */
    .laporan-table-container { width: 100%; overflow-x: auto; margin-top: 16px; }
    .laporan-table { width: 100%; border-collapse: collapse; text-align: left; }
    .laporan-table th, .laporan-table td { padding: 14px 16px; border-bottom: 1px solid var(--border); font-size: 13px; }
    .laporan-table th { font-weight: 700; color: var(--text-muted); background: var(--bg-body); text-transform: uppercase; font-size: 11px; letter-spacing: 0.05em; }
    .laporan-table tr:hover { background: rgba(0,0,0,0.01); }
    [data-theme="dark"] .laporan-table tr:hover { background: rgba(255,255,255,0.02); }
    .laporan-badge { display: inline-block; padding: 4px 8px; border-radius: 6px; font-size: 11px; font-weight: 700; }
    .laporan-badge.baru    { background: var(--accent-light); color: var(--accent); }
    .laporan-badge.penting { background: var(--danger-light); color: var(--danger); }
    .laporan-badge.biasa   { background: #fef3c7; color: #d97706; }
    [data-theme="dark"] .laporan-badge.biasa { background: #78350f; color: #fef3c7; }
    .laporan-isi-box { background: var(--bg-body); border-left: 3px solid var(--border); padding: 10px; border-radius: 0 8px 8px 0; margin-top: 6px; font-style: italic; color: var(--text-muted); }
  </style>
</head>
<body>
<?php
} // end function renderHead
