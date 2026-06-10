<?php
// ============================================================
// data_user.php — Manajemen data pengguna
// ============================================================
require_once 'admin_layout.php';

// ===== LOGIKA POST =====
$alert_type = ''; $alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- HAPUS USER -----
    if ($action === 'delete_user') {
        $id_user = (int)($_POST['id_user'] ?? 0);
        $ok = mysqli_query($koneksi, "DELETE FROM users WHERE id = $id_user");
        $alert_type    = $ok ? 'success' : 'danger';
        $alert_message = $ok ? "Pengguna berhasil dihapus!" : "Gagal: " . mysqli_error($koneksi);
    }

    // ----- TOGGLE STATUS USER -----
    if ($action === 'toggle_status_user') {
        $id_user     = (int)($_POST['id_user'] ?? 0);
        $status_skrg = mysqli_real_escape_string($koneksi, $_POST['current_status'] ?? '');
        $status_baru = ($status_skrg === 'aktif') ? 'nonaktif' : 'aktif';
        $ok = mysqli_query($koneksi, "UPDATE users SET status_aktif = '$status_baru' WHERE id = $id_user");
        $alert_type    = $ok ? 'success' : 'danger';
        $alert_message = $ok ? "Status diubah menjadi " . strtoupper($status_baru) . "!" : "Gagal: " . mysqli_error($koneksi);
    }
}

// ===== QUERY USER =====
// 1. Ambil data pencarian jika admin sedang mencari user
$search = isset($_GET['search_user']) ? mysqli_real_escape_string($koneksi, trim($_GET['search_user'])) : '';

// 2. Query dinamis membaca kolom password dan terakhir_login`
$query_str = "SELECT * FROM users WHERE 1=1";
if ($search !== '') {
    $query_str .= " AND (nama LIKE '%$search%' OR email LIKE '%$search%' OR role LIKE '%$search%')";
}
$query_str .= " ORDER BY terakhir_login DESC, id DESC";
$queryUsers = mysqli_query($koneksi, $query_str);

// ===== RENDER =====
renderHead('Data User');
renderAdminLayout('data-user', 'Data User');
?>

    <?php if (!empty($alert_message)): ?>
      <div class="alert-banner <?php echo $alert_type; ?>">
        <i class="fas <?php echo $alert_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $alert_message; ?>
      </div>
    <?php endif; ?>

      <!-- Wadah Utama Manajemen User dengan Desain Playful Modern -->
      <div style="display: flex; flex-direction: column; gap: 24px;">
        <!-- HEADER SECTION & CARD UTAMA -->
        <div style="background: var(--card-bg); border: 1px solid var(--border); padding: 28px; border-radius: 16px; box-shadow: 0 4px 20px rgba(0,0,0,0.02);">
          <div style="display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 20px; margin-bottom: 24px;">
            <div>
              <h3 style="font-size: 18px; font-weight: 700; color: var(--text-main); display: flex; align-items: center; gap: 10px;">
                <i class="fas fa-users" style="color: var(--accent); background: var(--accent-light); width: 36px; height: 36px; display: flex; align-items: center; justify-content: center; border-radius: 10px; font-size: 16px;"></i> 
                Direktori Manajemen Pengguna
              </h3>
              <p style="color: var(--text-muted); font-size: 13px; margin-top: 6px; font-weight: 500;">
                Kelola hak akses akun siswa, pembaca umum, serta monitoring log login terakhir pengguna.
              </p>
            </div>
            <!-- Tombol Tambah User Bergaya Rounded Modern -->
            <a href="tambahuser.php" class="btn-primary" style="text-decoration: none; padding: 12px 20px; border-radius: 12px; font-size: 13px; font-weight: 600; display: inline-flex; align-items: center; gap: 8px; box-shadow: 0 4px 12px rgba(79, 70, 229, 0.15); transition: all 0.2s;">
              <i class="fas fa-user-plus"></i> Tambah User Baru
            </a>
          </div>

          <!-- BAR KONTROL: FORM PENCARIAN CANTIK -->
          <div style="background: var(--bg-body); padding: 12px; border-radius: 14px; border: 1px solid var(--border); margin-bottom: 24px; max-width: 480px;">
            <form method="GET" action="" style="display: flex; gap: 8px; align-items: center; margin: 0;">
              <div style="position: relative; flex: 1;">
                <i class="fas fa-search" style="position: absolute; left: 14px; top: 50%; transform: translateY(-50%); color: var(--text-muted); font-size: 13px;"></i>
                <input type="text" name="search_user" placeholder="Cari nama, email, atau status akses..." value="<?php echo htmlspecialchars($search); ?>" style="padding: 10px 14px 10px 38px; border: 1px solid transparent; border-radius: 10px; background: transparent; color: var(--text-main); font-family: inherit; font-size: 13px; width: 100%; outline: none;">
              </div>
              <button type="submit" class="btn-primary" style="padding: 10px 16px; border-radius: 10px; font-size: 13px;">Cari</button>
              <?php if($search !== ''): ?>
                <a href="data_user.php" class="btn-secondary" style="padding: 10px 14px; border-radius: 10px; display: flex; align-items: center; justify-content: center;"><i class="fas fa-sync-alt"></i></a>
              <?php endif; ?>
            </form>
          </div>

          <!-- CONTAINER TABEL DENGAN OVERFLOW RADIUS -->
          <div class="laporan-table-container" style="border: 1px solid var(--border); border-radius: 12px; overflow: hidden; background: var(--card-bg);">
            <table class="laporan-table" style="width: 100%; border-collapse: collapse;">
             <thead>
              <tr style="background: rgba(0,0,0,0.01);">
                <th style="width: 60px; text-align: center; font-weight: 700;">NO</th>
                <th style="font-weight: 700;">INFORMASI USER</th>
                <th style="font-weight: 700;">ROLE AKSES</th>
                <th style="font-weight: 700;">LOG LOGIN</th>
                <th style="text-align: center; width: 160px; font-weight: 700; padding-right: 24px;">AKSI</th>
              </tr>
            </thead>
              <tbody>
                <?php 
                $no = 1;
                if (mysqli_num_rows($queryUsers) > 0):
                    while ($user = mysqli_fetch_assoc($queryUsers)):
                ?>
                  <tr style="transition: background 0.2s;">
                    <td style="text-align: center; font-weight: 700; color: var(--text-muted); font-size: 12px;"><?php echo $no++; ?></td>
                    <td>
                      <div style="font-weight: 600; font-size: 14px; color: var(--text-main);"><?php echo htmlspecialchars($user['nama']); ?></div>
                      <div style="font-size: 12px; color: var(--text-muted); margin-top: 2px; display: flex; align-items: center; gap: 4px;">
                        <i class="far fa-envelope" style="font-size: 11px;"></i> <?php echo htmlspecialchars($user['email']); ?>
                      </div>
                    </td>
                    <td>
                      <span class="laporan-badge biasa" style="text-transform: capitalize; font-size: 11px; padding: 4px 10px; font-weight: 600; border-radius: 8px;">
                        <i class="fas fa-user-tag" style="margin-right: 6px; font-size: 10px;"></i><?php echo htmlspecialchars($user['role']); ?>
                      </span>
                    </td>
                    <td>
                      <?php if (!empty($user['terakhir_login'])): ?>
                        <span style="color: var(--accent); font-weight: 600; font-size: 13px; display: flex; align-items: center; gap: 6px;">
                          <i class="far fa-clock"></i> <?php echo date('d M Y, H:i', strtotime($user['terakhir_login'])); ?> WIB
                        </span>
                      <?php else: ?>
                        <span style="color: var(--text-muted); font-style: italic; font-size: 12px;">Belum ada log masuk</span>
                      <?php endif; ?>
                    </td>
                    <td style="text-align: right; white-space: nowrap; padding-right: 24px;">
                        <!-- Detail -->
                        <a href="detail_user.php?id=<?php echo $user['id']; ?>" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; text-decoration: none; margin-right: 4px;" target="_blank">
                            <i class="fas fa-eye" style="color: var(--accent);"></i> Detail
                        </a>
                        <!-- Edit -->
                        <a href="edit_user.php?id=<?php echo $user['id']; ?>" class="btn-primary" style="padding: 6px 12px; font-size: 12px; text-decoration: none; background: #f59e0b; border-color: #f59e0b; margin-right: 4px;">
                            <i class="fas fa-pencil-alt"></i> Edit
                        </a>
                        <!-- Delete -->
                        <form method="POST" action="" style="display: inline-block;" onsubmit="return confirm('Hapus pengguna <?php echo htmlspecialchars($user['nama']); ?> secara permanen?');">
                            <input type="hidden" name="action" value="delete_user">
                            <input type="hidden" name="id_user" value="<?php echo $user['id']; ?>">
                            <button type="submit" class="btn-secondary" style="padding: 6px 12px; font-size: 12px; background: rgba(239, 68, 68, 0.1); color: var(--danger); border: none; cursor: pointer;">
                                <i class="fas fa-trash-alt"></i> Hapus
                            </button>
                        </form>
                    </td>
                <?php 
                    endwhile;
                else: 
                ?>
                  <tr>
                    <td colspan="6" style="text-align: center; padding: 48px; color: var(--text-muted);">
                      <i class="fas fa-user-slash" style="font-size: 36px; display: block; margin-bottom: 12px; color: var(--text-muted); opacity: 0.6;"></i>
                      <span style="font-size: 14px; font-weight: 500;">Tidak ada data pengguna yang ditemukan.</span>
                    </td>
                  </tr>
                <?php endif; ?>
              </tbody>
            </table>
          </div>
        </div>
      </div>

  </div>

<?php renderModals(); ?>
</body>
</html>