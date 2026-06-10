<?php
// ============================================================
// profil_admin.php — Kelola profil & ganti password admin
// ============================================================
require_once 'admin_layout.php';

// ===== LOGIKA POST =====
$alert_type = ''; $alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- UPDATE PROFIL -----
    if ($action === 'update_profile') {
        $nm    = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['admin_name']  ?? '')));
        $email = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['admin_email'] ?? '')));
        $avatar_sql = '';

        if (isset($_FILES['avatar']) && $_FILES['avatar']['error'] === UPLOAD_ERR_OK) {
            $ext     = strtolower(pathinfo($_FILES['avatar']['name'], PATHINFO_EXTENSION));
            $newFile = 'uploads/avatar_' . time() . '.' . $ext;
            if (!is_dir('uploads/')) mkdir('uploads/', 0777, true);
            if (move_uploaded_file($_FILES['avatar']['tmp_name'], $newFile)) {
                $_SESSION['admin_avatar'] = $newFile;
                $avatar_sql = ", avatar = '$newFile'";
            }
        }

        mysqli_query($koneksi, "UPDATE users SET nama = '$nm', email = '$email'$avatar_sql WHERE id = $admin_id");
        $_SESSION['admin_name']  = $nm;
        $_SESSION['admin_email'] = $email;
        $alert_type    = 'success';
        $alert_message = "Profil berhasil diperbarui!";
        header("Location: profil_admin.php"); exit();
    }

    // ----- GANTI PASSWORD -----
    if ($action === 'change_password') {
        $old_pwd     = $_POST['old_password']     ?? '';
        $new_pwd     = $_POST['new_pwd'] ?? $_POST['new_password'] ?? '';
        $confirm_pwd = $_POST['confirm_password'] ?? '';

        // Cek password lama — cocokkan plain text dulu, fallback ke bcrypt
        $pwd_cocok = ($old_pwd === $dataAdmin['password'])
                  || password_verify($old_pwd, $dataAdmin['password']);

        if (!$pwd_cocok) {
            $alert_type = 'danger'; $alert_message = "Gagal! Kata sandi lama salah.";
        } elseif (strlen($new_pwd) < 6) {
            $alert_type = 'danger'; $alert_message = "Gagal! Kata sandi baru minimal 6 karakter.";
        } elseif ($new_pwd !== $confirm_pwd) {
            $alert_type = 'danger'; $alert_message = "Gagal! Konfirmasi kata sandi tidak cocok.";
        } else {
            // Simpan plain text agar konsisten dengan login.php
            // Jika login.php sudah pakai password_verify(), ganti baris ini ke password_hash()
            $pwd_baru = mysqli_real_escape_string($koneksi, $new_pwd);
            mysqli_query($koneksi, "UPDATE users SET password = '$pwd_baru' WHERE id = $admin_id");
            $alert_type = 'success'; $alert_message = "Kata sandi berhasil diperbarui!";
        }
    }
}

// ===== RENDER =====
renderHead('Profil Admin');
renderAdminLayout('profil-admin', 'Profil Admin');
?>

    <?php if (!empty($alert_message)): ?>
      <div class="alert-banner <?php echo $alert_type; ?>">
        <i class="fas <?php echo $alert_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $alert_message; ?>
      </div>
    <?php endif; ?>

  <div class="card">
    
    <form method="POST" action="" enctype="multipart/form-data">
      <input type="hidden" name="action" value="update_profile">
      
      <div class="profile-container">
        
        <div class="profile-avatar-box">
          <img src="<?php echo $_SESSION['admin_avatar']; ?>" id="profile-preview" alt="Avatar">
          <div class="btn-secondary file-upload-btn">
            <i class="fas fa-camera"></i> Pilih Foto
            <input type="file" name="avatar" accept="image/*">
          </div>
        </div>

        <div>
          <h3 style="margin-bottom: 20px;">Kelola Profil Administrator</h3>
          
          <div class="form-group">
            <label>Nama Admin</label>
            <input type="text" name="admin_name" value="<?php echo $_SESSION['admin_name']; ?>" required>
          </div>

          <div class="form-group">
            <label>Email Admin</label>
            <input type="email" name="admin_email" value="<?php echo $_SESSION['admin_email']; ?>" required>
          </div>

          <div style="display: flex; justify-content: space-between; margin-top: 24px;">
            <a href="#modal-password" class="btn-secondary">
              <i class="fas fa-key"></i> Mengubah Password Admin
            </a>
            <button type="submit" class="btn-primary">
              <i class="fas fa-save"></i> Simpan Perubahan
            </button>
          </div>
        </div>

      </div>
    </form>
  </div>

  </div>

<?php renderModals(); ?>
</body>
</html>
