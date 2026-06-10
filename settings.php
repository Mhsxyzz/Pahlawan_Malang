<?php
// ============================================================
// settings.php — Pengaturan tema & maintenance mode
// ============================================================
require_once 'admin_layout.php';

// ===== LOGIKA POST =====
$alert_type = ''; $alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- UBAH TEMA -----
    if ($action === 'change_theme') {
        $new_theme = ($_POST['theme_value'] === 'dark') ? 'dark' : 'light'; // whitelist
        $_SESSION['theme'] = $new_theme;
        $st = mysqli_prepare($koneksi, "UPDATE users SET theme = ? WHERE id = ?");
        mysqli_stmt_bind_param($st, "si", $new_theme, $admin_id);
        mysqli_stmt_execute($st);
        header("Location: settings.php"); exit();
    }

    // ----- TOGGLE MAINTENANCE -----
    if ($action === 'toggle_maintenance') {
        $val = isset($_POST['maintenance_status']) ? '1' : '0';
        $_SESSION['maintenance_mode'] = ($val === '1');
        mysqli_query($koneksi, "UPDATE settings SET setting_value = '$val' WHERE setting_key = 'maintenance_mode'");
        if ($val === '1') {
            catatAktivitas("Admin " . $_SESSION['admin_name'] . " mengaktifkan Mode Maintenance pada situs.", "dot-red");
        } else {
            catatAktivitas("Situs kembali dibuka untuk publik oleh Admin " . $_SESSION['admin_name'] . ".", "dot-orange");
        }
        $alert_type    = 'success';
        $alert_message = ($val === '1') ? "Mode Perbaikan Berhasil DIAKTIFKAN!" : "Mode Perbaikan Berhasil DINONAKTIFKAN!";
    }
}

// ===== RENDER =====
renderHead('Settings');
renderAdminLayout('settings', 'Settings');
?>

    <?php if (!empty($alert_message)): ?>
      <div class="alert-banner <?php echo $alert_type; ?>">
        <i class="fas <?php echo $alert_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $alert_message; ?>
      </div>
    <?php endif; ?>

      <div class="placeholder-card">
        <h3><i class="fas fa-cog"></i> Pengaturan Tampilan</h3>
        <p style="margin-top: 6px; font-size: 14px; color: var(--text-muted);">Pilih tema antarmuka dashboard admin yang nyaman untuk mata Anda.</p>
        
        <div class="theme-switch-container">
          <form method="POST" action="" class="theme-form">
            <input type="hidden" name="action" value="change_theme">
            <input type="hidden" name="theme_value" value="light">
            <button type="submit" class="theme-btn <?php echo $_SESSION['theme'] === 'light' ? 'active-theme' : ''; ?>">
              <i class="fas fa-sun"></i> Mode Terang
            </button>
          </form>

          <form method="POST" action="" class="theme-form">
            <input type="hidden" name="action" value="change_theme">
            <input type="hidden" name="theme_value" value="dark">
            <button type="submit" class="theme-btn <?php echo $_SESSION['theme'] === 'dark' ? 'active-theme' : ''; ?>">
              <i class="fas fa-moon"></i> Mode Gelap
            </button>
          </form>
        </div>
      </div>

      <div class="placeholder-card">
        <h3><i class="fas fa-tools"></i> Mode Perbaikan (Maintenance Mode)</h3>
        <p style="margin-top: 6px; font-size: 14px; color: var(--text-muted);">
          Jika diaktifkan, halaman utama Jejak Pahlawan akan menampilkan status "Sedang Perbaikan".
        </p>
        <form method="POST" action="">
          <input type="hidden" name="action" value="toggle_maintenance">
          <div class="maintenance-box">
            <div>
              <h4>Status Saat Ini: 
                <?php if ($_SESSION['maintenance_mode']): ?>
                  <span class="badge-status on">AKTIF (Situs Utama Terkunci)</span>
                <?php else: ?>
                  <span class="badge-status off">NONAKTIF (Situs Berjalan Normal)</span>
                <?php endif; ?>
              </h4>
            </div>
            <div>
              <?php if ($_SESSION['maintenance_mode']): ?>
                <button type="submit" class="btn-toggle off-btn">Matikan Mode Perbaikan</button>
              <?php else: ?>
                <input type="hidden" name="maintenance_status" value="on">
                <button type="submit" class="btn-toggle on-btn">Aktifkan Mode Perbaikan</button>
              <?php endif; ?>
            </div>
          </div>
        </form>
      </div>

  </div>

<?php renderModals(); ?>
</body>
</html>
