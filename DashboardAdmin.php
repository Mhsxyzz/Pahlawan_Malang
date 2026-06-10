<?php
// ============================================================
// DashboardAdmin.php — Halaman utama / ringkasan statistik
// ============================================================
require_once 'admin_layout.php';

// ===== LOGIKA POST =====
$alert_type = ''; $alert_message = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $action = $_POST['action'] ?? '';

    // ----- FILTER GRAFIK -----
    if ($action === 'filter_chart') {
        $_SESSION['chart_filter'] = $_POST['time_filter'] ?? 'bulan';
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }

    // ----- TAMBAH CATATAN -----
    if ($action === 'add_note') {
        $title     = mysqli_real_escape_string($koneksi, trim($_POST['note_title'] ?? ''));
        $note_date = mysqli_real_escape_string($koneksi, $_POST['note_date'] ?? '');
        if (!empty($title)) {
            $ok = mysqli_query($koneksi, "INSERT INTO notes (title, note_date) VALUES ('$title', '$note_date')");
            if ($ok) { header("Location: " . $_SERVER['PHP_SELF']); exit(); }
            $alert_type = 'danger'; $alert_message = "Gagal menyimpan catatan: " . mysqli_error($koneksi);
        } else {
            $alert_type = 'danger'; $alert_message = "Teks kegiatan tidak boleh kosong!";
        }
    }

    // ----- HAPUS CATATAN -----
    if ($action === 'delete_note') {
        $note_id = (int)($_POST['note_id'] ?? 0);
        mysqli_query($koneksi, "DELETE FROM notes WHERE id = $note_id");
        header("Location: " . $_SERVER['PHP_SELF']); exit();
    }
}

// ===== TANGKAP ?status= dari redirect file lain =====
$status_redirect = $_GET['status'] ?? '';
if ($status_redirect === 'success_tambah') { $alert_type = 'success'; $alert_message = 'Artikel baru berhasil dipublikasikan!'; }
elseif ($status_redirect === 'success_edit')  { $alert_type = 'success'; $alert_message = 'Artikel berhasil diperbarui!'; }
elseif ($status_redirect === 'success_hapus') { $alert_type = 'success'; $alert_message = 'Artikel berhasil dihapus!'; }
elseif ($status_redirect === 'error')         { $alert_type = 'danger';  $alert_message = 'Terjadi kesalahan, silakan coba lagi.'; }

// ===== DATA GRAFIK & WAKTU =====
if (!isset($_SESSION['chart_filter'])) $_SESSION['chart_filter'] = 'bulan';
$chart_data = [
    'hari'   => ['00:00' => 30, '04:00' => 15, '08:00' => 120, '12:00' => 240, '16:00' => 310, '20:00' => 185],
    'minggu' => ['Sen' => 42, 'Sel' => 51, 'Rab' => 48, 'Kam' => 62, 'Jum' => 59, 'Sab' => 80, 'Min' => 90],
    'bulan'  => ['Minggu 1' => 150, 'Minggu 2' => 230, 'Minggu 3' => 300, 'Minggu 4' => 223],
    'tahun'  => ['Jan' => 120, 'Feb' => 150, 'Mar' => 180, 'Apr' => 210, 'Mei' => 240, 'Jun' => 220],
];
$active_filter = $_SESSION['chart_filter'];
$current_chart = $chart_data[$active_filter];
$max_value     = max($current_chart);

$daftar_hari  = ['Minggu','Senin','Selasa','Rabu','Kamis','Jumat','Sabtu'];
$daftar_bulan = [1=>'Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
$hari_ini           = $daftar_hari[date('w')];
$tanggal_ini        = date('j');
$bulan_ini          = $daftar_bulan[(int)date('n')];
$tahun_ini          = date('Y');
$jam_ini            = date('H:i:s');
$waktu_sekarang_php = "{$hari_ini}, {$tanggal_ini} {$bulan_ini} {$tahun_ini} — {$jam_ini}";

// ===== STATISTIK =====
$q = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM artikel");
$total_artikel = mysqli_fetch_assoc($q)['total'] ?? 0;
$q = mysqli_query($koneksi, "SELECT SUM(views) as total_views FROM artikel");
$total_views = mysqli_fetch_assoc($q)['total_views'] ?? 0;
$q = mysqli_query($koneksi, "SELECT COUNT(*) as total FROM users");
$total_user = mysqli_fetch_assoc($q)['total'] ?? 0;
$q_pengunjung = @mysqli_query($koneksi, "SELECT COUNT(*) as total FROM pengunjung");
$total_pengunjung = $q_pengunjung ? (mysqli_fetch_assoc($q_pengunjung)['total'] ?? 0) : $total_views * 2;

// ===== RENDER =====
renderHead('Dashboard Admin');
renderAdminLayout('dashboard', 'Dashboard', true, $waktu_sekarang_php);
?>

    <?php if (!empty($alert_message)): ?>
      <div class="alert-banner <?php echo $alert_type; ?>">
        <i class="fas <?php echo $alert_type === 'success' ? 'fa-check-circle' : 'fa-exclamation-circle'; ?>"></i>
        <?php echo $alert_message; ?>
      </div>
    <?php endif; ?>

    <div class="cards-grid">
    <div class="card-single">
        <div>
            <span>Pengunjung</span>
            <h1><?php echo number_format($total_pengunjung); ?></h1>
            <small class="success"><i class="fas fa-arrow-up"></i> 5.6%</small>
        </div>
        <div class="card-icon"><i class="fas fa-users"></i></div>
    </div>
    <div class="card-single">
        <div>
            <span>Artikel Dibaca</span>
            <h1><?php echo number_format($total_views); ?></h1>
            <small class="success"><i class="fas fa-arrow-up"></i> 1.2%</small>
        </div>
        <div class="card-icon"><i class="fas fa-book-open"></i></div>
    </div>
    <div class="card-single">
        <div>
            <span>Total Artikel</span>
            <h1><?php echo $total_artikel; ?></h1>
            <small class="success" style="background:var(--accent-light);color:var(--accent);"><i class="fas fa-plus"></i> Baru</small>
        </div>
        <div class="card-icon"><i class="fas fa-file-alt"></i></div>
    </div>
    <div class="card-single">
        <div>
            <span>Pengguna Aktif</span>
            <h1><?php echo $total_user; ?></h1>
            <small class="success"><i class="fas fa-circle" style="font-size:8px;"></i> Live</small>
        </div>
        <div class="card-icon"><i class="fas fa-user-check"></i></div>
    </div>
</div>

      <div class="recent-grid">
        <div class="card">
                <div class="card-header">
        <h3>Analisis Pengunjung</h3>
        <form method="POST" action="" style="display: flex; gap: 8px; align-items: center; margin: 0;">
          <input type="hidden" name="action" value="filter_chart">
          <select class="filter-select" name="time_filter" style="padding: 6px 12px; border-radius: 6px;">
            <option value="hari" <?php echo ($active_filter === 'hari') ? 'selected' : ''; ?>>1 Hari</option>
            <option value="minggu" <?php echo ($active_filter === 'minggu') ? 'selected' : ''; ?>>1 Minggu</option>
            <option value="bulan" <?php echo ($active_filter === 'bulan') ? 'selected' : ''; ?>>1 Bulan</option>
            <option value="tahun" <?php echo ($active_filter === 'tahun') ? 'selected' : ''; ?>>1 Tahun</option>
          </select>
          <button type="submit" class="btn-primary" style="padding: 6px 12px; font-size: 12px; border-radius: 6px; cursor: pointer;">Pilih</button>
        </form>
      </div>
          <div class="php-bar-chart">
            <?php foreach ($current_chart as $label => $val): 
              $height_percentage = ($val / $max_value) * 100;
            ?>
              <div class="chart-column">
                <div class="bar-pill" style="height: <?php echo $height_percentage; ?>%;">
                  <span class="bar-pill-value"><?php echo $val; ?></span>
                </div>
              </div>
            <?php endforeach; ?>
          </div>
          <div style="display:flex; justify-content: space-between;">
             <?php foreach ($current_chart as $label => $val): ?>
                <div style="flex:1;" class="column-label"><?php echo $label; ?></div>
             <?php endforeach; ?>
          </div>
        </div>

        <div class="card">
          <div class="card-header"><h3>Notes & Agenda</h3></div>
          <form class="notes-form" method="POST" action="">
            <input type="hidden" name="action" value="add_note">
            <input type="text" name="note_title" placeholder="Tulis rencana kegiatan..." required>
            <div class="notes-form-row">
              <input type="date" name="note_date" value="<?php echo date('Y-m-d'); ?>">
              <button type="submit" class="btn-primary">Tambah</button>
            </div>
          </form>
          <ul class="notes-list">
            <?php 
            $queryNotes = mysqli_query($koneksi, "SELECT * FROM notes ORDER BY id DESC");
            while ($note = mysqli_fetch_assoc($queryNotes)): 
                $date_obj = date_create($note['note_date']);
                $months = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
                $formatted_date = date_format($date_obj, 'j ') . $months[date_format($date_obj, 'n') - 1] . date_format($date_obj, ' Y');
            ?>
              <li class="note-item">
                <div class="note-content">
                  <h5><?php echo htmlspecialchars($note['title']); ?></h5>
                  <small><i class="far fa-calendar-alt"></i> <?php echo $formatted_date; ?></small>
                </div>
                <form method="POST" action="" style="display:inline;">
                  <input type="hidden" name="action" value="delete_note">
                  <input type="hidden" name="note_id" value="<?php echo $note['id']; ?>">
                  <button type="submit" class="btn-delete"><i class="fas fa-trash-alt"></i></button>
                </form>
              </li>
            <?php endwhile; ?>
          </ul>
        </div>

       <div class="card activity-list">
      <div class="card-header"><h3>Aktivitas Terbaru</h3></div>
      <ul>
        <?php
        $queryAktif = mysqli_query($koneksi, "SELECT * FROM aktivitas ORDER BY id DESC LIMIT 5");
        if (mysqli_num_rows($queryAktif) > 0) {
            while ($aktif = mysqli_fetch_assoc($queryAktif)):
                $waktu = date('H:i', strtotime($aktif['tanggal']));
        ?>
              <li class="<?php echo htmlspecialchars($aktif['tipe']); ?>" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                <span><?php echo htmlspecialchars($aktif['deskripsi']); ?></span>
                <span style="font-size: 11px; color: #888; background: rgba(0,0,0,0.05); padding: 2px 6px; border-radius: 12px; margin-left: 10px; white-space: nowrap;">
                    <i class="far fa-clock"></i> <?php echo $waktu; ?>
                </span>
              </li>
        <?php 
            endwhile;
        } else {
            echo '<li class="dot-orange">Belum ada catatan aktivitas terbaru.</li>';
        }
        ?>
      </ul>
    </div>
    </div>

  </div>

<?php renderModals(); ?>
</body>
</html>
