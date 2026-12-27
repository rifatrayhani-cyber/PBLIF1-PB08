<?php
include 'koneksi.php';
include 'fungsi.php';

// kalau sudah login langsung ke dashboard
if (isset($_SESSION['user_id'])) {
    pindah('index.php');
}

// ambil event yang masih aktif/buka pendaftaran
$event_aktif = mysqli_query(
    $koneksi,
    "SELECT id, nama, tanggal, lokasi, status 
     FROM kegiatan 
     WHERE status IN ('Direncanakan', 'Berlangsung') 
     ORDER BY tanggal ASC 
     LIMIT 3"
);

$error = false;
$username = '';

if (isset($_POST['login'])) {
    $username = post_teks('username');
    $password = post_mentah('password');

    $data = mysqli_query($koneksi, "SELECT * FROM users WHERE username='" . esc($username) . "'");

    if ($data && mysqli_num_rows($data) > 0) {
        $row = mysqli_fetch_assoc($data);

        // verifikasi password hash dari database
        if (password_verify($password, $row['password'])) {
            session_regenerate_id(true);
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role']    = $row['role'];
            pindah('index.php');
        }
    }
    $error = true;
}

include 'auth_atas.php';
?>
                <h4 class="fw-bold mb-2">Masuk</h4>
                <p class="text-muted small mb-4">Masuk ke akun Jadwalin</p>

                <form method="post" action="">
                    <input name="username" class="form-control mb-3" placeholder="Username" value="<?= h($username) ?>" required>
                    <input name="password" type="password" class="form-control mb-3" placeholder="Password" required>
                    <button type="submit" name="login" class="btn btn-primary w-100 fw-semibold">Masuk</button>
                    <?php if ($error) { ?>
                        <div class="text-danger small mt-2">Username atau password salah.</div>
                    <?php } ?>
                </form>

                <?php if ($event_aktif && mysqli_num_rows($event_aktif) > 0) { ?>
                    <hr class="my-4">
                    <p class="small fw-semibold text-muted mb-2">Event Berjalan — Daftar Sekarang</p>
                    <div class="d-grid gap-2">
                        <?php while ($ev = mysqli_fetch_assoc($event_aktif)) { ?>
                            <a href="register.php?kegiatan_id=<?= (int) $ev['id'] ?>"
                               class="text-decoration-none border rounded p-2 d-flex justify-content-between align-items-center bg-body-tertiary">
                                <div>
                                    <div class="fw-semibold text-body small"><?= h($ev['nama']) ?></div>
                                    <div class="text-muted" style="font-size: 0.75rem;">
                                        <?= h($ev['tanggal']) ?> &bull; <?= h($ev['lokasi']) ?>
                                    </div>
                                </div>
                                <span class="badge bg-primary">Daftar</span>
                            </a>
                        <?php } ?>
                    </div>
                <?php } ?>
<?php include 'auth_bawah.php'; ?>