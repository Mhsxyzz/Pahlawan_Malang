<?php
// ============================================================
// artikel_saya.php — Halaman Semua Artikel Milik Penulis
// ============================================================
require_once 'penulis_guard.php';

// ===================================================
// DATA
// ===================================================
$queryArtikel = mysqli_query($koneksi, "SELECT * FROM artikel WHERE id_penulis = $user_id ORDER BY id DESC");

// ===================================================
// RENDER HTML
// ===================================================
render_penulis_shell('artikel_saya.php', 'Artikel Saya', '', $alert_type, $alert_message);
?>

<div class="card">
  <div class="card-header">
    <h3><i class="fas fa-book-open" style="color:var(--accent);margin-right:6px;"></i> Semua Artikel Saya</h3>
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
            <th>Tanggal Pembuatan</th>
            <th style="text-align:center;">Status</th>
            <th style="text-align:center;">Alasan Penolakan</th>
            <th style="text-align:right;">Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($art = mysqli_fetch_assoc($queryArtikel)): ?>
          <tr>
            <td><strong style="font-size:14px;color:var(--text-main);"><?= htmlspecialchars($art['judul']) ?></strong></td>
            <td><small style="color:var(--text-muted);font-weight:500;"><?= date('d M Y', strtotime($art['created_at'] ?? 'now')) ?></small></td>
            <td style="text-align:center;">
              <?php if ($art['status'] === 'published'): ?>
                <span class="badge-status off">Published</span>
              <?php elseif ($art['status'] === 'rejected'): ?>
                <span class="badge-status rejected">Rejected</span>
              <?php else: ?>
                <span class="badge-status on">Pending</span>
              <?php endif; ?>
            </td>
            <td style="text-align:center;max-width:250px;word-wrap:break-word;">
              <?php if ($art['status'] === 'rejected' && !empty($art['alasan_tolak'])): ?>
                <div style="font-size:12px;color:var(--danger);background:var(--danger-light);padding:6px 10px;border-radius:8px;border:1px solid rgba(239,68,68,.15);text-align:left;display:inline-block;line-height:1.4;">
                  <i class="fas fa-info-circle"></i> <?= htmlspecialchars($art['alasan_tolak']) ?>
                </div>
              <?php else: ?>
                <span style="color:var(--text-muted);font-weight:600;">—</span>
              <?php endif; ?>
            </td>
            <td style="text-align:right;">
              <a href="detail_artikel_penulis.php?id=<?= $art['id'] ?>" class="btn-secondary" style="padding:6px 12px;font-size:12px;text-decoration:none;margin-right:4px;">
                <i class="fas fa-eye" style="color:var(--accent);"></i> Detail
              </a>
              <a href="edit_artikel_penulis.php?id=<?= $art['id'] ?>" class="btn-secondary" style="padding:6px 12px;font-size:12px;text-decoration:none;">
                <i class="fas fa-edit" style="color:var(--accent);"></i> Edit
              </a>
            </td>
          </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    <?php endif; ?>
  </div>
</div>

<?php render_penulis_footer(); ?>