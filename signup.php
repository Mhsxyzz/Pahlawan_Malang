<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// ===================================================
// KONEKSI DATABASE (Wajib ditambahkan agar terhubung ke MySQL)
// ===================================================
require_once 'koneksi.php';


// ===================================================
// LOGIKA PROSES SIGNUP
// ===================================================
$error = null;
$success = null;
$active_tab = 'signup';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? 'signup';
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';

    // --- PROSES DAFTAR AKUN BARU (SIGNUP) ---
    if ($action === 'signup') {
        $nama_pendaftar = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['username'] ?? $_POST['nama'] ?? '')));
        $email = mysqli_real_escape_string($koneksi, $_POST['email'] ?? '');
        $confirm_password = $_POST['confirm_password'] ?? '';

        if ($password !== $confirm_password) {
            $error = "Konfirmasi kata sandi tidak cocok.";
        } else {
            // Cek apakah email sudah terdaftar sebelumnya
            $cekEmail = mysqli_query($koneksi, "SELECT * FROM users WHERE email = '$email'");
            if (mysqli_num_rows($cekEmail) > 0) {
                $error = "Email sudah terdaftar! Gunakan email lain.";
            } else {
                // Masukkan user baru ke database, default status langsung 'aktif' karena baru mendaftar & login pertama
                $queryRegister = mysqli_query($koneksi, "INSERT INTO users (nama, email, password, role, status_aktif, terakhir_login) VALUES ('$nama_pendaftar', '$email', '$password', 'user', 'aktif', NOW())");
                
                if ($queryRegister) {
                    $success = "Akun berhasil didaftarkan! Silakan masuk menggunakan akun baru.";
                    $active_tab = 'login'; 
                } else {
                    $error = "Gagal mendaftarkan akun: " . mysqli_error($koneksi);
                }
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
    <title>Welcome Back - Jejak Pahlawan</title>
    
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
            if ($active_tab === 'signup') echo 'Create your account';
          ?>
        </h2>

        <?php if ($error): ?>
            <div class="status-msg error"><i class="fas fa-circle-exclamation"></i> <?= $error; ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="status-msg success"><i class="fas fa-circle-check"></i> <?= $success; ?></div>
        <?php endif; ?>

        <!-- TAB: Log in mengarah ke login.php, Sign up aktif di sini -->
        <div class="tab-control">
          <a href="login.php" class="tab-btn">Log in</a>
          <a href="signup.php" class="tab-btn <?= $active_tab === 'signup' ? 'active' : ''; ?>">Sign up</a>
        </div>

        <!-- ================= FORM SIGNUP ================= -->
        <form id="form-signup" class="auth-form <?= $active_tab === 'signup' ? 'active' : ''; ?>" action="" method="POST">
          <input type="hidden" name="action" value="signup">

          <div class="form-group">
            <label>Alamat Email</label>
            <input type="email" name="email" placeholder="contoh@email.com" required autocomplete="off">
          </div>

          <div class="form-group">
            <label>Username</label>
            <input type="text" name="username" placeholder="Username baru" required autocomplete="off">
          </div>

          <div class="form-group">
            <label>Kata Sandi</label>
            <input type="password" name="password" placeholder="Minimal 8 karakter" required>
          </div>

          <div class="form-group">
            <label>Ulangi Kata Sandi</label>
            <input type="password" name="confirm_password" placeholder="Konfirmasi kata sandi" required>
          </div>

          <button type="submit" class="btn-primary">Create Account</button>
        </form>

        <div class="auth-footer">
          By continuing, you agree to Jejak Pahlawan's <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>.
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