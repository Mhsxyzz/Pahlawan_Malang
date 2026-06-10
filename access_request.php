<?php
// ============================================================
// access_request.php — Kelola permintaan akses pendataan
// ============================================================
require_once 'admin_layout.php';

// ===== LOGIKA POST =====
$alert_type = ''; $alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- APPROVE / REJECT ACCESS REQUEST -----
    if ($action === 'approve' || $action === 'reject') {
        $req_id     = isset($_POST['req_id']) ? (int)$_POST['req_id'] : 0;
        $new_status = ($action === 'approve') ? 'approved' : 'rejected';
        if ($req_id > 0) {
            // Langsung arsipkan setelah direspon
            $st = mysqli_prepare($koneksi, "UPDATE access_requests SET status = ?, is_archived = 1 WHERE id = ?");
            mysqli_stmt_bind_param($st, "si", $new_status, $req_id);
            mysqli_stmt_execute($st);
        }
        header("Location: access_request.php"); exit();
    }



}

// ===== QUERY =====
$tab_aktif = $_GET['tab'] ?? 'aktif';
if ($tab_aktif === 'arsip') {
    $queryReq = mysqli_query($koneksi, "SELECT * FROM access_requests WHERE is_archived = 1 ORDER BY id DESC");
} else {
    $queryReq = mysqli_query($koneksi, "SELECT * FROM access_requests WHERE is_archived = 0 OR is_archived IS NULL ORDER BY id DESC");
    $tab_aktif = 'aktif';
}
$total_arsip   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM access_requests WHERE is_archived = 1"))['c'] ?? 0;
$total_aktif   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM access_requests WHERE is_archived = 0 OR is_archived IS NULL"))['c'] ?? 0;
$total_pending = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as c FROM access_requests WHERE status = 'pending' AND (is_archived = 0 OR is_archived IS NULL)"))['c'] ?? 0;

// ===== RENDER =====
renderHead('Access Request');
renderAdminLayout('access-request', 'Access Request');
?>

    <?php if (!empty($alert_message)): ?>
      <div class="alert-banner <?php echo $alert_type; ?>">
        <i class="fas <?php echo $alert_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $alert_message; ?>
      </div>
    <?php endif; ?>

      <div class="card">
        <div class="card-header" style="display:flex; justify-content:space-between; align-items:center; flex-wrap:wrap; gap:12px;">
          <h3><i class="fas fa-key"></i> Permintaan Akses Pendataan</h3>
          <!-- Tab Aktif / Arsip -->
          <div style="display:flex; gap:8px;">
            <a href="?tab=aktif"
               style="padding:7px 18px; border-radius:8px; font-size:13px; font-weight:600; text-decoration:none; border:1px solid var(--border);
                      background:<?php echo $tab_aktif==='aktif' ? 'var(--accent)' : 'transparent'; ?>;
                      color:<?php echo $tab_aktif==='aktif' ? '#fff' : 'var(--text-muted)'; ?>;">
              <i class="fas fa-inbox"></i> Aktif
              <?php if ($total_pending > 0): ?>
                <!-- <span style="background:#ef4444;color:#fff;border-radius:99px;padding:1px 7px;font-size:11px;margin-left:4px;"><?php echo $total_pending; ?></span> -->
              <?php endif; ?>
            </a>
            <a href="?tab=arsip"
               style="padding:7px 18px; border-radius:8px; font-size:13px; font-weight:600; text-decoration:none; border:1px solid var(--border);
                      background:<?php echo $tab_aktif==='arsip' ? 'var(--accent)' : 'transparent'; ?>;
                      color:<?php echo $tab_aktif==='arsip' ? '#fff' : 'var(--text-muted)'; ?>;">
              <i class="fas fa-archive"></i> Arsip
              <?php if ($total_arsip > 0): ?>
                <!-- <span style="background:var(--text-muted);color:#fff;border-radius:99px;padding:1px 7px;font-size:11px;margin-left:4px;"><?php echo $total_arsip; ?></span> -->
              <?php endif; ?>
            </a>
          </div>
        </div>

        <div class="laporan-table-container">
          <?php if (mysqli_num_rows($queryReq) === 0): ?>
            <div style="text-align:center; padding:40px; color:var(--text-muted);">
              <i class="fas fa-<?php echo $tab_aktif==='arsip' ? 'archive' : 'inbox'; ?>" style="font-size:32px; margin-bottom:12px; display:block; opacity:.4;"></i>
              <?php echo $tab_aktif==='arsip' ? 'Belum ada permintaan yang diarsipkan.' : 'Belum ada permintaan masuk.'; ?>
            </div>
          <?php else: ?>
          <table class="laporan-table">
            <thead>
              <tr>
                <th>Nama & Email</th>
                <th>Tujuan Akses</th>
                <th>Status</th>
                <th style="text-align: right;">Aksi</th>
              </tr>
            </thead>
            <tbody>
              <?php while ($req = mysqli_fetch_assoc($queryReq)): ?>
              <tr>
                <td>
                  <strong><?php echo htmlspecialchars($req['nama']); ?></strong><br>
                  <small style="color: var(--text-muted);"><?php echo htmlspecialchars($req['email']); ?></small>
                </td>
                <td><?php echo htmlspecialchars($req['tujuan']); ?></td>
                <td>
                  <span class="badge <?php echo $req['status']; ?>">
                    <?php echo strtoupper($req['status']); ?>
                  </span>
                </td>
                <td style="text-align: right; white-space: nowrap;">
                  <?php if ($req['status'] === 'pending'): ?>
                    <!-- Pending: tampilkan tombol Terima & Tolak -->
                    <form method="POST" action="" style="display:inline-flex; gap:6px;">
                      <input type="hidden" name="req_id" value="<?php echo $req['id']; ?>">
                      <button type="submit" name="action" value="approve"
                              style="padding:6px 14px; border-radius:7px; border:none; cursor:pointer; font-size:12px; font-weight:600; background:#10b981; color:#fff;">
                        <i class="fas fa-check"></i> Terima
                      </button>
                      <button type="submit" name="action" value="reject"
                              style="padding:6px 14px; border-radius:7px; border:none; cursor:pointer; font-size:12px; font-weight:600; background:#ef4444; color:#fff;">
                        <i class="fas fa-times"></i> Tolak
                      </button>
                    </form>
                  <?php else: ?>
                    <!-- Sudah direspon, tidak ada aksi tambahan -->
                    <span style="font-size:12px; color:var(--text-muted);">—</span>
                  <?php endif; ?>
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