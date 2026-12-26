<?php
include 'config/koneksi.php';
include 'config/fungsi.php';
wajib_login();

$uid = (int) $user['id'];
$admin = ($user['role'] === 'admin');

$error_biodata = '';
$error_username = '';
$error_password = '';

// admin tidak punya biodata, jadi mode edit hanya untuk user
$edit = (get_teks('edit') === '1') && !$admin;

$profil = ambil_satu("SELECT username, nama, role, nim, prodi, no_hp, email, instagram FROM users WHERE id = $uid");

// ===== aksi dari form di halaman ini =====
if (isset($_POST['aksi'])) {
    $aksi = post_teks('aksi');

    if ($aksi === 'biodata') {
        if ($admin) {
            set_pesan('Admin tidak memiliki biodata.', false);
            pindah('profil.php');
        }

        $nama = post_teks('nama');
        $nim = post_teks('nim');
        $prodi = post_teks('prodi');
        $no_hp = post_teks('no_hp');
        $email = post_teks('email');
        $instagram = ltrim(post_teks('instagram'), '@');

        if ($nama === '' || mb_strlen($nama) > 100) {
            $error_biodata = 'Nama wajib diisi (maksimal 100 karakter).';
        } elseif ($nim !== '' && !preg_match('/^[0-9]{1,20}$/', $nim)) {
            $error_biodata = 'NIM hanya boleh angka.';
        } elseif (mb_strlen($prodi) > 100) {
            $error_biodata = 'Prodi terlalu panjang.';
        } elseif ($no_hp !== '' && !preg_match('/^[0-9+\- ]{6,20}$/', $no_hp)) {
            $error_biodata = 'No. HP tidak valid.';
        } elseif ($email !== '' && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
            $error_biodata = 'Email tidak valid.';
        } elseif ($instagram !== '' && !preg_match('/^[A-Za-z0-9._]{1,30}$/', $instagram)) {
            $error_biodata = 'Username Instagram hanya boleh huruf, angka, titik, atau _.';
        } else {
            mysqli_query($koneksi, "UPDATE users SET nama = '" . esc($nama) . "',
                                        nim = " . sql_teks($nim) . ",
                                        prodi = " . sql_teks($prodi) . ",
                                        no_hp = " . sql_teks($no_hp) . ",
                                        email = " . sql_teks($email) . ",
                                        instagram = " . sql_teks($instagram) . "
                                    WHERE id = $uid");
            set_pesan('Biodata berhasil disimpan.');
            pindah('profil.php');
        }

        // ada yang salah: form tetap terbuka dengan isian yang tadi diketik
        $edit = true;
        $profil['nama'] = $nama;
        $profil['nim'] = $nim;
        $profil['prodi'] = $prodi;
        $profil['no_hp'] = $no_hp;
        $profil['email'] = $email;
        $profil['instagram'] = $instagram;

    } elseif ($aksi === 'username') {
        $baru = post_teks('username');

        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $baru)) {
            $error_username = 'Username 3-30 karakter: huruf, angka, atau _.';
        } elseif (!password_cocok($uid, post_mentah('password'))) {
            $error_username = 'Password saat ini salah.';
        } elseif (ambil_satu("SELECT id FROM users WHERE username = '" . esc($baru) . "' AND id <> $uid")) {
            $error_username = 'Username sudah dipakai.';
        } else {
            mysqli_query($koneksi, "UPDATE users SET username = '" . esc($baru) . "' WHERE id = $uid");
            set_pesan('Username berhasil diganti.');
            pindah('profil.php');
        }
        $profil['username'] = $baru;

    } elseif ($aksi === 'password') {
        $baru = post_mentah('password_baru');

        if (strlen($baru) < 6 || strlen($baru) > 72) {
            $error_password = 'Password baru 6-72 karakter.';
        } elseif ($baru !== post_mentah('password_baru2')) {
            $error_password = 'Konfirmasi password tidak sama.';
        } elseif (!password_cocok($uid, post_mentah('password_lama'))) {
            $error_password = 'Password saat ini salah.';
        } else {
            $hash = password_hash($baru, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "UPDATE users SET password = '" . esc($hash) . "' WHERE id = $uid");
            session_regenerate_id(true);
            set_pesan('Password berhasil diganti.');
            pindah('profil.php');
        }
    }
}

$halaman = 'profil';
include 'includes/includes/footer.php';
?>
            <h3 class="fw-bold mb-4">Profil Saya</h3>
            <div class="row g-4">

                <?php if (!$admin) { ?>
                <div class="col-lg-7">
                    <div class="card p-4 shadow-sm">
                        <div class="d-flex justify-content-between align-items-center mb-3">
                            <h5 class="fw-bold m-0">Biodata</h5>
                            <?php if (!$edit) { ?>
                                <a href="profil.php?edit=1" class="btn btn-outline-primary btn-sm"><i class="bi bi-pencil me-1"></i>Edit</a>
                            <?php } ?>
                        </div>

                        <?php if (!$edit) { ?>
                            <!-- tampilan biasa -->
                            <dl class="row mb-0">
                                <dt class="col-sm-4 text-muted fw-normal">Nama lengkap</dt>
                                <dd class="col-sm-8"><?= h($profil['nama'] ? $profil['nama'] : '-') ?></dd>
                                <dt class="col-sm-4 text-muted fw-normal">NIM</dt>
                                <dd class="col-sm-8"><?= h($profil['nim'] ? $profil['nim'] : '-') ?></dd>
                                <dt class="col-sm-4 text-muted fw-normal">Program studi</dt>
                                <dd class="col-sm-8"><?= h($profil['prodi'] ? $profil['prodi'] : '-') ?></dd>
                                <dt class="col-sm-4 text-muted fw-normal">No. HP</dt>
                                <dd class="col-sm-8"><?= h($profil['no_hp'] ? $profil['no_hp'] : '-') ?></dd>
                                <dt class="col-sm-4 text-muted fw-normal">Email</dt>
                                <dd class="col-sm-8"><?= h($profil['email'] ? $profil['email'] : '-') ?></dd>
                                <dt class="col-sm-4 text-muted fw-normal">Instagram</dt>
                                <dd class="col-sm-8 mb-0"><?= $profil['instagram'] ? '@' . h($profil['instagram']) : '-' ?></dd>
                            </dl>
                        <?php } else { ?>
                            <!-- form edit -->
                            <form method="post" action="profil.php?edit=1">
                                <input type="hidden" name="aksi" value="biodata">
                                <label class="form-label small">Nama lengkap</label>
                                <input name="nama" class="form-control mb-3" maxlength="100" value="<?= h($profil['nama']) ?>" required>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label small">NIM</label>
                                        <input name="nim" class="form-control mb-3" maxlength="20" pattern="[0-9]*" title="Hanya angka" value="<?= h($profil['nim']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">Program studi</label>
                                        <input name="prodi" class="form-control mb-3" maxlength="100" value="<?= h($profil['prodi']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">No. HP</label>
                                        <input name="no_hp" class="form-control mb-3" maxlength="20" value="<?= h($profil['no_hp']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">Email</label>
                                        <input name="email" type="email" class="form-control mb-3" maxlength="100" value="<?= h($profil['email']) ?>">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">Instagram</label>
                                        <div class="input-group mb-3">
                                            <span class="input-group-text">@</span>
                                            <input name="instagram" class="form-control" maxlength="31" placeholder="username" value="<?= h($profil['instagram']) ?>">
                                        </div>
                                    </div>
                                </div>
                                <button class="btn btn-primary">Simpan</button>
                                <a href="profil.php" class="btn btn-outline-secondary">Batal</a>
                            </form>
                        <?php } ?>

                        <?php if ($error_biodata !== '') { ?>
                            <div class="small mt-2 text-danger"><?= h($error_biodata) ?></div>
                        <?php } ?>
                    </div>
                </div>
                <?php } ?>

                <div class="col-lg-5">
                    <div class="card p-4 shadow-sm mb-4">
                        <h5 class="fw-bold mb-3">Ganti Username</h5>
                        <form method="post" action="">
                            <input type="hidden" name="aksi" value="username">
                            <label class="form-label small">Username</label>
                            <input name="username" class="form-control mb-3" pattern="[A-Za-z0-9_]{3,30}" title="3-30 karakter: huruf, angka, atau _" value="<?= h($profil['username']) ?>" required>
                            <label class="form-label small">Password saat ini</label>
                            <input name="password" type="password" class="form-control mb-3" required>
                            <button class="btn btn-primary">Ganti username</button>
                            <?php if ($error_username !== '') { ?>
                                <div class="small mt-2 text-danger"><?= h($error_username) ?></div>
                            <?php } ?>
                        </form>
                    </div>

                    <div class="card p-4 shadow-sm">
                        <h5 class="fw-bold mb-3">Ganti Password</h5>
                        <form method="post" action="">
                            <input type="hidden" name="aksi" value="password">
                            <label class="form-label small">Password saat ini</label>
                            <input name="password_lama" type="password" class="form-control mb-3" required>
                            <label class="form-label small">Password baru (minimal 6 karakter)</label>
                            <input name="password_baru" type="password" class="form-control mb-3" minlength="6" maxlength="72" required>
                            <label class="form-label small">Ulangi password baru</label>
                            <input name="password_baru2" type="password" class="form-control mb-3" required>
                            <button class="btn btn-primary">Ganti password</button>
                            <?php if ($error_password !== '') { ?>
                                <div class="small mt-2 text-danger"><?= h($error_password) ?></div>
                            <?php } ?>
                        </form>
                    </div>
                </div>
            </div>
<?php include 'footer.php'; ?>
