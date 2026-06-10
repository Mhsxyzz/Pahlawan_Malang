<?php
// ============================================================
// settings_penulis.php — Halaman Pengaturan Penulis
// ============================================================
require_once 'penulis_guard.php';

// ===================================================
// LOGIKA POST
// ===================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    if ($action === 'change_theme') {
        $new_theme = ($_POST['theme_value'] === 'dark') ? 'dark' : 'light';
        $_SESSION['theme'] = $new_theme;

        $stmt = mysqli_prepare($koneksi, "UPDATE users SET theme = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $new_theme, $user_id);
        mysqli_stmt_execute($stmt);

        $_SESSION['alert_type']    = 'success';
        $_SESSION['alert_message'] = 'Tema antarmuka berhasil diperbarui!';
        header("Location: settings_penulis.php"); exit();
    }
}

// Re-ambil alert dari session setelah redirect
$alert_type    = $_SESSION['alert_type']    ?? '';
$alert_message = $_SESSION['alert_message'] ?? '';
unset($_SESSION['alert_type'], $_SESSION['alert_message']);

// ===================================================
// RENDER HTML
// ===================================================
render_penulis_shell('settings_penulis.php', 'Pengaturan', '', $alert_type, $alert_message);
?>

<!-- PENGATURAN TEMA -->
<div class="placeholder-card">
  <h3><i class="fas fa-cog"></i> Pengaturan Tampilan</h3>
  <p style="margin-top:6px;font-size:14px;color:var(--text-muted);">
    Pilih tema antarmuka ruangan dashboard yang nyaman untuk penglihatan mata Anda.
  </p>
  <div class="theme-switch-container">

    <form method="POST" action="settings_penulis.php">
      <input type="hidden" name="action" value="change_theme">
      <input type="hidden" name="theme_value" value="light">
      <button type="submit" class="theme-btn <?= $_SESSION['theme'] === 'light' ? 'active-theme' : '' ?>">
        <i class="fas fa-sun"></i> Mode Terang
      </button>
    </form>

    <form method="POST" action="settings_penulis.php">
      <input type="hidden" name="action" value="change_theme">
      <input type="hidden" name="theme_value" value="dark">
      <button type="submit" class="theme-btn <?= $_SESSION['theme'] === 'dark' ? 'active-theme' : '' ?>">
        <i class="fas fa-moon"></i> Mode Gelap
      </button>
    </form>

  </div>
</div>

<?php render_penulis_footer(); ?>