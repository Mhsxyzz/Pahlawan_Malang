<?php
// ============================================================
// laporan_user.php — Kelola laporan yang masuk dari pengguna
// ============================================================
require_once 'admin_layout.php';

// ===== LOGIKA POST =====
$alert_type = ''; $alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- TERIMA LAPORAN → status jadi 'proses' -----
    if ($action === 'terima_laporan') {
        $id_laporan = (int)($_POST['laporan_id'] ?? 0);
        if ($id_laporan > 0) {
            mysqli_query($koneksi, "UPDATE laporan_user SET status_tindak = 'proses', is_archived = 0 WHERE id = $id_laporan");
        }
        header("Location: laporan_user.php"); exit();
    }

    // ----- SELESAIKAN LAPORAN → status jadi 'diterima', masuk arsip -----
    if ($action === 'selesai_laporan') {
        $id_laporan = (int)($_POST['laporan_id'] ?? 0);
        if ($id_laporan > 0) {
            mysqli_query($koneksi, "UPDATE laporan_user SET status_tindak = 'diterima', is_archived = 1 WHERE id = $id_laporan");
        }
        header("Location: laporan_user.php"); exit();
    }

    // ----- TOLAK LAPORAN → langsung terselesaikan, status 'ditolak', masuk arsip -----
    if ($action === 'tolak_laporan') {
        $id_laporan = (int)($_POST['laporan_id'] ?? 0);
        if ($id_laporan > 0) {
            mysqli_query($koneksi, "UPDATE laporan_user SET status_tindak = 'ditolak', is_archived = 1 WHERE id = $id_laporan");
        }
        header("Location: laporan_user.php"); exit();
    }

    // ----- ARSIPKAN MANUAL LAPORAN -----
    if ($action === 'archive_laporan') {
        $id_laporan = (int)($_POST['laporan_id'] ?? 0);
        if ($id_laporan > 0) {
            mysqli_query($koneksi, "UPDATE laporan_user SET is_archived = 1 WHERE id = $id_laporan");
        }
        header("Location: laporan_user.php?tab=arsip"); exit();
    }

    // ----- PULIHKAN LAPORAN DARI ARSIP -----
    if ($action === 'unarchive_laporan') {
        $id_laporan = (int)($_POST['laporan_id'] ?? 0);
        if ($id_laporan > 0) {
            mysqli_query($koneksi, "UPDATE laporan_user SET is_archived = 0, status_tindak = NULL WHERE id = $id_laporan");
        }
        header("Location: laporan_user.php?tab=aktif"); exit();
    }

    // ----- HAPUS PERMANEN LAPORAN -----
    if ($action === 'delete_laporan') {
        $id_laporan = (int)($_POST['laporan_id'] ?? 0);
        $ok = mysqli_query($koneksi, "DELETE FROM laporan_user WHERE id = $id_laporan");
        $alert_type    = $ok ? 'success' : 'danger';
        $alert_message = $ok ? "Laporan berhasil dihapus!" : "Gagal: " . mysqli_error($koneksi);
    }
}

// ===== QUERY =====
$query_pending = mysqli_query($koneksi, "SELECT * FROM laporan_user WHERE (status_tindak IS NULL OR status_tindak = '') AND (is_archived = 0 OR is_archived IS NULL) ORDER BY id DESC");
$query_proses  = mysqli_query($koneksi, "SELECT * FROM laporan_user WHERE status_tindak = 'proses' AND (is_archived = 0 OR is_archived IS NULL) ORDER BY id DESC");
$query_arsip   = mysqli_query($koneksi, "SELECT * FROM laporan_user WHERE is_archived = 1 ORDER BY id DESC");
$jml_pending   = mysqli_num_rows($query_pending);
$jml_proses    = mysqli_num_rows($query_proses);
$jml_arsip     = mysqli_num_rows($query_arsip);

// ===== RENDER =====
renderHead('Laporan User');
renderAdminLayout('laporan-user', 'Laporan User');
?>

    <?php if (!empty($alert_message)): ?>
      <div class="alert-banner <?php echo $alert_type; ?>">
        <i class="fas <?php echo $alert_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $alert_message; ?>
      </div>
    <?php endif; ?>

      <!-- ===== TABEL 1: PENDING ===== -->
      <div class="card" style="margin-bottom:24px;">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
          <h3><i class="fas fa-inbox" style="color:var(--accent);"></i> Laporan Masuk</h3>
          <span style="padding:5px 14px;border-radius:20px;font-size:12px;font-weight:700;background:var(--accent-light);color:var(--accent);border:1px solid var(--accent);">
            <?php echo $jml_pending; ?> pending
          </span>
        </div>
        <p style="color:var(--text-muted);font-size:13px;margin-bottom:20px;">Laporan baru yang belum ditindaklanjuti.</p>
        <div class="laporan-table-container">
          <?php if ($jml_pending == 0): ?>
            <div style="text-align:center;padding:36px;color:var(--text-muted);">
              <i class="fas fa-inbox" style="font-size:32px;display:block;margin-bottom:10px;opacity:0.3;"></i>
              Tidak ada laporan pending.
            </div>
          <?php else: ?>
            <table class="laporan-table">
              <thead><tr>
                <th>Pelapor</th><th>Jenis</th><th>Target</th><th>Detail Laporan</th><th>Tanggal</th>
                <th style="text-align:center;width:110px;">Status</th>
                <th style="text-align:center;width:170px;">Aksi</th>
              </tr></thead>
              <tbody>
                <?php while ($lap = mysqli_fetch_assoc($query_pending)): ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($lap['pengirim']); ?></strong><br><small style="color:var(--text-muted);"><?php echo htmlspecialchars($lap['email']); ?></small></td>
                  <td><span class="laporan-badge <?php echo strtolower($lap['status'] ?? 'biasa'); ?>"><?php echo htmlspecialchars($lap['tipe']); ?></span></td>
                  <td><span style="font-weight:600;font-size:13px;color:var(--accent);"><?php echo htmlspecialchars($lap['target']); ?></span></td>
                  <td style="max-width:280px;"><div class="laporan-isi-box"><?php echo htmlspecialchars($lap['isi']); ?></div></td>
                  <td style="white-space:nowrap;color:var(--text-muted);font-size:12px;"><?php echo htmlspecialchars($lap['tanggal']); ?></td>
                  <td style="text-align:center;">
                    <span style="padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;background:var(--accent-light);color:var(--accent);">
                      <i class="fas fa-hourglass-half" style="font-size:9px;"></i> Pending
                    </span>
                  </td>
                  <td style="text-align:center;white-space:nowrap;">
                    <div style="display:flex;gap:5px;justify-content:center;">
                      <form method="POST" style="display:inline;">
                        <input type="hidden" name="action" value="terima_laporan">
                        <input type="hidden" name="laporan_id" value="<?php echo $lap['id']; ?>">
                        <button type="submit" style="padding:5px 12px;border-radius:6px;border:none;cursor:pointer;font-size:11px;font-weight:600;background:#10b981;color:#fff;">
                          <i class="fas fa-check"></i> Terima
                        </button>
                      </form>
                      <form method="POST" style="display:inline;" onsubmit="return confirm('Tolak laporan ini?');">
                        <input type="hidden" name="action" value="tolak_laporan">
                        <input type="hidden" name="laporan_id" value="<?php echo $lap['id']; ?>">
                        <button type="submit" style="padding:5px 12px;border-radius:6px;border:none;cursor:pointer;font-size:11px;font-weight:600;background:var(--danger);color:#fff;">
                          <i class="fas fa-times"></i> Tolak
                        </button>
                      </form>
                    </div>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>

      <!-- ===== TABEL 2: PROSES ===== -->
      <div class="card" style="margin-bottom:24px;">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
          <h3><i class="fas fa-spinner" style="color:#d97706;"></i> Sedang Diproses</h3>
          <span style="padding:5px 14px;border-radius:20px;font-size:12px;font-weight:700;background:#fef3c7;color:#d97706;border:1px solid #fde68a;">
            <?php echo $jml_proses; ?> diproses
          </span>
        </div>
        <p style="color:var(--text-muted);font-size:13px;margin-bottom:20px;">Laporan yang sudah diterima dan sedang ditindaklanjuti. Klik <strong>Selesai</strong> jika sudah beres.</p>
        <div class="laporan-table-container">
          <?php if ($jml_proses == 0): ?>
            <div style="text-align:center;padding:36px;color:var(--text-muted);">
              <i class="fas fa-tasks" style="font-size:32px;display:block;margin-bottom:10px;opacity:0.3;"></i>
              Tidak ada laporan sedang diproses.
            </div>
          <?php else: ?>
            <table class="laporan-table">
              <thead><tr>
                <th>Pelapor</th><th>Jenis</th><th>Target</th><th>Detail Laporan</th><th>Tanggal</th>
                <th style="text-align:center;width:110px;">Status</th>
                <th style="text-align:center;width:140px;">Aksi</th>
              </tr></thead>
              <tbody>
                <?php while ($lap = mysqli_fetch_assoc($query_proses)): ?>
                <tr>
                  <td><strong><?php echo htmlspecialchars($lap['pengirim']); ?></strong><br><small style="color:var(--text-muted);"><?php echo htmlspecialchars($lap['email']); ?></small></td>
                  <td><span class="laporan-badge <?php echo strtolower($lap['status'] ?? 'biasa'); ?>"><?php echo htmlspecialchars($lap['tipe']); ?></span></td>
                  <td><span style="font-weight:600;font-size:13px;color:var(--accent);"><?php echo htmlspecialchars($lap['target']); ?></span></td>
                  <td style="max-width:280px;"><div class="laporan-isi-box"><?php echo htmlspecialchars($lap['isi']); ?></div></td>
                  <td style="white-space:nowrap;color:var(--text-muted);font-size:12px;"><?php echo htmlspecialchars($lap['tanggal']); ?></td>
                  <td style="text-align:center;">
                    <span style="padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;background:#fef3c7;color:#d97706;">
                      <i class="fas fa-spinner fa-spin" style="font-size:9px;"></i> Proses
                    </span>
                  </td>
                  <td style="text-align:center;">
                    <form method="POST" style="display:inline;">
                      <input type="hidden" name="action" value="selesai_laporan">
                      <input type="hidden" name="laporan_id" value="<?php echo $lap['id']; ?>">
                      <button type="submit" style="padding:5px 14px;border-radius:6px;border:none;cursor:pointer;font-size:11px;font-weight:600;background:#10b981;color:#fff;">
                        <i class="fas fa-check-double"></i> Selesai
                      </button>
                    </form>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>

      <!-- ===== TABEL 3: ARSIP (TERSELESAIKAN) ===== -->
      <div class="card">
        <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;flex-wrap:wrap;gap:12px;">
          <h3><i class="fas fa-archive" style="color:var(--text-muted);"></i> Arsip Laporan</h3>
          <span style="padding:5px 14px;border-radius:20px;font-size:12px;font-weight:700;background:var(--success-light);color:var(--success);border:1px solid #6ee7b7;">
            <?php echo $jml_arsip; ?> terselesaikan
          </span>
        </div>
        <p style="color:var(--text-muted);font-size:13px;margin-bottom:20px;">Laporan yang telah terselesaikan.</p>
        <div class="laporan-table-container">
          <?php if ($jml_arsip == 0): ?>
            <div style="text-align:center;padding:36px;color:var(--text-muted);">
              <i class="fas fa-archive" style="font-size:32px;display:block;margin-bottom:10px;opacity:0.3;"></i>
              Arsip masih kosong.
            </div>
          <?php else: ?>
            <table class="laporan-table">
              <thead><tr>
                <th>Pelapor</th><th>Jenis</th><th>Target</th><th>Detail Laporan</th><th>Tanggal</th>
                <th style="text-align:center;width:120px;">Status</th>
                <th style="text-align:center;width:150px;">Aksi</th>
              </tr></thead>
              <tbody>
                <?php while ($lap = mysqli_fetch_assoc($query_arsip)):
                  $st = $lap['status_tindak'] ?? '';
                ?>
                <tr style="opacity:0.82;">
                  <td><strong><?php echo htmlspecialchars($lap['pengirim']); ?></strong><br><small style="color:var(--text-muted);"><?php echo htmlspecialchars($lap['email']); ?></small></td>
                  <td><span class="laporan-badge <?php echo strtolower($lap['status'] ?? 'biasa'); ?>"><?php echo htmlspecialchars($lap['tipe']); ?></span></td>
                  <td><span style="font-weight:600;font-size:13px;color:var(--accent);"><?php echo htmlspecialchars($lap['target']); ?></span></td>
                  <td style="max-width:280px;"><div class="laporan-isi-box"><?php echo htmlspecialchars($lap['isi']); ?></div></td>
                  <td style="white-space:nowrap;color:var(--text-muted);font-size:12px;"><?php echo htmlspecialchars($lap['tanggal']); ?></td>
                  <td style="text-align:center;">
                    <?php if ($st === 'diterima'): ?>
                      <span style="padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;background:#d1fae5;color:#065f46;">
                        <i class="fas fa-check-circle"></i> Diterima
                      </span>
                    <?php elseif ($st === 'ditolak'): ?>
                      <span style="padding:4px 12px;border-radius:20px;font-size:11px;font-weight:700;background:var(--danger-light);color:var(--danger);">
                        <i class="fas fa-times-circle"></i> Ditolak
                      </span>
                    <?php endif; ?>
                  </td>
                  <td style="text-align:center;">
                    <span style="padding:5px 14px;border-radius:6px;font-size:11px;font-weight:700;background:var(--success-light);color:var(--success);display:inline-block;">
                      <i class="fas fa-check-double"></i> Terselesaikan
                    </span>
                  </td>
                </tr>
                <?php endwhile; ?>
              </tbody>
            </table>
          <?php endif; ?>
        </div>
      </div>

  </div>

<?php renderModals(); ?>
</body>
</html>
