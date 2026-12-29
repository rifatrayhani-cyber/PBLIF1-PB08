<?php
include 'koneksi.php';
include 'fungsi.php';

if (isset($_SESSION['user_id'])) {
    pindah('index.php');
}

// Tangkap ID event dari URL (jika diklik dari banner) atau dari hidden input saat POST
$kegiatan_id = isset($_POST['kegiatan_id']) ? (int) $_POST['kegiatan_id'] : (int) get_teks('kegiatan_id');
$event_pilihan = null;

if ($kegiatan_id > 0) {
    $q_ev = mysqli_query(
        $koneksi,
        "SELECT id, nama, tanggal, lokasi FROM kegiatan 
         WHERE id = $kegiatan_id AND status IN ('Direncanakan', 'Berlangsung') 
         LIMIT 1"
    );
    if ($q_ev && mysqli_num_rows($q_ev) > 0) {
        $event_pilihan = mysqli_fetch_assoc($q_ev);
    } else {
        $kegiatan_id = 0; // Reset jika ID tidak valid / event sudah selesai atau batal
    }
}

$error = '';
$nama = '';
$username = '';
$nim = '';
$prodi = '';
$no_hp = '';

if (isset($_POST['register'])) {
    $nama     = post_teks('nama');
    $username = post_teks('username');
    $password = post_mentah('password');
    $nim      = post_teks('nim');
    $prodi    = post_teks('prodi');
    $no_hp    = post_teks('no_hp');

    if ($nama === '' || $username === '' || strlen($password) < 6) {
        $error = 'Nama, username, dan password (minimal 6 karakter) wajib diisi.';
    } elseif (ambil_satu("SELECT id FROM users WHERE username = '" . esc($username) . "'")) {
        $error = 'Username sudah digunakan, silakan pilih yang lain.';
    } else {
        $hash = password_hash($password, PASSWORD_DEFAULT);

        // 1. Simpan akun baru ke tabel users
        $simpan_user = mysqli_query(
            $koneksi,
            "INSERT INTO users (username, password, nama, role, nim, prodi, no_hp)
             VALUES (
                '" . esc($username) . "',
                '" . esc($hash) . "',
                '" . esc($nama) . "',
                'user',
                " . sql_teks($nim) . ",
                " . sql_teks($prodi) . ",
                " . sql_teks($no_hp) . "
             )"
        );

        if ($simpan_user) {
            $user_baru_id = mysqli_insert_id($koneksi);

            // 2. Jika mendaftar lewat banner event, langsung masukkan ke tabel pendaftaran
            if ($kegiatan_id > 0) {
                mysqli_query(
                    $koneksi,
                    "INSERT INTO pendaftaran (kegiatan_id, user_id, status)
                     VALUES ($kegiatan_id, $user_baru_id, 'Menunggu')"
                );
            }

            // 3. Langsung login otomatis setelah daftar
            session_regenerate_id(true);
            $_SESSION['user_id'] = $user_baru_id;
            $_SESSION['role']    = 'user';

            if ($kegiatan_id > 0 && function_exists('set_pesan')) {
                set_pesan('Akun berhasil dibuat dan pendaftaran event terkirim (Menunggu persetujuan admin).');
            }
            pindah('index.php');
        } else {
            $error = 'Gagal membuat akun. Silakan coba lagi.';
        }
    }
}

include 'auth_atas.php';
?>
                <h4 class="fw-bold mb-2">Daftar Akun</h4>

                <?php if ($event_pilihan) { ?>
                    <div class="alert alert-info py-2 small mb-3">
                        Sekaligus mendaftar event: <strong><?= h($event_pilihan['nama']) ?></strong>
                        (<?= h($event_pilihan['tanggal']) ?>)
                    </div>
                <?php } else { ?>
                    <p class="text-muted small mb-3">Buat akun untuk ikut kegiatan organisasi</p>
                <?php } ?>

                <form method="post" action="">
                    <input type="hidden" name="kegiatan_id" value="<?= $kegiatan_id ?>">
                    <input name="nama" class="form-control mb-2" placeholder="Nama lengkap" value="<?= h($nama) ?>" required>
                    <input name="username" class="form-control mb-2" placeholder="Username" value="<?= h($username) ?>" required>
                    <input name="password" type="password" class="form-control mb-2" placeholder="Password (min. 6 karakter)" minlength="6" required>
                    <div class="row g-2 mb-3">
                        <div class="col-6">
                            <input name="nim" class="form-control" placeholder="NIM (opsional)" value="<?= h($nim) ?>">
                        </div>
                        <div class="col-6">
                            <input name="no_hp" class="form-control" placeholder="No. HP (opsional)" value="<?= h($no_hp) ?>">
                        </div>
                    </div>
                    <input name="prodi" class="form-control mb-3" placeholder="Program Studi (opsional)" value="<?= h($prodi) ?>">

                    <button type="submit" name="register" class="btn btn-primary w-100 fw-semibold">
                        <?= $event_pilihan ? 'Daftar Akun & Event' : 'Daftar' ?>
                    </button>

                    <?php if ($error !== '') { ?>
                        <div class="text-danger small mt-2"><?= h($error) ?></div>
                    <?php } ?>
                </form>
                <p class="small text-center mt-3 mb-0">Sudah punya akun? <a href="login.php">Masuk</a></p>
<?php include 'auth_bawah.php'; ?>