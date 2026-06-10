<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===================================================
// KONEKSI DATABASE (Wajib ditambahkan agar terhubung ke MySQL)
// ===================================================
require_once 'koneksi.php';


// ===================================================
// 1. KONFIGURASI QUERY PARAMETER RAHASIA ADMIN
// ===================================================
$keyword_rahasia = 'adminpahlawan'; 
$isAdminMode = false;

if (isset($_GET['akses']) && $_GET['akses'] === $keyword_rahasia) {
    $_SESSION['akses_form_admin'] = true;
}

if (isset($_SESSION['akses_form_admin']) && $_SESSION['akses_form_admin'] === true) {
    $isAdminMode = true;
}

if (isset($_GET['mode']) && $_GET['mode'] === 'user') {
    unset($_SESSION['akses_form_admin']);
    header("Location: " . $_SERVER['PHP_SELF']); 
    exit();
}

$url_admin_param = $isAdminMode ? '&akses=' . $keyword_rahasia : '';


// ===================================================
// 2. LOGIKA PERPINDAHAN TAB & FORM (MURNI PHP)
// ===================================================
$active_tab = 'login'; 

if (isset($_GET['tab'])) {
    if ($_GET['tab'] === 'forgot' && !$isAdminMode) {
        $active_tab = 'forgot'; 
    }
}


// ===================================================
// 3. LOGIKA PROSES VALIDASI FORM REAL DATABASE
// ===================================================
$error = null;
$success = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'login';
    $username = $_POST['username'] ?? ''; // Menampung input email / username dari form
    $password = $_POST['password'] ?? '';

    $active_tab = ($isAdminMode) ? 'login' : $action; 

    if ($action === 'login') {
        $tipe_login = $_POST['tipe_login'] ?? 'user';
        
        // --- PROSES LOGIN ADMIN (SUDAH MENYATU DI TABEL USERS) ---
        if ($tipe_login === 'admin' && $isAdminMode) {
            $input_admin = mysqli_real_escape_string($koneksi, $username);

            // Cari data admin langsung di tabel 'users' yang role-nya adalah admin
            $query = mysqli_query($koneksi, "SELECT * FROM users WHERE (email = '$input_admin' OR nama = '$input_admin') AND role = 'admin'");
            $dataAdmin = mysqli_fetch_assoc($query);

            // Cek password plain text (konsisten dengan DashboardAdmin & signup)
            if ($dataAdmin && $password === $dataAdmin['password']) {
                // Set session admin
                $_SESSION['admin_id']    = $dataAdmin['id'];
                $_SESSION['admin_name']  = $dataAdmin['nama'];
                $_SESSION['admin_email'] = $dataAdmin['email'];
                $_SESSION['theme']       = $dataAdmin['theme'] ?? 'light';

                // Catat waktu login & aktifkan status
                $id_admin = $dataAdmin['id'];
                mysqli_query($koneksi, "UPDATE users SET terakhir_login = NOW(), status_aktif = 'aktif' WHERE id = $id_admin");

                unset($_SESSION['akses_form_admin']);
                header("Location: DashboardAdmin.php");
                exit();
            } else {
                $error = "Email/Username atau Password Admin salah!";
            }
        }
       // --- PROSES LOGIN USER BIASA / PEMBACA (DATABASE REAL) ---
        else {
            $input_user = mysqli_real_escape_string($koneksi, $username);

            // 1. Cari data user di database berdasarkan email atau nama yang role-nya 'pembaca' / 'user'
            $queryUser = mysqli_query($koneksi, "SELECT * FROM users WHERE (email = '$input_user' OR nama = '$input_user') AND role = 'user'");
            $dataUser = mysqli_fetch_assoc($queryUser);

            // 2. Cocokkan password teks biasa dari input dengan database
            if ($dataUser && $password === $dataUser['password']) {
                
                // Set session login untuk user biasa
                $_SESSION['user_logged_in'] = true;
                $_SESSION['user_id']        = $dataUser['id'];
                $_SESSION['user_name']      = $dataUser['nama'];
                
                // 3. UPDATE OTOMATIS: Catat waktu login dan ubah status menjadi aktif di database
                $id_user = $dataUser['id'];
                mysqli_query($koneksi, "UPDATE users SET terakhir_login = NOW(), status_aktif = 'aktif' WHERE id = $id_user");
                
                session_write_close(); // Amankan session sebelum pindah halaman
                
                // Alihkan ke halaman utama website pembaca
                header("Location: index.php");
                exit();
            } else {
                $error = "Email/Username atau Password User salah.";
            }
        }
    } 
    elseif ($action === 'forgot' && !$isAdminMode) {
        $email = $_POST['email'] ?? '';
        $success = "Link pemulihan kata sandi telah dikirim ke email: " . htmlspecialchars($email);
        $active_tab = 'login'; 
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>
        <?php 
          if($isAdminMode) echo 'Admin Portal - Jejak Pahlawan';
          elseif($active_tab === 'forgot') echo 'Reset Password - Jejak Pahlawan';
          else echo 'Welcome Back - Jejak Pahlawan';
        ?>
    </title>
    
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        :root {
          --bg-mobbin: #09090B;       
          --panel-input: #18181B;    
          --border-mobbin: #27272A;   
          --text-main: #FFFFFF;
          --text-muted: #A1A1AA;
          --accent-white: #FFFFFF;
          --error-color: #EF4444;
          --success-color: #10B981;
          --admin-color: #A855F7; 
        }

        * {
          margin: 0;
          padding: 0;
          box-sizing: border-box;
        }

        body {
          font-family: 'Plus Jakarta Sans', sans-serif;
          background-color: var(--bg-mobbin);
          color: var(--text-main);
          min-height: 100vh;
          overflow: hidden;
        }

        .split-container {
          display: flex;
          width: 100vw;
          height: 100vh;
        }

        .left-auth-side {
          width: 50%;
          height: 100%;
          display: flex;
          flex-direction: column;
          justify-content: center;
          align-items: center;
          padding: 60px;
          overflow-y: auto;
        }

        .auth-card {
          width: 100%;
          max-width: 400px;
        }

        .brand-logo {
          font-size: 24px;
          color: var(--text-main);
          margin-bottom: 32px;
          text-align: center;
        }

        .auth-card h2 {
          font-size: 32px;
          font-weight: 700;
          letter-spacing: -0.03em;
          margin-bottom: 32px;
          text-align: center;
        }

        .tab-control {
          display: flex;
          background-color: #121214;
          border: 1px solid var(--border-mobbin);
          padding: 4px;
          border-radius: 99px;
          margin-bottom: 28px;
        }

        .tab-btn {
          flex: 1;
          padding: 12px 0;
          color: var(--text-muted);
          font-size: 14px;
          font-weight: 600;
          text-decoration: none; 
          text-align: center;
          border-radius: 99px;
          transition: all 0.2s ease;
        }

        .tab-btn.active {
          color: #000000;
          background-color: var(--accent-white);
        }

        .auth-form {
          display: none;
        }

        .auth-form.active {
          display: block;
        }

        .form-group {
          margin-bottom: 20px;
          position: relative;
        }

        .form-group label {
          display: block;
          font-size: 14px;
          color: var(--text-muted);
          margin-bottom: 8px;
          font-weight: 500;
        }

        /* Kontainer khusus untuk link lupa sandi di bawah input */
        .forgot-container {
          text-align: right;
          margin-top: 8px;
        }

        .forgot-link {
          font-size: 13px;
          color: var(--text-muted);
          text-decoration: none;
          transition: color 0.2s ease;
        }

        .forgot-link:hover {
          color: var(--text-main);
        }

        input {
          width: 100%;
          padding: 14px 16px;
          background-color: var(--panel-input);
          border: 1px solid var(--border-mobbin);
          border-radius: 12px;
          font-family: inherit;
          font-size: 14px;
          color: var(--text-main);
          outline: none;
          transition: all 0.2s ease;
        }

        input:focus {
          border-color: #52525B;
          background-color: #202024;
        }

        .btn-primary {
          width: 100%;
          padding: 14px;
          background-color: var(--accent-white);
          color: #000000;
          border: none;
          border-radius: 12px;
          font-family: inherit;
          font-size: 14px;
          font-weight: 600;
          cursor: pointer;
          transition: opacity 0.2s ease;
          margin-top: 12px;
        }

        .btn-primary:hover {
          opacity: 0.9;
        }

        .btn-admin {
          background-color: var(--admin-color);
          color: white;
        }

        .auth-footer {
          margin-top: 28px;
          font-size: 13px;
          color: var(--text-muted);
          line-height: 1.6;
          text-align: center;
        }

        .auth-footer a {
          color: var(--text-main);
          text-decoration: none;
        }

        .tab-control {
          border-bottom: 1px solid #3F3F46;
        }

        .admin-badge {
          background: rgba(168, 85, 247, 0.1);
          border: 1px solid rgba(168, 85, 247, 0.3);
          color: #C084FC;
          padding: 12px;
          border-radius: 12px;
          font-size: 13px;
          margin-bottom: 24px;
          text-align: center;
          font-weight: 500;
        }

        .right-collage-side {
          width: 50%;
          height: 100%;
          background-color: var(--bg-mobbin); 
          position: relative;
          overflow: hidden;
        }

        .collage-backdrop {
          width: 100%;
          height: 100%;
          object-fit: cover;
          opacity: 0.45; 
          filter: grayscale(100%) contrast(110%); 
        }

        .right-collage-side::after {
          content: '';
          position: absolute;
          top: 0; left: 0; width: 100%; height: 100%;
          background: linear-gradient(to right, 
            var(--bg-mobbin) 0%, 
            rgba(9, 9, 11, 0.6) 20%, 
            rgba(9, 9, 11, 0) 60%
          );
          pointer-events: none;
        }

        .status-msg {
          padding: 12px 14px;
          border-radius: 10px;
          font-size: 13px;
          margin-bottom: 20px;
          display: flex;
          align-items: center;
          gap: 8px;
        }
        .status-msg.error {
          background-color: rgba(239, 68, 68, 0.1);
          border: 1px solid rgba(239, 68, 68, 0.2);
          color: var(--error-color);
        }
        .status-msg.success {
          background-color: rgba(16, 185, 129, 0.1);
          border: 1px solid rgba(16, 185, 129, 0.2);
          color: var(--success-color);
        }

        @media (max-width: 992px) {
          .left-auth-side { width: 100%; padding: 30px; }
          .right-collage-side { display: none; }
        }
    </style>
</head>
<body>

  <div class="split-container">
    
    <!-- SISI KIRI: AREA FORM -->
    <div class="left-auth-side">
      <div class="auth-card">
        
        <div class="brand-logo">
            <i class="fa-solid fa-compass" style="color: #6366F1;"></i>
        </div>

        <h2>
          <?php 
            if($isAdminMode) {
                echo "Admin Portal";
            } else {
                if ($active_tab === 'login') echo 'Welcome back';
                elseif ($active_tab === 'forgot') echo 'Reset your password';
            }
          ?>
        </h2>

        <?php if ($error): ?>
            <div class="status-msg error"><i class="fas fa-circle-exclamation"></i> <?= $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="status-msg success"><i class="fas fa-circle-check"></i> <?= $success; ?></div>
        <?php endif; ?>

        <!-- PILIHAN TAB HANYA AKAN MUNCUL JIKA USER NORMAL DAN BUKAN FORM FORGOT -->
        <?php if (!$isAdminMode && $active_tab !== 'forgot'): ?>
          <div class="tab-control">
            <a href="?tab=login" class="tab-btn <?= $active_tab === 'login' ? 'active' : ''; ?>">Log in</a>
            <a href="signup.php" class="tab-btn">Sign up</a>
          </div>
        <?php endif; ?>

        <!-- ================= FORM LOGIN (USER / ADMIN) ================= -->
        <form id="form-login" class="auth-form <?= $active_tab === 'login' ? 'active' : ''; ?>" action="" method="POST">
          <input type="hidden" name="action" value="login">
          <input type="hidden" name="tipe_login" value="<?= $isAdminMode ? 'admin' : 'user'; ?>">

          <div class="form-group">
            <label><?= $isAdminMode ? 'Username Admin' : 'Username / Email'; ?></label>
            <input type="text" name="username" placeholder="<?= $isAdminMode ? 'Masukkan id admin rahasia' : 'Masukkan username kamu'; ?>" required autocomplete="off">
          </div>

          <div class="form-group">
            <label>Kata Sandi</label>
            <input type="password" name="password" placeholder="Masukkan kata sandi" required>
            
            <!-- SEKARANG DIPINDAHKAN DI BAWAH INPUT SECARA RATA KANAN (HANYA UNTUK USER) -->
            <?php if (!$isAdminMode): ?>
              <div class="forgot-container">
                <a href="?tab=forgot" class="forgot-link">Lupa kode sandi?</a>
              </div>
            <?php endif; ?>
          </div>

          <button type="submit" class="btn-primary <?= $isAdminMode ? 'btn-admin' : ''; ?>">
            <?= $isAdminMode ? 'Masuk' : 'Continue'; ?>
          </button>
        </form>

        <!-- ================= FORM LUPA KODE SANDI (FORGOT) ================= -->
        <?php if (!$isAdminMode): ?>
          <form id="form-forgot" class="auth-form <?= $active_tab === 'forgot' ? 'active' : ''; ?>" action="" method="POST">
            <input type="hidden" name="action" value="forgot">

            <div class="form-group">
              <label>Alamat Email Terdaftar</label>
              <input type="email" name="email" placeholder="Masukkan email akun kamu" required autocomplete="off">
            </div>

            <button type="submit" class="btn-primary">Send Reset Link</button>

            <div style="margin-top: 20px; text-align: center;">
                <a href="?tab=login" style="font-size: 13px; color: var(--text-muted); text-decoration: none;"><i class="fas fa-arrow-left"></i> Kembali ke Log in</a>
            </div>
          </form>
        <?php endif; ?>

        <div class="auth-footer">
          By continuing, you agree to Jejak Pahlawan's <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
          
          <?php if ($isAdminMode): ?>
            <div style="margin-top: 18px;">
                <a href="?mode=user" style="color: var(--text-muted); border: none;"><i class="fas fa-arrow-left"></i> Kembali ke Akses Pembaca</a>
            </div>
          <?php endif; ?>
        </div>

      </div>
    </div>

    <!-- SISI KANAN: PREVIEW HERO IMAGE -->
    <div class="right-collage-side">
      <img src="images/soekarnohatta.jpeg" alt="Platform Showcase Kolase" class="collage-backdrop">
    </div>

  </div>

</body>
</html>