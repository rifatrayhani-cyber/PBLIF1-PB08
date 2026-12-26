<?php
include 'config/koneksi.php';
include 'config/fungsi.php';
wajib_login();
wajib_admin();

// ===== admin mengatur jabatan, diketik bebas =====
if (isset($_POST['simpan_jabatan'])) {
    $pid = (int) post_teks('id');
    $jabatan = post_teks('jabatan');

    if (mb_strlen($jabatan) > 50) {
        set_pesan('Jabatan maksimal 50 karakter.', false);
    } else {
        mysqli_query($koneksi, "UPDATE users SET jabatan = " . sql_teks($jabatan) . " WHERE id = $pid AND role = 'user'");
        set_pesan('Jabatan berhasil disimpan.');
    }
    pindah('pengguna.php');
}

$daftar = ambil_semua("SELECT u.id, u.username, u.nama, u.nim, u.jabatan, u.prodi, u.no_hp, u.email, u.instagram,
                              (SELECT COUNT(*) FROM peserta p WHERE p.user_id = u.id) AS jumlah
                       FROM users u WHERE u.role = 'user' ORDER BY u.nama");

$halaman = 'pengguna';
include 'includes/includes/footer.php';
?>
            <h3 class="fw-bold mb-4">Data Pengguna</h3>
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
                                        <form method="post" action="" class="d-flex gap-1 m-0">
                                            <input type="hidden" name="id" value="<?= (int) $p['id'] ?>">
                                            <input name="jabatan" class="form-control form-control-sm" style="min-width:140px" maxlength="50" placeholder="Jabatan" value="<?= h($p['jabatan']) ?>">
                                            <button type="submit" name="simpan_jabatan" class="btn btn-sm btn-outline-primary">Simpan</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
<?php include 'footer.php'; ?>
