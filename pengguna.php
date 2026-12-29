<?php
include 'koneksi.php';
include 'fungsi.php';
wajib_login();
wajib_admin();

// ===== tambah atau ubah anggota =====
if (isset($_POST['simpan_anggota'])) {
    $pid = (int) post_teks('id');
    $username = post_teks('username');
    $nama = post_teks('nama');
    $nim = post_teks('nim');
    $password = post_mentah('password');

    if ($nama === '' || mb_strlen($nama) > 100) {
        set_pesan('Nama wajib diisi, maksimal 100 karakter.', false);
    } elseif ($pid === 0 && ($username === '' || strlen($password) < 6)) {
        set_pesan('Username dan password (minimal 6 karakter) wajib diisi.', false);
    } elseif ($pid === 0 && ambil_satu("SELECT id FROM users WHERE username = '" . esc($username) . "'")) {
        set_pesan('Username sudah digunakan.', false);
    } elseif ($nim !== '' && ambil_satu("SELECT id FROM users WHERE nim = '" . esc($nim) . "' AND id <> $pid")) {
        set_pesan('NIM sudah digunakan.', false);
    } else {
        $nilai = "nama = '" . esc($nama) . "', nim = " . sql_teks($nim)
            . ", jabatan = " . sql_teks(mb_substr(post_teks('jabatan'), 0, 50))
            . ", prodi = " . sql_teks(post_teks('prodi'))
            . ", no_hp = " . sql_teks(post_teks('no_hp'));
        if ($pid > 0) {
            mysqli_query($koneksi, "UPDATE users SET $nilai WHERE id = $pid AND role = 'user'");
        } else {
            $hash = password_hash($password, PASSWORD_DEFAULT);
            mysqli_query($koneksi, "INSERT INTO users SET $nilai, role = 'user', username = '" . esc($username) . "', password = '" . esc($hash) . "'");
        }
        set_pesan('Data anggota berhasil disimpan.');
    }
    pindah('pengguna.php');
}

// ===== hapus anggota, ditolak kalau sudah jadi peserta atau PIC =====
if (isset($_POST['hapus'])) {
    $pid = (int) post_teks('id');

    if (ambil_satu("SELECT user_id FROM peserta WHERE user_id = $pid LIMIT 1")
        || ambil_satu("SELECT id FROM kegiatan WHERE pic_user_id = $pid LIMIT 1")) {
        set_pesan('Anggota masih terdaftar sebagai peserta atau PIC, tidak bisa dihapus.', false);
    } else {
        mysqli_query($koneksi, "DELETE FROM pendaftaran WHERE user_id = $pid");
        mysqli_query($koneksi, "DELETE FROM users WHERE id = $pid AND role = 'user'");
        set_pesan('Anggota berhasil dihapus.');
    }
    pindah('pengguna.php');
}

$edit = ambil_satu("SELECT id, username, nama, nim, jabatan, prodi, no_hp FROM users WHERE role = 'user' AND id = " . (int) get_teks('edit'));

$daftar = ambil_semua("SELECT u.id, u.username, u.nama, u.nim, u.jabatan, u.prodi, u.no_hp, u.email, u.instagram,
                              (SELECT COUNT(*) FROM peserta p WHERE p.user_id = u.id) AS jumlah
                       FROM users u WHERE u.role = 'user' ORDER BY u.nama");

$halaman = 'pengguna';
include 'header.php';
?>
            <h3 class="fw-bold mb-4">Data Pengguna</h3>
            <form method="post" action="pengguna.php" class="card p-3 shadow-sm mb-4">
                <h5 class="fw-bold mb-3"><?= $edit ? 'Ubah Anggota' : 'Tambah Anggota' ?></h5>
                <input type="hidden" name="id" value="<?= $edit ? (int) $edit['id'] : 0 ?>">
                <div class="row g-2">
                    <?php if (!$edit) { ?>
                        <div class="col-md-3"><input name="username" class="form-control" placeholder="Username" maxlength="50" required></div>
                        <div class="col-md-3"><input name="password" type="password" class="form-control" placeholder="Password (min. 6)" minlength="6" required></div>
                    <?php } ?>
                    <?php foreach (['nama' => 'Nama lengkap', 'nim' => 'NIM', 'jabatan' => 'Jabatan', 'prodi' => 'Program Studi', 'no_hp' => 'No. HP'] as $f => $label) { ?>
                        <div class="col-md-3"><input name="<?= $f ?>" class="form-control" placeholder="<?= $label ?>" value="<?= h($edit[$f] ?? '') ?>" <?= $f === 'nama' ? 'required' : '' ?>></div>
                    <?php } ?>
                </div>
                <div class="d-flex gap-2 mt-3">
                    <button name="simpan_anggota" class="btn btn-primary">Simpan</button>
                    <?php if ($edit) { ?><a href="pengguna.php" class="btn btn-secondary">Batal</a><?php } ?>
                </div>
            </form>
            <div class="card p-3 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead><tr><th>Username</th><th>Nama</th><th>NIM</th><th>Jabatan</th><th>Prodi</th><th>No. HP</th><th>Email</th><th>Instagram</th><th>Terdaftar di</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($daftar) == 0) { ?>
                                <tr><td colspan="10" class="text-center text-muted">Belum ada data</td></tr>
                            <?php } ?>
                            <?php foreach ($daftar as $p) { ?>
                                <tr>
                                    <td><?= h($p['username']) ?></td>
                                    <td><?= h($p['nama']) ?></td>
                                    <td><?= h($p['nim'] ? $p['nim'] : '-') ?></td>
                                    <td><?= h($p['jabatan'] ? $p['jabatan'] : '-') ?></td>
                                    <td><?= h($p['prodi'] ? $p['prodi'] : '-') ?></td>
                                    <td><?= h($p['no_hp'] ? $p['no_hp'] : '-') ?></td>
                                    <td><?= h($p['email'] ? $p['email'] : '-') ?></td>
                                    <td>
                                        <?php if ($p['instagram']) { ?>
                                            <a href="https://instagram.com/<?= rawurlencode($p['instagram']) ?>" target="_blank" rel="noopener">@<?= h($p['instagram']) ?></a>
                                        <?php } else { ?>
                                            -
                                        <?php } ?>
                                    </td>
                                    <td><?= (int) $p['jumlah'] ?> kegiatan</td>
                                    <td>
                                        <form method="post" action="" class="d-flex gap-1 m-0" onsubmit="return confirm('Hapus anggota ini?')">
                                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                            <a href="pengguna.php?edit=<?= (int) $p['id'] ?>" class="btn btn-sm btn-outline-primary">Ubah</a>
                                            <button name="hapus" class="btn btn-sm btn-outline-danger">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
<?php include 'footer.php'; ?>
