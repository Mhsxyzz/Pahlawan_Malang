<?php
// ============================================================
// edit_artikel_penulis.php — Form Edit Revisi Artikel (Penulis)
// Penulis mengisi draft revisi, disimpan ke kolom isi_edit.
// Artikel ASLI tidak berubah sampai admin menyetujui.
// ============================================================
require_once 'penulis_guard.php';

// ===================================================
// KEAMANAN: CEK ID & KEPEMILIKAN ARTIKEL
// ===================================================
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: DashboardPenulis.php"); exit();
}

$id_artikel = (int)$_GET['id'];

// Pastikan artikel ini milik penulis yang login
$query = mysqli_query($koneksi, "SELECT * FROM artikel WHERE id = $id_artikel AND id_penulis = $user_id");
$artikel = mysqli_fetch_assoc($query);

if (!$artikel) {
    $_SESSION['alert_type']    = 'danger';
    $_SESSION['alert_message'] = 'Artikel tidak ditemukan atau bukan milik Anda!';
    header("Location: DashboardPenulis.php"); exit();
}

// Tidak boleh edit jika sudah ada revisi pending
if ((int)($artikel['has_pending_edit'] ?? 0) === 1) {
    $_SESSION['alert_type']    = 'danger';
    $_SESSION['alert_message'] = 'Revisi Anda sedang menunggu persetujuan admin. Tunggu hasilnya dulu.';
    header("Location: DashboardPenulis.php"); exit();
}

// ===================================================
// LOGIKA POST — SIMPAN DRAFT REVISI
// ===================================================
$alert_type    = '';
$alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul_edit    = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['judul']    ?? '')));
    $kategori_edit = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['kategori'] ?? '')));
    $isi_edit      = mysqli_real_escape_string($koneksi, trim($_POST['isi'] ?? ''));

    if (empty($judul_edit) || empty($isi_edit)) {
        $alert_type    = 'danger';
        $alert_message = 'Judul dan isi artikel wajib diisi!';
    } else {
        // Simpan ke kolom draft, set has_pending_edit = 1, alasan_tolak dikosongkan
        $ok = mysqli_query($koneksi,
            "UPDATE artikel
             SET judul_edit       = '$judul_edit',
                 kategori_edit    = '$kategori_edit',
                 isi_edit         = '$isi_edit',
                 has_pending_edit = 1,
                 alasan_tolak     = NULL,
                 status           = 'pending'
             WHERE id = $id_artikel AND id_penulis = $user_id"
        );

        if ($ok) {
            $_SESSION['alert_type']    = 'success';
            $_SESSION['alert_message'] = 'Revisi berhasil dikirim! Menunggu persetujuan admin.';
            header("Location: DashboardPenulis.php"); exit();
        } else {
            $alert_type    = 'danger';
            $alert_message = 'Gagal menyimpan revisi: ' . mysqli_error($koneksi);
        }
    }
}

// Isi form: tampilkan draft kalau sudah ada, kalau belum tampilkan isi asli
$judul_form    = $artikel['judul_edit']    ?: $artikel['judul'];
$kategori_form = $artikel['kategori_edit'] ?: ($artikel['kategori'] ?? '');
$isi_form      = $artikel['isi_edit']      ?: ($artikel['isi'] ?? $artikel['konten'] ?? '');

// ===================================================
// RENDER HTML
// ===================================================
render_penulis_shell('edit_artikel_penulis.php', 'Edit Artikel', '', $alert_type, $alert_message);
?>

<div style="max-width:760px;">

  <!-- BACK BUTTON -->
  <a href="DashboardPenulis.php" style="display:inline-flex;align-items:center;gap:8px;color:var(--text-muted);text-decoration:none;font-size:14px;font-weight:600;margin-bottom:20px;transition:.2s;"
     onmouseover="this.style.color='var(--accent)'" onmouseout="this.style.color='var(--text-muted)'">
    <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
  </a>

  <div class="card">
    <h3 style="margin-bottom:6px;font-weight:700;">
      <i class="fas fa-pencil-alt" style="color:var(--accent);margin-right:6px;"></i> Edit Revisi Artikel
    </h3>
    <p style="color:var(--text-muted);font-size:13px;margin-bottom:8px;">
      Perubahan ini akan dikirim sebagai <strong>revisi</strong> dan menunggu persetujuan admin.
      Artikel asli tetap tampil sampai admin menyetujui.
    </p>

    <!-- INFO BANNER -->
    <div style="background:var(--accent-light);border:1px solid var(--accent);border-radius:10px;padding:12px 16px;margin-bottom:24px;font-size:13px;color:var(--accent);display:flex;align-items:flex-start;gap:10px;">
      <i class="fas fa-info-circle" style="margin-top:1px;flex-shrink:0;"></i>
      <span>Isi artikel <strong>asli tidak akan langsung berubah</strong>. Admin akan mereview dan memutuskan apakah menerima atau menolak revisi ini.</span>
    </div>

    <?php if (!empty($alert_message)): ?>
      <div class="alert-banner <?= $alert_type ?>" style="margin-bottom:20px;">
        <i class="fas <?= $alert_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle' ?>"></i>
        <?= htmlspecialchars($alert_message) ?>
      </div>
    <?php endif; ?>

    <form method="POST" action="edit_artikel_penulis.php?id=<?= $id_artikel ?>">

      <div class="form-group">
        <label>Judul Artikel</label>
        <input type="text" name="judul" value="<?= htmlspecialchars($judul_form) ?>" placeholder="Masukkan judul artikel..." required>
      </div>

      <div class="form-group">
        <label>Kategori Artikel</label>
        <select name="kategori">
          <option value="biografi"  <?= $kategori_form === 'biografi'  ? 'selected' : '' ?>>Biografi Tokoh Pahlawan</option>
          <option value="monumen"   <?= $kategori_form === 'monumen'   ? 'selected' : '' ?>>Situs &amp; Monumen Bersejarah</option>
          <option value="peristiwa" <?= $kategori_form === 'peristiwa' ? 'selected' : '' ?>>Peristiwa &amp; Tragedi Sejarah</option>
        </select>
      </div>

      <div class="form-group">
        <label>Isi Konten Utama</label>
        <textarea name="isi" rows="14" required placeholder="Tulis pembahasan sejarah lengkap di sini..."><?= htmlspecialchars($isi_form) ?></textarea>
      </div>

      <!-- PREVIEW ISI ASLI -->
      <details style="margin-bottom:24px;border:1px solid var(--border);border-radius:10px;padding:12px 16px;">
        <summary style="cursor:pointer;font-size:13px;font-weight:600;color:var(--text-muted);">
          <i class="fas fa-eye"></i> Lihat Isi Artikel Asli (sebagai perbandingan)
        </summary>
        <div style="margin-top:12px;padding:12px;background:var(--bg-body);border-radius:8px;font-size:13px;color:var(--text-muted);line-height:1.7;white-space:pre-wrap;">
          <?= htmlspecialchars($artikel['isi'] ?? $artikel['konten'] ?? '-') ?>
        </div>
      </details>

      <div style="display:flex;justify-content:flex-end;gap:10px;margin-top:10px;padding-top:20px;border-top:1px solid var(--border);">
        <a href="DashboardPenulis.php" class="btn-secondary" style="text-decoration:none;">
          <i class="fas fa-times"></i> Batal
        </a>
        <button type="submit" class="btn-primary">
          <i class="fas fa-paper-plane"></i> Kirim Revisi ke Admin
        </button>
      </div>

    </form>
  </div>
</div>

<?php render_penulis_footer(); ?>