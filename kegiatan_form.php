<?php
include 'koneksi.php';
include 'fungsi.php';
wajib_login();
wajib_admin();

$error = '';

// data awal form: kegiatan baru, atau kegiatan yang mau diedit
$k = ['id' => 0, 'nama' => '', 'kategori' => '', 'tanggal' => '', 'jam' => '', 'lokasi' => '',
      'pic_id' => 0, 'pic' => '', 'picHp' => '', 'picSosmed' => '', 'status' => 'Direncanakan', 'deskripsi' => ''];

$id = (int) get_teks('id');
if ($id > 0) {
    $baris = ambil_satu("SELECT k.id, k.nama, c.nama AS kategori, k.tanggal, TIME_FORMAT(k.jam, '%H:%i') AS jam, k.lokasi,
                                k.pic_user_id AS pic_id,
                                COALESCE(u.nama, k.pic) AS pic,
                                IF(u.id IS NULL, k.pic_hp, u.no_hp) AS picHp,
                                IF(u.id IS NULL, k.pic_sosmed, IF(u.instagram IS NULL, NULL, CONCAT('@', u.instagram))) AS picSosmed,
                                k.status, k.deskripsi
                         FROM kegiatan k
                         JOIN kategori c ON c.id = k.kategori_id
                         LEFT JOIN users u ON u.id = k.pic_user_id
                         WHERE k.id = $id");
    if (!$baris) {
        set_pesan('Kegiatan tidak ditemukan.', false);
        pindah('kegiatan.php');
    }
    $k = $baris;
}

// ===== simpan =====
if (isset($_POST['simpan'])) {
    $k['id'] = (int) post_teks('id');
    $k['nama'] = post_teks('nama');
    $k['kategori'] = post_teks('kategori');
    $k['tanggal'] = post_teks('tanggal');
    $k['jam'] = post_teks('jam');
    $k['lokasi'] = post_teks('lokasi');
    $k['pic_id'] = (int) post_teks('pic_id');
    $k['status'] = post_teks('status');
    $k['deskripsi'] = post_teks('deskripsi');

    $kat = ambil_satu("SELECT id FROM kategori WHERE nama = '" . esc($k['kategori']) . "'");
    $pic = ambil_satu("SELECT id, nama, no_hp, instagram FROM users WHERE id = " . (int) $k['pic_id'] . " AND role = 'user'");

    if ($k['nama'] === '' || $k['lokasi'] === '') {
        $error = 'Nama kegiatan dan lokasi wajib diisi.';
    } elseif (!$kat) {
        $error = 'Pilih kategori yang tersedia.';
    } elseif (!tanggal_valid($k['tanggal'])) {
        $error = 'Tanggal tidak valid.';
    } elseif (!preg_match('/^\d{2}:\d{2}(:\d{2})?$/', $k['jam'])) {
        $error = 'Jam tidak valid.';
    } elseif (!$pic) {
        $error = 'Pilih PIC terlebih dahulu.';
    } elseif (!isset(STATUS_KEGIATAN[$k['status']])) {
        $error = 'Status tidak valid.';
    } elseif ($k['status'] !== 'Batal' && ambil_satu("SELECT id FROM kegiatan WHERE tanggal = '" . esc($k['tanggal'])
        . "' AND jam = '" . esc($k['jam']) . "' AND lokasi = '" . esc($k['lokasi'])
        . "' AND status <> 'Batal' AND id <> " . (int) $k['id'])) {
        $error = 'Jadwal bertabrakan: sudah ada kegiatan di tanggal, jam, dan lokasi yang sama.';
    } else {
        // data PIC disalin juga ke kegiatan sebagai cadangan, tampilannya tetap diambil dari akun
        $pic_hp = sql_teks($pic['no_hp']);
        $pic_ig = "NULL";
        if (!empty($pic['instagram'])) {
            $pic_ig = sql_teks('@' . $pic['instagram']);
        }

        $nilai = "nama = '" . esc($k['nama']) . "',
                  kategori_id = " . (int) $kat['id'] . ",
                  tanggal = '" . esc($k['tanggal']) . "',
                  jam = '" . esc($k['jam']) . "',
                  lokasi = '" . esc($k['lokasi']) . "',
                  pic = '" . esc($pic['nama']) . "',
                  pic_hp = $pic_hp,
                  pic_sosmed = $pic_ig,
                  pic_user_id = " . (int) $pic['id'] . ",
                  status = '" . esc($k['status']) . "',
                  deskripsi = '" . esc($k['deskripsi']) . "'";

        if ($k['id'] > 0) {
            mysqli_query($koneksi, "UPDATE kegiatan SET $nilai WHERE id = " . (int) $k['id']);
        } else {
            mysqli_query($koneksi, "INSERT INTO kegiatan SET $nilai");
        }

        set_pesan('Kegiatan berhasil disimpan.');
        pindah('kegiatan.php');
    }

    // kalau ada yang salah, isian PIC ditampilkan lagi dari akun yang dipilih
    if ($pic) {
        $k['pic'] = $pic['nama'];
        $k['picHp'] = $pic['no_hp'];
        $k['picSosmed'] = $pic['instagram'] ? '@' . $pic['instagram'] : '';
    }
}

$nama_kategori = [];
foreach (ambil_semua("SELECT nama FROM kategori ORDER BY id") as $baris) {
    $nama_kategori[] = $baris['nama'];
}
$daftar_pic = ambil_semua("SELECT id, nama, nim, username, no_hp, instagram FROM users WHERE role = 'user' ORDER BY nama");

$halaman = 'kegiatan';
include 'header.php';
?>
            <h3 class="fw-bold mb-4"><?= $k['id'] > 0 ? 'Edit Kegiatan' : 'Tambah Kegiatan' ?></h3>

            <?php if ($error !== '') { ?>
                <div class="alert alert-danger"><?= h($error) ?></div>
            <?php } ?>

            <form method="post" action="" class="card p-4 shadow-sm">
                <input type="hidden" name="id" value="<?= (int) $k['id'] ?>">
                <div class="row g-3">
                    <div class="col-12"><label class="form-label small fw-semibold">Nama Kegiatan</label><input name="nama" class="form-control" value="<?= h($k['nama']) ?>" required></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Kategori / Nama Event</label>
                        <select name="kategori" class="form-select" required><?= opsi($nama_kategori, $k['kategori'], 'Pilih kategori...') ?></select>
                    </div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Tanggal</label><input name="tanggal" type="date" class="form-control" value="<?= h($k['tanggal']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Jam</label><input name="jam" type="time" class="form-control" value="<?= h($k['jam']) ?>" required></div>
                    <div class="col-md-6"><label class="form-label small fw-semibold">Lokasi</label><input name="lokasi" class="form-control" value="<?= h($k['lokasi']) ?>" required></div>
                    <div class="col-md-3">
                        <label class="form-label small fw-semibold">PIC (Penanggung Jawab)</label>
                        <select name="pic_id" class="form-select" onchange="isiPic(this)" required>
                            <option value="">Pilih PIC...</option>
                            <?php foreach ($daftar_pic as $p) { ?>
                                <option value="<?= (int) $p['id'] ?>"
                                        data-nama="<?= h($p['nama']) ?>"
                                        data-hp="<?= h($p['no_hp']) ?>"
                                        data-ig="<?= h($p['instagram'] ? '@' . $p['instagram'] : '') ?>"
                                        <?= ((int) $p['id'] === (int) $k['pic_id']) ? 'selected' : '' ?>>
                                    <?= h($p['nama']) ?> (<?= h($p['nim'] ? $p['nim'] : '@' . $p['username']) ?>)
                                </option>
                            <?php } ?>
                        </select>
                    </div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Nama PIC</label><input id="f-pic" class="form-control" value="<?= h($k['pic']) ?>" readonly></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">No. HP PIC</label><input id="f-picHp" class="form-control" value="<?= h($k['picHp']) ?>" readonly></div>
                    <div class="col-md-3"><label class="form-label small fw-semibold">Instagram PIC</label><input id="f-picSosmed" class="form-control" value="<?= h($k['picSosmed']) ?>" readonly></div>
                    <div class="col-md-6">
                        <label class="form-label small fw-semibold">Status</label>
                        <select name="status" class="form-select"><?= opsi(array_keys(STATUS_KEGIATAN), $k['status']) ?></select>
                    </div>
                    <div class="col-12"><label class="form-label small fw-semibold">Deskripsi</label><textarea name="deskripsi" class="form-control" rows="3"><?= h($k['deskripsi']) ?></textarea></div>
                </div>
                <div class="d-flex gap-2 mt-4">
                    <a href="kegiatan.php" class="btn btn-secondary">Batal</a>
                    <button type="submit" name="simpan" class="btn btn-primary">Simpan</button>
                </div>
            </form>

            <script>
                // PIC dipilih, nama, no. HP, dan Instagram terisi otomatis dari biodata akunnya
                function isiPic(pilihan) {
                    var opsi = pilihan.options[pilihan.selectedIndex];
                    document.getElementById('f-pic').value = opsi.getAttribute('data-nama') || '';
                    document.getElementById('f-picHp').value = opsi.getAttribute('data-hp') || '';
                    document.getElementById('f-picSosmed').value = opsi.getAttribute('data-ig') || '';
                }
            </script>
<?php include 'footer.php'; ?>
