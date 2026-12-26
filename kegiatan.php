<?php
include 'config/koneksi.php';
include 'config/fungsi.php';
wajib_login();

$uid = (int) $user['id'];
$admin = ($user['role'] === 'admin');

// ===== aksi dari tombol di tabel =====
if (isset($_POST['aksi'])) {
    $aksi = post_teks('aksi');
    $kid = (int) post_teks('id');

    if ($aksi === 'status' || $aksi === 'hapus') {
        // ubah status dan hapus kegiatan: khusus admin
        if (!$admin) {
            set_pesan('Hanya admin yang dapat mengubah kegiatan.', false);
        } elseif ($aksi === 'status') {
            $status = post_teks('status');
            if (isset(STATUS_KEGIATAN[$status])) {
                mysqli_query($koneksi, "UPDATE kegiatan SET status = '" . esc($status) . "' WHERE id = $kid");
            }
        } else {
            mysqli_query($koneksi, "DELETE FROM kegiatan WHERE id = $kid");
            set_pesan('Kegiatan berhasil dihapus.');
        }
    } elseif ($aksi === 'daftar' || $aksi === 'batal') {
        // user mendaftar atau membatalkan pendaftarannya
        if ($admin) {
            set_pesan('Admin tidak ikut mendaftar.', false);
        } elseif ($aksi === 'daftar') {
            $kg = ambil_satu("SELECT status FROM kegiatan WHERE id = $kid");
            if (!$kg) {
                set_pesan('Kegiatan tidak ditemukan.', false);
            } elseif ($kg['status'] === 'Selesai' || $kg['status'] === 'Batal') {
                set_pesan('Pendaftaran kegiatan ini sudah ditutup.', false);
            } elseif (ambil_satu("SELECT 1 AS ada FROM peserta WHERE kegiatan_id = $kid AND user_id = $uid")) {
                set_pesan('Kamu sudah terdaftar sebagai peserta.', false);
            } else {
                mysqli_query($koneksi, "INSERT INTO pendaftaran (kegiatan_id, user_id, status) VALUES ($kid, $uid, 'Menunggu')
                                        ON DUPLICATE KEY UPDATE status = 'Menunggu', dibuat = CURRENT_TIMESTAMP");
                set_pesan('Pendaftaran terkirim, menunggu persetujuan admin.');
            }
        } else {
            mysqli_query($koneksi, "DELETE FROM pendaftaran WHERE kegiatan_id = $kid AND user_id = $uid AND status = 'Menunggu'");
            set_pesan('Pendaftaran dibatalkan.');
        }
    }

    // kembali ke halaman ini dengan filter yang sama
    pindah($_SERVER['REQUEST_URI']);
}

// ===== filter =====
$q = get_teks('q');
$f_pic = get_teks('pic');
$f_kategori = get_teks('kategori');
$f_status = get_teks('status');
$f_tanggal = get_teks('tanggal');

$syarat = [];
if ($q !== '') {
    $e = esc(addcslashes($q, '%_\\'));
    $syarat[] = "(nama LIKE '%$e%' OR lokasi LIKE '%$e%')";
}
if ($f_pic !== '') {
    $e = esc(addcslashes($f_pic, '%_\\'));
    $syarat[] = "CONCAT_WS(' ', pic, picHp, picSosmed) LIKE '%$e%'";
}
if ($f_kategori !== '') {
    $syarat[] = "kategori = '" . esc($f_kategori) . "'";
}
if ($f_status !== '') {
    $syarat[] = "status = '" . esc($f_status) . "'";
}
if ($f_tanggal !== '' && tanggal_valid($f_tanggal)) {
    $syarat[] = "tanggal = '$f_tanggal'";
}

$where = '';
if (count($syarat) > 0) {
    $where = 'WHERE ' . implode(' AND ', $syarat);
}

// semua orang yang login boleh melihat semua kegiatan,
// statusSaya = status pendaftaran akun yang sedang login di kegiatan itu
$daftar = ambil_semua("SELECT * FROM (
        SELECT k.id, k.nama, c.nama AS kategori, k.tanggal, TIME_FORMAT(k.jam, '%H:%i') AS jam, k.lokasi,
               COALESCE(u.nama, k.pic) AS pic,
               IF(u.id IS NULL, k.pic_hp, u.no_hp) AS picHp,
               IF(u.id IS NULL, k.pic_sosmed, IF(u.instagram IS NULL, NULL, CONCAT('@', u.instagram))) AS picSosmed,
               k.status,
               CASE
                   WHEN EXISTS (SELECT 1 FROM peserta p WHERE p.kegiatan_id = k.id AND p.user_id = $uid) THEN 'Peserta'
                   ELSE (SELECT d.status FROM pendaftaran d
                         WHERE d.kegiatan_id = k.id AND d.user_id = $uid AND d.status <> 'Disetujui')
               END AS statusSaya
        FROM kegiatan k
        JOIN kategori c ON c.id = k.kategori_id
        LEFT JOIN users u ON u.id = k.pic_user_id
    ) t $where ORDER BY id");

$nama_kategori = [];
foreach (ambil_semua("SELECT nama FROM kategori ORDER BY id") as $baris) {
    $nama_kategori[] = $baris['nama'];
}

$halaman = 'kegiatan';
include 'includes/includes/footer.php';
?>
            <h3 class="fw-bold mb-4">Data Kegiatan</h3>
            <div class="card p-3 shadow-sm">
                <form method="get" action="" class="row g-2 mb-3">
                    <input type="hidden" name="q" value="<?= h($q) ?>">
                    <div class="col-md-3"><input name="pic" class="form-control form-control-sm" placeholder="Filter PIC / No. HP / Sosmed" value="<?= h($f_pic) ?>"></div>
                    <div class="col-md-3"><select name="kategori" class="form-select form-select-sm" onchange="this.form.submit()"><?= opsi($nama_kategori, $f_kategori, 'Semua Kategori') ?></select></div>
                    <div class="col-md-2"><select name="status" class="form-select form-select-sm" onchange="this.form.submit()"><?= opsi(array_keys(STATUS_KEGIATAN), $f_status, 'Semua Status') ?></select></div>
                    <div class="col-md-2"><input name="tanggal" type="date" class="form-control form-control-sm" title="Tanggal" value="<?= h($f_tanggal) ?>" onchange="this.form.submit()"></div>
                    <div class="col-md-2 d-flex gap-2">
                        <button class="btn btn-outline-primary btn-sm w-100">Filter</button>
                        <a href="kegiatan.php" class="btn btn-outline-secondary btn-sm w-100">Reset</a>
                    </div>
                </form>

                <?php if ($admin) { ?>
                    <div class="mb-3"><a href="kegiatan_form.php" class="btn btn-primary">+ Tambah Kegiatan</a></div>
                <?php } ?>

                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead><tr>
                            <th>Nama Kegiatan</th><th>Kategori</th><th>Tanggal</th><th>Jam</th><th>Lokasi</th><th>PIC &amp; Kontak</th><th>Status</th>
                            <?php if ($admin) { ?><th>Aksi</th><?php } else { ?><th>Pendaftaran</th><?php } ?>
                        </tr></thead>
                        <tbody>
                            <?php if (count($daftar) == 0) { ?>
                                <tr><td colspan="8" class="text-center text-muted">Belum ada data</td></tr>
                            <?php } ?>
                            <?php foreach ($daftar as $k) { ?>
                                <tr>
                                    <td><?= h($k['nama']) ?></td>
                                    <td><?= h($k['kategori']) ?></td>
                                    <td><?= h($k['tanggal']) ?></td>
                                    <td><?= h($k['jam']) ?></td>
                                    <td><?= tautan_lokasi($k['lokasi']) ?></td>
                                    <td><?= tampil_pic($k) ?></td>
                                    <td>
                                        <?php if ($admin) { ?>
                                            <form method="post" action="" class="m-0">
                                                <input type="hidden" name="aksi" value="status">
                                                <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                                                <select name="status" class="form-select form-select-sm border-2 border-<?= STATUS_KEGIATAN[$k['status']] ?? 'secondary' ?>" onchange="this.form.submit()"><?= opsi(array_keys(STATUS_KEGIATAN), $k['status']) ?></select>
                                            </form>
                                        <?php } else { ?>
                                            <?= badge($k['status'], STATUS_KEGIATAN) ?>
                                        <?php } ?>
                                    </td>
                                    <td class="text-nowrap">
                                        <?php if ($admin) { ?>
                                            <a href="kegiatan_form.php?id=<?= (int) $k['id'] ?>">Edit</a> |
                                            <form method="post" action="" class="d-inline" onsubmit="return confirm('Hapus kegiatan ini beserta daftar pesertanya?')">
                                                <input type="hidden" name="aksi" value="hapus">
                                                <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                                                <button class="btn btn-link text-danger p-0 align-baseline">Hapus</button>
                                            </form>
                                        <?php } else { ?>
                                            <?= tampil_daftar($k) ?>
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
<?php include 'footer.php'; ?>
