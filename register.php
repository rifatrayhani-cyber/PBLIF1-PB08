<?php
include 'config/koneksi.php';
include 'config/fungsi.php';

if (isset($_SESSION['user_id'])) {
    pindah('index.php');
}

$error = '';
$nama = '';
$username = '';

if (isset($_POST['daftar'])) {
    $nama = post_teks('nama');
    $username = post_teks('username');
    $password = post_mentah('password');
    $password2 = post_mentah('password2');

    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username) || $nama === '' || mb_strlen($nama) > 100
        || strlen($password) < 6 || strlen($password) > 72) {
        $error = 'Data tidak valid.';
    } elseif ($password !== $password2) {
        $error = 'Konfirmasi password tidak sama.';
    } elseif (ambil_satu("SELECT id FROM users WHERE username='" . esc($username) . "'")) {
        $error = 'Username sudah dipakai.';
    } else {
        // akun baru selalu berperan sebagai user
        $hash = password_hash($password, PASSWORD_DEFAULT);
        mysqli_query($koneksi, "INSERT INTO users (username, password, nama, role)
                                VALUES ('" . esc($username) . "', '" . esc($hash) . "', '" . esc($nama) . "', 'user')");

        // setelah daftar, langsung masuk
        session_regenerate_id(true);
        $_SESSION['user_id'] = mysqli_insert_id($koneksi);
        $_SESSION['role'] = 'user';

        pindah('index.php');
    }
}

include 'includes/auth_atas.php';
?>
                <h4 class="fw-bold mb-2">Daftar</h4>
                <p class="text-muted small mb-4">Buat akun baru</p>
                <form method="post" action="">
                    <input name="nama" class="form-control mb-3" placeholder="Nama lengkap" maxlength="100" value="<?= h($nama) ?>" required>
                    <input name="username" class="form-control mb-3" placeholder="Username (huruf, angka, _)" pattern="[A-Za-z0-9_]{3,30}" title="3-30 karakter: huruf, angka, atau _" value="<?= h($username) ?>" required>
                    <input name="password" type="password" class="form-control mb-3" placeholder="Password (minimal 6 karakter)" minlength="6" maxlength="72" required>
                    <input name="password2" type="password" class="form-control mb-3" placeholder="Ulangi password" required>
                    <button type="submit" name="daftar" class="btn btn-primary w-100 fw-semibold">Daftar</button>
                    <?php if ($error !== '') { ?>
                        <div class="text-danger small mt-2"><?= h($error) ?></div>
                    <?php } ?>
                </form>
                <p class="small text-center mt-3 mb-0">Sudah punya akun? <a href="login.php">Masuk</a></p>
<?php include 'includes/auth_bawah.php'; ?>
