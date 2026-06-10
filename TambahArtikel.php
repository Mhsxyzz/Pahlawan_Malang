<?php
require_once 'penulis_guard.php';

$waktu_sekarang = date('d M Y H:i') . ' WIB';

// ==========================================
// PROSES SUBMIT ARTIKEL
// ==========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $judul    = mysqli_real_escape_string($koneksi, trim($_POST['judul'] ?? ''));
    $kategori = mysqli_real_escape_string($koneksi, trim($_POST['kategori'] ?? ''));
    $isi      = mysqli_real_escape_string($koneksi, trim($_POST['isi'] ?? ''));

    $status = 'pending';
    $gambar = '';

    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === 0) {

        $allowed = ['jpg','jpeg','png','webp'];
        $ext = strtolower(pathinfo($_FILES['gambar']['name'], PATHINFO_EXTENSION));

        if (in_array($ext, $allowed)) {

            if (!is_dir('uploads/artikel')) {
                mkdir('uploads/artikel', 0777, true);
            }

            $gambar = 'uploads/artikel/' . uniqid('cover_') . '.' . $ext;

            move_uploaded_file(
                $_FILES['gambar']['tmp_name'],
                $gambar
            );
        }
    }

    if (empty($judul) || empty($isi)) {

        $_SESSION['alert_type'] = 'danger';
        $_SESSION['alert_message'] = 'Judul dan isi artikel wajib diisi.';

    } else {

        $sql = "INSERT INTO artikel
        (
            judul,
            kategori,
            isi,
            gambar,
            id_penulis,
            status,
            created_at
        )
        VALUES
        (
            '$judul',
            '$kategori',
            '$isi',
            '$gambar',
            $user_id,
            '$status',
            NOW()
        )";

        if (mysqli_query($koneksi, $sql)) {

            $_SESSION['alert_type'] = 'success';
            $_SESSION['alert_message'] =
                'Artikel berhasil dikirim dan menunggu review admin.';

            header('Location: DashboardPenulis.php');
            exit();

        } else {

            $_SESSION['alert_type'] = 'danger';
            $_SESSION['alert_message'] =
                'Gagal menyimpan artikel: ' . mysqli_error($koneksi);
        }
    }
}

// ==========================================
// TAMPILKAN SHELL DASHBOARD
// ==========================================
render_penulis_shell(
    'TambahArtikel.php',
    'Tulis Artikel',
    $waktu_sekarang,
    $alert_type,
    $alert_message
);
?>

<style>
.form-wrapper{
    max-width:1800px;
}

.form-card{
    background:var(--card-bg);
    border:1px solid var(--border);
    border-radius:16px;
    padding:24px;
}

.form-card h3{
    margin-bottom:20px;
    font-size:18px;
}

.form-group{
    margin-bottom:18px;
}

.form-group label{
    display:block;
    margin-bottom:8px;
    font-size:13px;
    font-weight:600;
    color:var(--text-muted);
}

.form-group input,
.form-group select,
.form-group textarea{
    width:100%;
    padding:12px 14px;
    border:1px solid var(--border);
    border-radius:10px;
    background:var(--bg-body);
    color:var(--text-main);
    font-family:inherit;
}

.form-group textarea{
    min-height:250px;
    resize:vertical;
}

.form-actions{
    margin-top:25px;
    display:flex;
    gap:10px;
}
</style>

<div class="form-wrapper">

    <div class="form-card">

        <h3>
            <i class="fas fa-pen-nib"
               style="color:var(--accent);margin-right:8px;">
            </i>
            Buat Artikel Baru
        </h3>

        <form method="POST" enctype="multipart/form-data">

            <div class="form-group">
                <label>Judul Artikel</label>
                <input
                    type="text"
                    name="judul"
                    required
                    placeholder="Masukkan judul artikel">
            </div>

            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori" required>
                    <option value="">Pilih Kategori</option>
                    <option value="Sejarah Nasional">
                        Sejarah Nasional
                    </option>
                    <option value="Biografi Tokoh">
                        Biografi Tokoh
                    </option>
                    <option value="Situs Sejarah">
                        Situs Sejarah
                    </option>
                    <option value="Edukasi Budaya">
                        Edukasi Budaya
                    </option>
                </select>
            </div>

            <div class="form-group">
                <label>Gambar Sampul (Opsional)</label>
                <input
                    type="file"
                    name="gambar"
                    accept=".jpg,.jpeg,.png,.webp">
            </div>

            <div class="form-group">
                <label>Isi Artikel</label>
                <textarea
                    name="isi"
                    required
                    placeholder="Tuliskan artikel lengkap di sini..."></textarea>
            </div>

            <div class="form-actions">

                <button type="submit" class="btn-primary">
                    <i class="fas fa-paper-plane"></i>
                    Kirim Artikel
                </button>

                <a href="DashboardPenulis.php"
                   class="btn-secondary">
                    Batal
                </a>

            </div>

        </form>

    </div>

</div>

<?php render_penulis_footer(); ?>