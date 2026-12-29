<?php
include 'koneksi.php';
include 'fungsi.php';
wajib_login();
wajib_admin();

// ===== aksi dari form di halaman ini =====
if (isset($_POST['aksi'])) {
    $aksi = post_teks('aksi');
    $kid = (int) post_teks('kegiatan_id');
    $pid = (int) post_teks('user_id');

    if ($aksi === 'tambah') {
        if (ambil_satu("SELECT id FROM kegiatan WHERE id = $kid")) {
            mysqli_query($koneksi, "INSERT IGNORE INTO peserta (kegiatan_id, user_id, kehadiran)
                                    SELECT $kid, id, 'Belum' FROM users WHERE id = $pid AND role = 'user'");
        }
    } elseif ($aksi === 'hadir') {
        $kehadiran = post_teks('kehadiran');
        if (isset(STATUS_HADIR[$kehadiran])) {
            // keterangan hanya disimpan kalau kehadirannya Izin
            $keterangan = "NULL";
            if ($kehadiran === 'Izin') {
                $keterangan = sql_teks(mb_substr(post_teks('keterangan'), 0, 255));
            }
            mysqli_query($koneksi, "UPDATE peserta SET kehadiran = '" . esc($kehadiran) . "', keterangan = $keterangan
                                    WHERE kegiatan_id = $kid AND user_id = $pid");
        }
    } elseif ($aksi === 'hapus') {
        mysqli_query($koneksi, "DELETE FROM peserta WHERE kegiatan_id = $kid AND user_id = $pid");
        // data pendaftarannya ikut dihapus supaya orangnya bisa mendaftar lagi
        mysqli_query($koneksi, "DELETE FROM pendaftaran WHERE kegiatan_id = $kid AND user_id = $pid");
    }

    pindah($_SERVER['REQUEST_URI']);
}

// ===== kegiatan yang dipilih (kalau belum memilih, pakai yang pertama) =====
$daftar_kegiatan = ambil_semua("SELECT id, nama FROM kegiatan ORDER BY id");

$kegiatan_id = (int) get_teks('kegiatan');
$ada = false;
foreach ($daftar_kegiatan as $kg) {
    if ((int) $kg['id'] === $kegiatan_id) {
        $ada = true;
    }
}
if (!$ada && count($daftar_kegiatan) > 0) {
    $kegiatan_id = (int) $daftar_kegiatan[0]['id'];
}

$peserta = [];
$kandidat = [];
$cari = get_teks('cari');

if (count($daftar_kegiatan) > 0) {
    // nama, NIM, jabatan, dan no. HP diambil dari akun pengguna
    $peserta = ambil_semua("SELECT u.id, u.nim, u.nama, u.jabatan, u.no_hp, p.kehadiran, p.keterangan
                            FROM peserta p JOIN users u ON u.id = p.user_id
                            WHERE p.kegiatan_id = $kegiatan_id
                            ORDER BY u.nama");

    // pengguna yang belum jadi peserta di kegiatan ini, bisa dicari lewat nama, username, atau NIM
    $syarat = "u.role = 'user' AND u.id NOT IN (SELECT user_id FROM peserta WHERE kegiatan_id = $kegiatan_id)";
    if ($cari !== '') {
        $e = esc(addcslashes($cari, '%_\\'));
        $syarat .= " AND (u.nama LIKE '%$e%' OR u.username LIKE '%$e%' OR u.nim LIKE '%$e%')";
    }
    $kandidat = ambil_semua("SELECT u.id, u.nama, u.username, u.nim FROM users u WHERE $syarat ORDER BY u.nama LIMIT 8");
}

$halaman = 'peserta';
include 'header.php';
?>
            <h3 class="fw-bold mb-4">Peserta dan Kehadiran</h3>

            <?php if (count($daftar_kegiatan) == 0) { ?>
                <div class="card p-3 shadow-sm text-muted">Belum ada kegiatan. Tambahkan kegiatan dulu di menu Kegiatan.</div>
            <?php } else { ?>

            <div class="card p-3 shadow-sm mb-4">
                <h5 class="fw-bold mb-3">Tambah Peserta</h5>
                <form method="get" action="" class="d-flex flex-wrap align-items-center gap-2 mb-3">
                    <b>Kegiatan:</b>
                    <select name="kegiatan" class="form-select w-auto" onchange="this.form.submit()">
                        <?php foreach ($daftar_kegiatan as $kg) { ?>
                            <option value="<?= (int) $kg['id'] ?>" <?= ((int) $kg['id'] === $kegiatan_id) ? 'selected' : '' ?>><?= h($kg['nama']) ?></option>
                        <?php } ?>
                    </select>
                    <input name="cari" class="form-control w-auto flex-grow-1" placeholder="Cari pengguna (nama, username, atau NIM)" value="<?= h($cari) ?>" style="max-width:360px">
                    <button class="btn btn-outline-secondary">Cari</button>
                </form>

                <div class="list-group">
                    <?php if (count($kandidat) == 0) { ?>
                        <div class="text-muted small p-2">Tidak ada pengguna yang cocok atau sudah terdaftar semua.</div>
                    <?php } ?>
                    <?php foreach ($kandidat as $p) { ?>
                        <form method="post" action="" class="list-group-item d-flex justify-content-between align-items-center">
                            <input type="hidden" name="aksi" value="tambah">
                            <input type="hidden" name="kegiatan_id" value="<?= $kegiatan_id ?>">
                            <input type="hidden" name="user_id" value="<?= (int) $p['id'] ?>">
                            <span><?= h($p['nama']) ?> <span class="text-muted small">@<?= h($p['username']) ?><?= $p['nim'] ? ' · ' . h($p['nim']) : '' ?></span></span>
                            <button class="btn btn-sm btn-outline-primary">+ Tambah</button>
                        </form>
                    <?php } ?>
                </div>
            </div>

            <div class="card p-3 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead><tr><th>NIM</th><th>Nama</th><th>Jabatan</th><th>No. HP</th><th>Kehadiran</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($peserta) == 0) { ?>
                                <tr><td colspan="6" class="text-center text-muted">Belum ada data</td></tr>
                            <?php } ?>
                            <?php foreach ($peserta as $p) { ?>
                                <tr>
                                    <td><?= h($p['nim'] ? $p['nim'] : '-') ?></td>
                                    <td><?= h($p['nama']) ?></td>
                                    <td><?= h($p['jabatan'] ? $p['jabatan'] : '-') ?></td>
                                    <td><?= h($p['no_hp'] ? $p['no_hp'] : '-') ?></td>
                                    <td>
                                        <form method="post" action="" class="m-0">
                                            <input type="hidden" name="aksi" value="hadir">
                                            <input type="hidden" name="kegiatan_id" value="<?= $kegiatan_id ?>">
                                            <input type="hidden" name="user_id" value="<?= (int) $p['id'] ?>">
                                            <select name="kehadiran" class="form-select form-select-sm border-2 border-<?= STATUS_HADIR[$p['kehadiran']] ?? 'secondary' ?>" onchange="this.form.submit()"><?= opsi(array_keys(STATUS_HADIR), $p['kehadiran']) ?></select>
                                            <?php if ($p['kehadiran'] === 'Izin') { ?>
                                                <input name="keterangan" class="form-control form-control-sm mt-2" maxlength="255" placeholder="Keterangan izin" value="<?= h($p['keterangan']) ?>" onchange="this.form.submit()">
                                            <?php } ?>
                                        </form>
                                    </td>
                                    <td>
                                        <form method="post" action="" class="m-0" onsubmit="return confirm('Hapus peserta ini dari kegiatan?')">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <input type="hidden" name="kegiatan_id" value="<?= $kegiatan_id ?>">
                                            <input type="hidden" name="user_id" value="<?= (int) $p['id'] ?>">
                                            <button class="btn btn-link text-danger p-0 align-baseline">Hapus</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <?php } ?>
<?php include 'footer.php'; ?>
