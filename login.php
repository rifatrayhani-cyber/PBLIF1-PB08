<?php
include 'config/koneksi.php';
include 'config/fungsi.php';

// kalau sudah login langsung ke dashboard
if (isset($_SESSION['user_id'])) {
    pindah('index.php');
}

$error = false;
$username = '';

if (isset($_POST['login'])) {
    // menangkap data yang dikirim dari form
    $username = post_teks('username');
    $password = post_mentah('password');

    // menyeleksi data user dengan username yang sesuai
    $data = mysqli_query($koneksi, "SELECT * FROM users WHERE username='" . esc($username) . "'");

    if (mysqli_num_rows($data) > 0) {
        $row = mysqli_fetch_assoc($data);

        // password di database disimpan dalam bentuk hash
        if (password_verify($password, $row['password'])) {
            session_regenerate_id(true);

            // membuat session
            $_SESSION['user_id'] = $row['id'];
            $_SESSION['role'] = $row['role'];

            pindah('index.php');
        }
    }
    $error = true;
}

include 'includes/auth_atas.php';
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
                <p class="small text-center mt-3 mb-0">Belum punya akun? <a href="register.php">Daftar</a></p>
<?php include 'includes/auth_bawah.php'; ?>
