<?php
// 1. JALANKAN SESSION
session_start();

// 2. PANGGIL KONEKSI DATABASE
require_once 'koneksi.php';

// SETTING WAKTU INDONESIA
date_default_timezone_set('Asia/Jakarta');

// 3. KEAMANAN: Cek apakah admin sudah melewati proses login.php?
if (!isset($_SESSION['admin_id'])) {
    header("Location: login.php");
    exit();
}

// 1. SIAPKAN WADAH KOSONG TERLEBIH DAHULU (Inisialisasi)
$alert_message = '';
$alert_type = '';

// 2. CEK APAKAH ADA KIRIMAN STATUS SUKSES DARI TAMBAH_ARTIKEL.PHP
if (isset($_GET['status']) && $_GET['status'] === 'success_tambah') {
    $alert_type = 'success';
    $alert_message = "Berhasil! Artikel baru Anda telah resmi dipublikasikan ke sistem.";
}

// ===================================================
// LOGIKA BACKEND: PROSES SIMPAN ARTIKEL (POST)
// ===================================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $judul    = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['judul'])));
    $kategori = mysqli_real_escape_string($koneksi, htmlspecialchars(trim($_POST['kategori'])));
    $isi      = mysqli_real_escape_string($koneksi, $_POST['isi']); // Isi artikel (boleh mengandung tag HTML dari text editor)
    
    $nama_gambar = ''; // Default jika tidak upload gambar

    // --- PROSES UPLOAD GAMBAR ARTIKEL ---
    if (isset($_FILES['gambar']) && $_FILES['gambar']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['gambar']['tmp_name'];
        $fileName    = $_FILES['gambar']['name'];
        $fileExt     = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
        
        // Batasi ekstensi yang diperbolehkan
        $ekstensi_diperbolehkan = ['jpg', 'jpeg', 'png', 'webp'];
        
        if (in_array($fileExt, $ekstensi_diperbolehkan)) {
            // Beri nama unik baru untuk gambar agar tidak bentrok
            $nama_gambar_baru = 'artikel_' . time() . '.' . $fileExt;
            $uploadDir        = 'uploads/';
            
            // Buat folder uploads jika belum ada
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0777, true);
            }
            
            $destPath = $uploadDir . $nama_gambar_baru;
            
            if (move_uploaded_file($fileTmpPath, $destPath)) {
                $nama_gambar = $destPath; // Jalur gambar yang akan disimpan ke DB
            }
        } else {
            $alert_type = 'danger';
            $alert_message = "Format gambar tidak valid! Hanya diperbolehkan: JPG, JPEG, PNG, WEBP.";
        }
    }

    // --- JALANKAN QUERY INSERT KE DATABASE ---
    if (empty($alert_message)) {
        if (empty($judul) || empty($isi) || empty($kategori)) {
            $alert_type = 'danger';
            $alert_message = "Semua kolom form wajib diisi!";
        } else {
            // Jalankan query insert
            $queryInsert = mysqli_query($koneksi, "INSERT INTO artikel (judul, kategori, isi, gambar, views) VALUES ('$judul', '$kategori', '$isi', '$nama_gambar', 0)");
            
            if ($queryInsert) {
                // Set session sukses agar alert muncul di file testt.php
                $_SESSION['active_page'] = 'pengelola-artikel'; // Otomatis arahkan tab ke manajemen artikel
                header("Location: DashboardAdmin.php?status=success_tambah");
                exit();
            } else {
                $alert_type = 'danger';
                $alert_message = "Gagal menambahkan artikel ke database: " . mysqli_error($koneksi);
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Artikel Baru — Jejak Pahlawan</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.4/css/all.min.css">
    <style>
        /* ===================================================
           DETEKSI TEMA DINAMIS DARI SESSION DASHBOARD
           =================================================== */
        <?php if (isset($_SESSION['theme']) && $_SESSION['theme'] === 'dark'): ?>
        :root {
            --bg-main: #0f172a;       /* Gelap mendalam (Slate 900) */
            --card-bg: #1e293b;       /* Kartu gelap (Slate 800) */
            --text-main: #f8fafc;     /* Teks putih terang (Slate 50) */
            --text-muted: #94a3b8;    /* Teks abu-abu terang (Slate 400) */
            --accent: #3b82f6;        /* Biru aksen */
            --border-color: #334155;  /* Border gelap (Slate 700) */
            --danger: #ef4444;
            --input-bg: #1e293b;      /* Latar input gelap */
        }
        <?php else: ?>
        :root {
            --bg-main: #f8fafc;       /* Terang bersih (Slate 50) */
            --card-bg: #ffffff;       /* Kartu putih murni */
            --text-main: #1e293b;     /* Teks gelap pekat (Slate 850) */
            --text-muted: #64748b;    /* Teks abu-abu (Slate 500) */
            --accent: #3b82f6;        /* Biru aksen */
            --border-color: #e2e8f0;  /* Border terang (Slate 200) */
            --danger: #ef4444;
            --input-bg: #ffffff;      /* Latar input putih */
        }
        <?php endif; ?>

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
        }

        body {
            background-color: var(--bg-main);
            color: var(--text-main);
            padding: 40px 20px;
            display: flex;
            justify-content: center;
            transition: background-color 0.3s, color 0.3s;
        }

        .container {
            width: 100%;
            max-width: 800px;
        }

        .btn-back {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            color: var(--text-muted);
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 20px;
            transition: color 0.2s;
        }

        .btn-back:hover {
            color: var(--accent);
        }

        .card {
            background: var(--card-bg);
            border: 1px solid var(--border-color);
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 6px -1px rgba(0,0,0,0.05);
            transition: background-color 0.3s, border-color 0.3s;
        }

        .card-title {
            font-size: 20px;
            font-weight: 700;
            margin-bottom: 6px;
        }

        .card-subtitle {
            font-size: 13px;
            color: var(--text-muted);
            margin-bottom: 24px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
            color: var(--text-main);
        }

        .form-control {
            width: 100%;
            padding: 10px 14px;
            font-size: 14px;
            border: 1px solid var(--border-color);
            border-radius: 8px;
            outline: none;
            background-color: var(--input-bg);
            color: var(--text-main);
            transition: border-color 0.2s, background-color 0.3s, color 0.3s;
        }

        .form-control:focus {
            border-color: var(--accent);
        }

        select.form-control {
            cursor: pointer;
        }

        textarea.form-control {
            resize: vertical;
            min-height: 200px;
        }

        /* ===== ALERT ===== */
        .alert {
            padding: 12px 16px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 500;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .alert-danger  { background: #fef2f2; color: #dc2626; border: 1px solid #fecaca; }
        .alert-success { background: #f0fdf4; color: #16a34a; border: 1px solid #bbf7d0; }

        /* ===== FILE INPUT CUSTOM ===== */
        .file-upload-wrapper {
            position: relative;
        }
        .file-upload-wrapper input[type="file"] {
            position: absolute;
            inset: 0;
            opacity: 0;
            cursor: pointer;
            width: 100%;
            height: 100%;
        }
        .file-upload-label {
            display: flex;
            align-items: center;
            gap: 10px;
            padding: 10px 14px;
            border: 1px dashed var(--border-color);
            border-radius: 8px;
            background: var(--input-bg);
            color: var(--text-muted);
            font-size: 14px;
            cursor: pointer;
            transition: border-color 0.2s, color 0.2s;
            min-height: 44px;
        }
        .file-upload-label:hover {
            border-color: var(--accent);
            color: var(--accent);
        }
        .file-upload-label i {
            font-size: 16px;
            color: var(--accent);
            flex-shrink: 0;
        }
        #file-name-display {
            font-weight: 500;
            color: var(--text-main);
        }

        /* ===== ACTIONS BAR ===== */
        .actions-bar {
            display: flex;
            justify-content: flex-end;
            align-items: center;
            gap: 12px;
            margin-top: 28px;
            padding-top: 20px;
            border-top: 1px solid var(--border-color);
        }

        /* ===== TOMBOL ===== */
        .btn {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 10px 22px;
            border-radius: 8px;
            font-size: 14px;
            font-weight: 600;
            cursor: pointer;
            text-decoration: none;
            border: none;
            transition: opacity 0.2s, transform 0.1s;
        }
        .btn:hover { opacity: 0.85; transform: translateY(-1px); }
        .btn:active { transform: translateY(0); }

        .btn-cancel {
            background: transparent;
            color: var(--text-muted);
            border: 1px solid var(--border-color);
        }
        .btn-cancel:hover {
            color: var(--text-main);
            border-color: var(--text-muted);
            opacity: 1;
        }

        .btn-submit {
            background: var(--accent);
            color: #ffffff;
            box-shadow: 0 2px 8px rgba(59,130,246,0.35);
        }
    </style>
</head>
<body>

<div class="container">
    <a href="DashboardAdmin.php" class="btn-back">
        <i class="fas fa-arrow-left"></i> Kembali ke Dashboard
    </a>

    <div class="card">
        <div class="card-title"><i class="fas fa-feather-alt" style="color: var(--accent); margin-right: 6px;"></i> Tambah Artikel Baru</div>
        <div class="card-subtitle">Tulis cerita sejarah pahlawan atau monumen baru untuk dipublikasikan ke situs Jejak Pahlawan.</div>

        <?php if (!empty($alert_message)): ?>
            <div class="alert alert-danger">
                <i class="fas fa-exclamation-circle"></i> <?php echo $alert_message; ?>
            </div>
        <?php endif; ?>

        <form method="POST" action="" enctype="multipart/form-data">
            
            <div class="form-group">
                <label for="judul">Judul Artikel</label>
                <input type="text" id="judul" name="judul" class="form-control" placeholder="Masukkan judul artikel sejarah..." required>
            </div>

            <div class="form-group">
                <label for="kategori">Kategori Artikel</label>
                <select id="kategori" name="kategori" class="form-control" required>
                    <option value="" disabled selected>-- Pilih Kategori Konten --</option>
                    <option value="biografi">Biografi Tokoh Pahlawan</option>
                    <option value="monumen">Situs & Monumen Bersejarah</option>
                    <option value="peristiwa">Peristiwa & Tragedi Sejarah</option>
                </select>
            </div>

            <div class="form-group">
                <label for="gambar">Foto Sampul / Gambar Artikel</label>
                <div class="file-upload-wrapper">
                    <div class="file-upload-label" id="file-label">
                        <i class="fas fa-image"></i>
                        <span id="file-name-display">Pilih gambar... (JPG, PNG, WEBP)</span>
                    </div>
                    <input type="file" id="gambar" name="gambar" accept="image/*" required
                           onchange="document.getElementById('file-name-display').textContent = this.files[0] ? this.files[0].name : 'Pilih gambar...'">
                </div>
                <small style="color: var(--text-muted); display: block; margin-top: 6px;"><i class="fas fa-info-circle"></i> Maks. ukuran 5MB. Format: JPG, JPEG, PNG, WEBP.</small>
            </div>

            <div class="form-group">
                <label for="isi">Isi / Konten Artikel Lengkap</label>
                <textarea id="isi" name="isi" class="form-control" placeholder="Tuliskan isi pembahasan artikel sejarah secara lengkap di sini..." required></textarea>
            </div>

            <div class="actions-bar">
                <a href="DashboardAdmin.php" class="btn btn-cancel">Batal</a>
                <button type="submit" class="btn btn-submit">
                    <i class="fas fa-paper-plane"></i> Publikasikan Artikel
                </button>
            </div>

        </form>
    </div>
</div>

</body>
</html>