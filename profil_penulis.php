<?php
// ============================================================
// profil_penulis.php — Halaman Profil & Keamanan Akun Penulis
// ============================================================
require_once 'penulis_guard.php';

// ===================================================
// LOGIKA POST
// ===================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- UPDATE PROFIL & FOTO -----
    if ($action === 'update_profile') {
        $nama  = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['nama']  ?? '')));
        $email = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['email'] ?? '')));
        $avatar_sql = '';

        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $ext     = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            $allowed = ['jpg', 'jpeg', 'png'];
            if (in_array($ext, $allowed)) {
                $nama_file_baru = 'uploads/avatar_' . $user_id . '_' . time() . '.' . $ext;
                if (!is_dir('uploads/')) mkdir('uploads/', 0777, true);
                if (move_uploaded_file($_FILES['avatar']['tmp_name'], $nama_file_baru)) {
                    // Hapus foto lama jika ada
                    if (!empty($dataUser['avatar']) && file_exists($dataUser['avatar'])) {
                        unlink($dataUser['avatar']);
                    }
                    $avatar_sql = ", avatar = '$nama_file_baru'";
                    $path_avatar = $nama_file_baru; // update path lokal
                }
            }
        }

        mysqli_query($koneksi, "UPDATE users SET nama = '$nama', email = '$email' $avatar_sql WHERE id = $user_id");

        $_SESSION['alert_type']    = 'success';
        $_SESSION['alert_message'] = 'Profil kontributor berhasil diperbarui!';
        header("Location: profil_penulis.php"); exit();
    }

    // ----- GANTI PASSWORD -----
    if ($action === 'change_password') {
        $old_pwd     = $_POST['old_password']    ?? '';
        $new_pwd     = $_POST['new_password']    ?? '';
        $confirm_pwd = $_POST['confirm_password'] ?? '';

        $pwd_match = ($old_pwd === $dataUser['password']) || password_verify($old_pwd, $dataUser['password']);

        if (!$pwd_match) {
            $_SESSION['alert_type']    = 'danger';
            $_SESSION['alert_message'] = 'Gagal! Kata sandi lama Anda salah.';
        } elseif (strlen($new_pwd) < 6) {
            $_SESSION['alert_type']    = 'danger';
            $_SESSION['alert_message'] = 'Gagal! Kata sandi baru minimal 6 karakter.';
        } elseif ($new_pwd !== $confirm_pwd) {
            $_SESSION['alert_type']    = 'danger';
            $_SESSION['alert_message'] = 'Gagal! Konfirmasi kata sandi baru tidak cocok.';
        } else {
            $hashed_pwd = password_hash($new_pwd, PASSWORD_DEFAULT);
            $stmt = mysqli_prepare($koneksi, "UPDATE users SET password = ? WHERE id = ?");
            mysqli_stmt_bind_param($stmt, "si", $hashed_pwd, $user_id);
            mysqli_stmt_execute($stmt);
            $_SESSION['alert_type']    = 'success';
            $_SESSION['alert_message'] = 'Kata sandi berhasil diperbarui!';
        }
        header("Location: profil_penulis.php"); exit();
    }
}

// Re-ambil alert dari session setelah redirect
$alert_type    = $_SESSION['alert_type']    ?? '';
$alert_message = $_SESSION['alert_message'] ?? '';
unset($_SESSION['alert_type'], $_SESSION['alert_message']);

// ===================================================
// RENDER HTML
// ===================================================
render_penulis_shell('profil_penulis.php', 'Profil Saya', '', $alert_type, $alert_message);
?>

<!-- KARTU DATA DIRI -->
<div class="card" style="margin-bottom:24px;">
  <div class="card-header">
    <h3><i class="fas fa-user-cog" style="color:var(--accent);margin-right:6px;"></i> Data Diri Profil</h3>
  </div>
  <form method="POST" action="profil_penulis.php" enctype="multipart/form-data">
    <input type="hidden" name="action" value="update_profile">
    <div class="profile-container">

      <!-- FOTO PROFIL -->
      <div class="profile-avatar-box">
        <img src="<?= htmlspecialchars($path_avatar) ?>" alt="Avatar" id="preview-avatar">
        <div class="file-upload-btn" style="margin-top:4px;">
          <button type="button" class="btn-secondary" style="font-size:12px;padding:8px 12px;">
            <i class="fas fa-camera"></i> Ubah Foto
          </button>
          <input type="file" name="avatar" accept="image/*"
            onchange="document.getElementById('preview-avatar').src = window.URL.createObjectURL(this.files[0]); this.previousElementSibling.innerHTML = '<i class=\'fas fa-check\'></i> Terpilih';">
        </div>
      </div>

      <!-- FORM DATA -->
      <div>
        <div class="form-group">
          <label>Nama Lengkap</label>
          <input type="text" name="nama" value="<?= htmlspecialchars($dataUser['nama']) ?>" required>
        </div>
        <div class="form-group">
          <label>Alamat Email</label>
          <input type="email" name="email" value="<?= htmlspecialchars($dataUser['email']) ?>" required>
        </div>
        <button type="submit" class="btn-primary" style="margin-top:10px;">
          <i class="fas fa-save"></i> Simpan Perubahan
        </button>
      </div>

    </div>
  </form>
</div>

<!-- KARTU KEAMANAN AKUN / GANTI PASSWORD -->
<div class="card">
  <div class="card-header">
    <h3><i class="fas fa-shield-alt" style="color:#ef4444;margin-right:6px;"></i> Keamanan Akun</h3>
  </div>
  <form method="POST" action="profil_penulis.php">
    <input type="hidden" name="action" value="change_password">
    <div class="form-group">
      <label>Kata Sandi Lama</label>
      <input type="password" name="old_password" placeholder="Masukkan password lama Anda" required>
    </div>
    <div class="form-group">
      <label>Kata Sandi Baru</label>
      <input type="password" name="new_password" placeholder="Minimal 6 karakter baru" required>
    </div>
    <div class="form-group">
      <label>Konfirmasi Kata Sandi Baru</label>
      <input type="password" name="confirm_password" placeholder="Ulangi input kata sandi baru" required>
    </div>
    <button type="submit" class="btn-primary" style="background:#ef4444;margin-top:10px;">
      <i class="fas fa-key"></i> Perbarui Password
    </button>
  </form>
</div>

<?php render_penulis_footer(); ?>