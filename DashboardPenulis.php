<?php
// ============================================================
// DashboardPenulis.php — Halaman Utama Dashboard Penulis
// ============================================================
require_once 'penulis_guard.php';

// ===================================================
// DATA STATISTIK & ARTIKEL
// ===================================================
$countTotal   = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM artikel WHERE id_penulis = $user_id"))['total'] ?? 0;
$countPub     = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM artikel WHERE id_penulis = $user_id AND status = 'published'"))['total'] ?? 0;
$countPend    = mysqli_fetch_assoc(mysqli_query($koneksi, "SELECT COUNT(*) as total FROM artikel WHERE id_penulis = $user_id AND status = 'pending'"))['total'] ?? 0;
$queryArtikel = mysqli_query($koneksi, "SELECT * FROM artikel WHERE id_penulis = $user_id ORDER BY id DESC");

// Format waktu
$daftar_hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$daftar_bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$waktu_sekarang = $daftar_hari[date('w')] . ", " . date('j') . " " . $daftar_bulan[(int)date('n')] . " " . date('Y') . " — " . date('H:i') . " WIB";

// ===================================================
// RENDER HTML
// ===================================================
render_penulis_shell('DashboardPenulis.php', 'Dashboard', $waktu_sekarang, $alert_type, $alert_message);
?>

<!-- KARTU STATISTIK -->
<div class="cards-grid">
  <div class="card-single">
    <div><span>Total Artikel Anda</span><h1><?= $countTotal ?></h1></div>
    <div class="card-icon"><i class="fas fa-folder-open"></i></div>
  </div>
  <div class="card-single">
    <div><span>Dipublikasikan</span><h1><?= $countPub ?></h1></div>
    <div class="card-icon" style="color:var(--success);background:var(--success-light);"><i class="fas fa-check-circle"></i></div>
  </div>
  <div class="card-single">
    <div><span>Menunggu Review</span><h1><?= $countPend ?></h1></div>
    <div class="card-icon" style="color:var(--warning);background:#fffbeb;"><i class="fas fa-hourglass-half"></i></div>
  </div>
</div>

<!-- CSS SHIMMER UNTUK BADGE REVISI PENDING -->
<style>
  @keyframes shimmer {
    0%   { background-position: -400px 0; }
    100% { background-position: 400px 0; }
  }
  .badge-revisi-pending {
    display:inline-flex; align-items:center; gap:5px;
    padding:3px 9px; border-radius:20px; font-size:11px; font-weight:700;
    background: linear-gradient(90deg,#fef3c7 25%,#fde68a 50%,#fef3c7 75%);
    background-size: 400px 100%;
    animation: shimmer 1.6s infinite linear;
    color:#92400e; white-space:nowrap;
  }
</style>

<!-- TABEL RIWAYAT TULISAN -->
<div class="card">
  <div class="card-header">
    <h3><i class="fas fa-newspaper" style="color:var(--accent);margin-right:6px;"></i> Riwayat Tulisan Anda</h3>
    <a href="TambahArtikel.php" class="btn-primary" style="text-decoration:none;font-size:13px;">
      <i class="fas fa-pen-nib"></i> Tulis Artikel Baru
    </a>
  </div>
  <div class="laporan-table-container">
    <?php if (mysqli_num_rows($queryArtikel) === 0): ?>
      <div style="text-align:center;padding:40px;color:var(--text-muted);">
        <i class="fas fa-book-open" style="font-size:32px;display:block;margin-bottom:10px;opacity:.3;"></i>
        Anda belum pernah menulis artikel di platform ini.
      </div>
    <?php else: ?>
      <table class="laporan-table">
        <thead>
          <tr>
            <th>Judul Artikel</th>
            <th>Tanggal</th>
            <th style="text-align:center;">Status</th>
            <th style="text-align:center;max-width:260px;">Catatan</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($art = mysqli_fetch_assoc($queryArtikel)):
            $has_revisi = (int)($art['has_pending_edit'] ?? 0) === 1;
          ?>
          <tr>
            <td>
              <strong style="font-size:14px;color:var(--text-main);"><?= htmlspecialchars($art['judul']) ?></strong>
              <?php if ($has_revisi): ?>
                <div style="margin-top:4px;">
                  <span class="badge-revisi-pending">
                    <i class="fas fa-hourglass-half"></i> Revisi menunggu review admin...
                  </span>
                </div>
              <?php endif; ?>
            </td>
            <td><small style="color:var(--text-muted);font-weight:500;"><?= date('d M Y', strtotime($art['created_at'] ?? 'now')) ?></small></td>

            <!-- STATUS BADGE -->
            <td style="text-align:center;">
              <?php if ($art['status'] === 'published'): ?>
                <span class="badge-status off">Published</span>
              <?php elseif ($art['status'] === 'rejected'): ?>
                <span class="badge-status rejected">Rejected</span>
              <?php else: ?>
                <span class="badge-status on">Pending</span>
              <?php endif; ?>
            </td>

            <!-- KOLOM NOTIFIKASI: ALASAN TOLAK -->
            <td style="text-align:center;max-width:260px;word-wrap:break-word;">
              <?php if ($art['status'] === 'rejected'): ?>
                <div style="font-size:12px;color:var(--danger);background:var(--danger-light);padding:6px 10px;border-radius:8px;border:1px solid rgba(239,68,68,.2);display:inline-flex;align-items:center;gap:5px;font-weight:600;">
                  <i class="fas fa-times-circle"></i> Ditolak Admin
                </div>
              <?php elseif ($art['status'] === 'published'): ?>
                <div style="font-size:12px;color:var(--success);background:var(--success-light);padding:6px 10px;border-radius:8px;border:1px solid rgba(16,185,129,.2);display:inline-flex;align-items:center;gap:5px;font-weight:600;">
                  <i class="fas fa-check-circle"></i> Disetujui &amp; Dipublikasikan
                </div>
              <?php elseif ($has_revisi): ?>
                <div style="font-size:12px;color:#92400e;background:#fef3c7;padding:6px 10px;border-radius:8px;border:1px solid #fde68a;display:inline-flex;align-items:center;gap:5px;font-weight:600;">
                  <i class="fas fa-clock"></i> Menunggu review admin
                </div>
              <?php else: ?>
                <span style="color:var(--text-muted);font-weight:600;">—</span>
              <?php endif; ?>
            </td>

            <!-- AKSI: TOMBOL DETAIL + EDIT -->
            <td style="text-align:right;white-space:nowrap;">
              <a href="detail_artikel_penulis.php?id=<?= $art['id'] ?>" class="btn-secondary" style="padding:6px 12px;font-size:12px;text-decoration:none;margin-right:4px;">
                <i class="fas fa-eye" style="color:var(--accent);"></i> Detail
              </a>
              <?php if ($has_revisi): ?>
                <span class="btn-secondary" style="padding:6px 12px;font-size:12px;opacity:.4;cursor:not-allowed;" title="Tunggu hasil review revisi Anda dulu.">
                  <i class="fas fa-clock"></i> Menunggu
                </span>
              <?php else: ?>
                <a href="edit_artikel_penulis.php?id=<?= $art['id'] ?>" class="btn-secondary" class="btn-primary" style="padding: 6px 12px; font-size: 12px; text-decoration: none; background: #f59e0b; border-color: #f59e0b; margin-right: 4px;">
                  <i class="fas fa-pencil-alt"></i> Edit
                </a>
              <?php endif; ?>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php render_penulis_footer(); ?>