<?php
// ============================================================
// pengelola_artikel.php — Admin: kelola artikel + review revisi
// ============================================================
require_once 'admin_layout.php';

// ===================================================
// LOGIKA POST
// ===================================================
$alert_type = ''; $alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action     = $_POST['action']     ?? '';
    $id_artikel = (int)($_POST['id_artikel'] ?? 0);

    // ----- HAPUS ARTIKEL -----
    if ($action === 'delete_artikel') {
        $ok = mysqli_query($koneksi, "DELETE FROM artikel WHERE id = $id_artikel");
        $alert_type    = $ok ? 'success' : 'danger';
        $alert_message = $ok ? 'Artikel berhasil dihapus!' : 'Gagal: ' . mysqli_error($koneksi);
    }

    // ----- SETUJUI ARTIKEL BARU (publish) -----
    if ($action === 'approve_artikel') {
        $ok = mysqli_query($koneksi, "UPDATE artikel SET status = 'published' WHERE id = $id_artikel");
        $alert_type    = $ok ? 'success' : 'danger';
        $alert_message = $ok ? 'Artikel berhasil dipublikasikan!' : 'Gagal: ' . mysqli_error($koneksi);
    }

    // ----- TOLAK ARTIKEL BARU -----
    if ($action === 'reject_artikel') {
        $ok = mysqli_query($koneksi, "UPDATE artikel SET status = 'rejected' WHERE id = $id_artikel");
        $alert_type    = $ok ? 'success' : 'danger';
        $alert_message = $ok ? 'Artikel ditolak!' : 'Gagal: ' . mysqli_error($koneksi);
    }

    // ----- TERIMA REVISI PENULIS → terapkan draft ke isi asli -----
    if ($action === 'terima_revisi') {
        // Ambil draft dari kolom edit
        $qDraft = mysqli_query($koneksi, "SELECT judul_edit, kategori_edit, isi_edit FROM artikel WHERE id = $id_artikel");
        $draft  = mysqli_fetch_assoc($qDraft);

        if ($draft && !empty($draft['isi_edit'])) {
            $judul_baru    = mysqli_real_escape_string($koneksi, $draft['judul_edit']);
            $kategori_baru = mysqli_real_escape_string($koneksi, $draft['kategori_edit']);
            $isi_baru      = mysqli_real_escape_string($koneksi, $draft['isi_edit']);

            // Terapkan ke kolom asli, bersihkan kolom draft
            $ok = mysqli_query($koneksi,
                "UPDATE artikel
                 SET judul           = '$judul_baru',
                     kategori        = '$kategori_baru',
                     isi             = '$isi_baru',
                     judul_edit      = NULL,
                     kategori_edit   = NULL,
                     isi_edit        = NULL,
                     has_pending_edit= 0,
                     alasan_tolak    = NULL,
                     status          = 'published'
                 WHERE id = $id_artikel"
            );
            $alert_type    = $ok ? 'success' : 'danger';
            $alert_message = $ok ? 'Revisi diterima! Artikel telah diperbarui dan dipublikasikan.' : 'Gagal: ' . mysqli_error($koneksi);
        } else {
            $alert_type    = 'danger';
            $alert_message = 'Draft revisi tidak ditemukan!';
        }
    }

    // ----- TOLAK ARTIKEL BARU DENGAN ALASAN -----
    if ($action === 'reject_dengan_alasan') {
        $alasan = mysqli_real_escape_string($koneksi, trim($_POST['alasan'] ?? ''));
        if (empty($alasan)) {
            $alert_type    = 'danger';
            $alert_message = 'Wajib mengisi alasan penolakan!';
        } else {
            $ok = mysqli_query($koneksi,
                "UPDATE artikel
                 SET status       = 'rejected',
                     alasan_tolak = '$alasan'
                 WHERE id = $id_artikel"
            );
            $alert_type    = $ok ? 'success' : 'danger';
            $alert_message = $ok ? 'Artikel ditolak. Alasan telah dikirim ke penulis.' : 'Gagal: ' . mysqli_error($koneksi);
        }
    }

    // ----- TOLAK REVISI PENULIS → simpan alasan, bersihkan draft -----
    if ($action === 'tolak_revisi') {
        $alasan = mysqli_real_escape_string($koneksi, trim($_POST['alasan'] ?? ''));
        if (empty($alasan)) {
            $alert_type    = 'danger';
            $alert_message = 'Wajib mengisi alasan penolakan!';
        } else {
            $ok = mysqli_query($koneksi,
                "UPDATE artikel
                 SET judul_edit      = NULL,
                     kategori_edit   = NULL,
                     isi_edit        = NULL,
                     has_pending_edit= 0,
                     alasan_tolak    = '$alasan',
                     status          = 'rejected'
                 WHERE id = $id_artikel"
            );
            $alert_type    = $ok ? 'success' : 'danger';
            $alert_message = $ok ? 'Revisi ditolak. Alasan telah dikirim ke penulis.' : 'Gagal: ' . mysqli_error($koneksi);
        }
    }
}

// Tangkap ?status= dari redirect
$s = $_GET['status'] ?? '';
if ($s === 'success_tambah') { $alert_type = 'success'; $alert_message = 'Artikel baru berhasil dipublikasikan!'; }
elseif ($s === 'success_edit') { $alert_type = 'success'; $alert_message = 'Artikel berhasil diperbarui!'; }
elseif ($s === 'error')        { $alert_type = 'danger';  $alert_message = 'Terjadi kesalahan, silakan coba lagi.'; }

// ===================================================
// QUERY & PENCARIAN
// ===================================================
$search    = isset($_GET['search_artikel']) ? mysqli_real_escape_string($koneksi, trim($_GET['search_artikel'])) : '';
$query_str = "SELECT a.*, u.nama as nama_penulis FROM artikel a LEFT JOIN users u ON a.id_penulis = u.id WHERE 1=1";
if ($search !== '') {
    $query_str .= " AND (a.judul LIKE '%$search%' OR a.kategori LIKE '%$search%' OR a.status LIKE '%$search%')";
}
$query_str .= " ORDER BY a.id DESC";

// ===================================================
// RENDER HTML
// ===================================================
renderHead('Pengelola Artikel');
renderAdminLayout('pengelola-artikel', 'Pengelola Artikel');
?>

<?php if (!empty($alert_message)): ?>
  <div class="alert-banner <?php echo $alert_type; ?>">
    <i class="fas <?php echo $alert_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
    <?php echo $alert_message; ?>
  </div>
<?php endif; ?>

<!-- CSS TAMBAHAN: SHIMMER LOADING BADGE -->
<style>
  @keyframes shimmer {
    0%   { background-position: -400px 0; }
    100% { background-position: 400px 0; }
  }
  .badge-revisi {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 4px 10px; border-radius: 8px; font-size: 11px; font-weight: 700;
    background: linear-gradient(90deg, #fef3c7 25%, #fde68a 50%, #fef3c7 75%);
    background-size: 400px 100%;
    animation: shimmer 1.6s infinite linear;
    color: #92400e; white-space: nowrap; cursor: default;
  }
  /* Modal tolak revisi */
  .modal-tolak-overlay {
    position: fixed; top:0; left:0; width:100%; height:100%;
    background: rgba(0,0,0,.5); display:flex; align-items:center; justify-content:center;
    z-index: 9999; opacity:0; pointer-events:none; transition:.3s;
  }
  .modal-tolak-overlay.open { opacity:1; pointer-events:auto; }
  .modal-tolak-card {
    background: var(--card-bg); width:480px; padding:28px;
    border-radius:16px; border:1px solid var(--border);
    transform:scale(.9); transition:.3s;
  }
  .modal-tolak-overlay.open .modal-tolak-card { transform:scale(1); }
</style>

<div class="card">
  <div class="card-header" style="display:flex;justify-content:space-between;align-items:center;margin-bottom:20px;">
    <div>
      <h3><i class="fas fa-edit"></i> Pengelola Artikel &amp; Konten</h3>
      <!-- <p style="color:var(--text-muted);font-size:13px;margin-top:4px;">
        Kelola artikel sejarah. Badge <span class="badge-revisi" style="animation:none;background:#fef3c7;"><i class="fas fa-pen"></i> Ada Revisi</span> menandakan penulis telah mengirim perubahan.
      </p> -->
    </div>
    <a href="tambah_artikel.php" class="btn-primary" style="text-decoration:none;display:inline-flex;align-items:center;gap:8px;">
      <i class="fas fa-plus"></i> Tambah Artikel
    </a>
  </div>

  <!-- FORM PENCARIAN -->
  <div style="background:var(--bg-body);padding:12px;border-radius:14px;border:1px solid var(--border);margin-bottom:24px;max-width:480px;">
    <form method="GET" action="pengelola_artikel.php" style="display:flex;gap:8px;align-items:center;margin:0;">
      <div style="position:relative;flex:1;">
        <i class="fas fa-search" style="position:absolute;left:14px;top:50%;transform:translateY(-50%);color:var(--text-muted);font-size:13px;"></i>
        <input type="text" name="search_artikel" placeholder="Cari judul, kategori, atau status..."
          value="<?= htmlspecialchars($search) ?>"
          style="padding:10px 14px 10px 38px;border:1px solid transparent;border-radius:10px;background:transparent;color:var(--text-main);font-family:inherit;font-size:13px;width:100%;outline:none;">
      </div>
      <button type="submit" class="btn-primary" style="padding:10px 16px;border-radius:10px;font-size:13px;">Cari</button>
      <?php if ($search !== ''): ?>
        <a href="pengelola_artikel.php" class="btn-secondary" style="padding:10px 14px;border-radius:10px;display:flex;align-items:center;text-decoration:none;"><i class="fas fa-sync-alt"></i></a>
      <?php endif; ?>
    </form>
  </div>

  <!-- TABEL ARTIKEL -->
  <div class="laporan-table-container">
    <table class="laporan-table">
      <thead>
        <tr>
          <th style="width:50px;text-align:center;">No</th>
          <th>Judul &amp; Penulis</th>
          <th>Kategori</th>
          <th style="text-align:center;">Views</th>
          <th style="text-align:center;">Status</th>
          <th style="text-align:center;width:180px;">Banding</th>
          <th style="text-align:center;width:180px;">Revisi</th>
          <th style="text-align:center;width:240px;">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <?php
        $no = 1;
        $result = mysqli_query($koneksi, $query_str);
        if (mysqli_num_rows($result) > 0):
          while ($row = mysqli_fetch_assoc($result)):
            $has_revisi = (int)($row['has_pending_edit'] ?? 0) === 1;
        ?>
        <tr id="row-<?= $row['id'] ?>">
          <td style="text-align:center;font-weight:600;color:var(--text-muted);"><?= $no++ ?></td>
          <td>
            <strong style="font-size:14px;"><?= htmlspecialchars($row['judul']) ?></strong>
            <?php if ($has_revisi): ?>
              <span style="font-size:10px;background:var(--accent-light);color:var(--accent);padding:1px 6px;border-radius:6px;font-weight:700;margin-left:6px;">DRAFT BARU</span>
            <?php endif; ?>
            <div style="font-size:11px;color:var(--text-muted);margin-top:2px;">
              <i class="far fa-user" style="margin-right:3px;"></i><?= htmlspecialchars($row['nama_penulis'] ?? 'N/A') ?>
              &nbsp;·&nbsp; ID: <?= $row['id'] ?>
            </div>
          </td>
          <td>
            <span class="laporan-badge biasa" style="text-transform:capitalize;">
              <?= htmlspecialchars($row['kategori'] ?? 'Sejarah') ?>
            </span>
          </td>
          <td style="text-align:center;font-weight:600;">
            <i class="far fa-eye" style="color:var(--text-muted);margin-right:4px;"></i><?= number_format($row['views'] ?? 0) ?>
          </td>
          <td style="text-align:center;">
            <?php if (($row['status'] ?? '') === 'pending'): ?>
              <span style="padding:4px 10px;border-radius:8px;font-size:11px;font-weight:700;background:var(--danger-light);color:var(--danger);white-space:nowrap;">
                <i class="fas fa-clock"></i> Pending
              </span>
            <?php elseif (($row['status'] ?? '') === 'rejected'): ?>
              <span style="padding:4px 10px;border-radius:8px;font-size:11px;font-weight:700;background:#fee2e2;color:#ef4444;white-space:nowrap;">
                <i class="fas fa-times-circle"></i> Rejected
              </span>
            <?php else: ?>
              <span style="padding:4px 10px;border-radius:8px;font-size:11px;font-weight:700;background:var(--success-light);color:var(--success);white-space:nowrap;">
                <i class="fas fa-check-circle"></i> Published
              </span>
            <?php endif; ?>
          </td>

          <!-- KOLOM BANDING -->
          <td style="text-align:center;white-space:nowrap;">
            <?php if ($has_revisi): ?>
              <!-- Tombol Terima / Tolak Revisi -->
              <div style="display:flex;gap:5px;justify-content:center;flex-wrap:wrap;">
                <form method="POST" action="pengelola_artikel.php" style="display:inline;" onsubmit="return confirm('Terapkan revisi ini? Isi artikel akan diperbarui.');">
                  <input type="hidden" name="action" value="terima_revisi">
                  <input type="hidden" name="id_artikel" value="<?= $row['id'] ?>">
                  <button type="submit" style="padding:5px 12px;border-radius:6px;border:none;cursor:pointer;font-size:11px;font-weight:700;background:#10b981;color:#fff;display:inline-flex;align-items:center;gap:5px;">
                    <i class="fas fa-check"></i> Terima
                  </button>
                </form>
                <button type="button"
                  onclick="bukaModalTolak(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['judul'])) ?>')"
                  style="padding:5px 12px;border-radius:6px;border:none;cursor:pointer;font-size:11px;font-weight:700;background:#ef4444;color:#fff;display:inline-flex;align-items:center;gap:5px;">
                  <i class="fas fa-times"></i> Tolak
                </button>
              </div>
            <?php elseif (($row['status'] ?? '') === 'pending'): ?>
              <!-- Artikel baru pending (bukan revisi) -->
              <div style="display:flex;gap:5px;justify-content:center;">
                <form method="POST" action="pengelola_artikel.php" style="display:inline;">
                  <input type="hidden" name="action" value="approve_artikel">
                  <input type="hidden" name="id_artikel" value="<?= $row['id'] ?>">
                  <button type="submit" style="padding:5px 12px;border-radius:6px;border:none;cursor:pointer;font-size:11px;font-weight:700;background:#10b981;color:#fff;">
                    <i class="fas fa-check"></i> Setujui
                  </button>
                </form>
                <button type="button"
                  onclick="bukaModalTolak(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['judul'])) ?>', true)"
                  style="padding:5px 12px;border-radius:6px;border:none;cursor:pointer;font-size:11px;font-weight:700;background:#ef4444;color:#fff;">
                  <i class="fas fa-times"></i> Reject
                </button>
              </div>
            <?php else: ?>
              <span style="color:var(--text-muted);font-size:12px;font-style:italic;">—</span>
            <?php endif; ?>
          </td>

          <!-- KOLOM REVISI -->
          <td style="text-align:center;white-space:nowrap;">
            <?php if ($has_revisi): ?>
              <div style="display:flex;flex-direction:column;align-items:center;gap:6px;">
                <span class="badge-revisi" title="Penulis telah mengirim revisi, menunggu persetujuan Anda">
                  <i class="fas fa-pen-nib"></i> Ada Revisi
                </span>
                <button type="button"
                  onclick="bukaModalDraft(<?= $row['id'] ?>, '<?= addslashes(htmlspecialchars($row['judul_edit'] ?: $row['judul'])) ?>', `<?= addslashes(htmlspecialchars($row['isi_edit'] ?: '')) ?>`)"
                  style="padding:5px 12px;border-radius:6px;border:1px solid var(--accent);cursor:pointer;font-size:11px;font-weight:700;background:transparent;color:var(--accent);display:inline-flex;align-items:center;gap:5px;">
                  <i class="fas fa-eye"></i> Lihat
                </button>
              </div>
            <?php else: ?>
              <span style="color:var(--text-muted);font-size:12px;font-style:italic;">—</span>
            <?php endif; ?>
          </td>

          <!-- KOLOM AKSI -->
          <td style="text-align:right;white-space:nowrap;">
            <a href="detail_artikel.php?id=<?= $row['id'] ?>" class="btn-secondary" style="padding:6px 10px;font-size:12px;text-decoration:none;margin-right:4px;" target="_blank">
              <i class="fas fa-eye" style="color:var(--accent);"></i>
            </a>
            <a href="edit_artikel.php?id=<?= $row['id'] ?>" class="btn-primary" style="padding:6px 10px;font-size:12px;text-decoration:none;background:#f59e0b;margin-right:4px;">
              <i class="fas fa-pencil-alt"></i>
            </a>
            <form method="POST" action="pengelola_artikel.php" style="display:inline-block;" onsubmit="return confirm('Hapus artikel ini secara permanen?');">
              <input type="hidden" name="action" value="delete_artikel">
              <input type="hidden" name="id_artikel" value="<?= $row['id'] ?>">
              <button type="submit" style="padding:6px 10px;font-size:12px;background:rgba(239,68,68,.1);color:var(--danger);border:none;border-radius:8px;cursor:pointer;">
                <i class="fas fa-trash-alt"></i>
              </button>
            </form>
          </td>
        </tr>
        <?php endwhile; else: ?>
        <tr>
          <td colspan="8" style="text-align:center;padding:36px;color:var(--text-muted);">
            <i class="fas fa-newspaper" style="font-size:32px;display:block;margin-bottom:10px;opacity:.3;"></i>
            Tidak ada data artikel yang ditemukan.
          </td>
        </tr>
        <?php endif; ?>
      </tbody>
    </table>
  </div>
</div>

<!-- ===== MODAL: TOLAK REVISI / REJECT ===== -->
<div class="modal-tolak-overlay" id="modalTolakOverlay">
  <div class="modal-tolak-card">
    <div style="font-size:16px;font-weight:700;margin-bottom:6px;display:flex;align-items:center;gap:8px;color:var(--danger);">
      <i class="fas fa-times-circle"></i>
      <span id="modalTolakTitle">Tolak Revisi</span>
    </div>
    <p style="font-size:13px;color:var(--text-muted);margin-bottom:20px;" id="modalTolakDesc">
      Berikan alasan penolakan agar penulis dapat memperbaikinya.
    </p>
    <form method="POST" action="pengelola_artikel.php" id="formTolak">
      <input type="hidden" name="id_artikel" id="tolakIdArtikel">
      <input type="hidden" name="action" id="tolakAction" value="tolak_revisi">
      <div class="form-group" style="margin-bottom:16px;">
        <label style="font-size:12px;font-weight:700;color:var(--text-muted);display:block;margin-bottom:6px;">
          Alasan Penolakan <span style="color:var(--danger);">*</span>
        </label>
        <textarea name="alasan" id="inputAlasan" rows="4" required
          placeholder="Contoh: Isi artikel masih kurang lengkap pada bagian latar belakang sejarah..."
          style="width:100%;padding:12px 14px;border:1px solid var(--border);border-radius:10px;font-family:inherit;font-size:13px;outline:none;background:var(--bg-body);color:var(--text-main);resize:vertical;"></textarea>
      </div>
      <div style="display:flex;justify-content:flex-end;gap:10px;">
        <button type="button" onclick="tutupModalTolak()" class="btn-secondary">Batal</button>
        <button type="submit" class="btn-primary" style="background:var(--danger);">
          <i class="fas fa-times-circle"></i> Kirim Penolakan
        </button>
      </div>
    </form>
  </div>
</div>

<!-- ===== MODAL: LIHAT ISI DRAFT REVISI ===== -->
<div class="modal-tolak-overlay" id="modalDraftOverlay">
  <div class="modal-tolak-card" style="width:600px;max-width:95vw;">
    <div style="font-size:16px;font-weight:700;margin-bottom:16px;display:flex;align-items:center;gap:8px;color:var(--accent);">
      <i class="fas fa-file-alt"></i>
      <span>Draft Revisi: <span id="draftJudul" style="font-style:italic;"></span></span>
    </div>
    <div id="draftIsi"
      style="background:var(--bg-body);padding:16px;border-radius:10px;border:1px solid var(--border);font-size:13px;color:var(--text-muted);line-height:1.8;white-space:pre-wrap;max-height:360px;overflow-y:auto;">
    </div>
    <div style="display:flex;justify-content:flex-end;margin-top:20px;">
      <button type="button" onclick="tutupModalDraft()" class="btn-secondary">Tutup</button>
    </div>
  </div>
</div>

<script>
  // ----- MODAL TOLAK -----
  function bukaModalTolak(id, judul, isReject = false) {
    document.getElementById('tolakIdArtikel').value = id;
    document.getElementById('inputAlasan').value    = '';

    if (isReject) {
      document.getElementById('tolakAction').value = 'reject_artikel'; // tapi kita butuh alasan juga
      // Override: pakai reject_artikel + simpan alasan
      document.getElementById('tolakAction').value = 'reject_dengan_alasan';
      document.getElementById('modalTolakTitle').textContent = 'Tolak Artikel: ' + judul;
      document.getElementById('modalTolakDesc').textContent  = 'Berikan alasan penolakan agar penulis dapat memperbaiki artikelnya.';
    } else {
      document.getElementById('tolakAction').value = 'tolak_revisi';
      document.getElementById('modalTolakTitle').textContent = 'Tolak Revisi: ' + judul;
      document.getElementById('modalTolakDesc').textContent  = 'Berikan alasan penolakan agar penulis dapat memperbaiki revisinya.';
    }
    document.getElementById('modalTolakOverlay').classList.add('open');
    setTimeout(() => document.getElementById('inputAlasan').focus(), 100);
  }
  function tutupModalTolak() {
    document.getElementById('modalTolakOverlay').classList.remove('open');
  }

  // ----- MODAL LIHAT DRAFT -----
  function bukaModalDraft(id, judul, isi) {
    document.getElementById('draftJudul').textContent = judul;
    document.getElementById('draftIsi').textContent   = isi || '(Draft kosong)';
    document.getElementById('modalDraftOverlay').classList.add('open');
  }
  function tutupModalDraft() {
    document.getElementById('modalDraftOverlay').classList.remove('open');
  }

  // Klik di luar modal = tutup
  document.getElementById('modalTolakOverlay').addEventListener('click', function(e) {
    if (e.target === this) tutupModalTolak();
  });
  document.getElementById('modalDraftOverlay').addEventListener('click', function(e) {
    if (e.target === this) tutupModalDraft();
  });
</script>

<?php renderModals(); ?>
</body>
</html>