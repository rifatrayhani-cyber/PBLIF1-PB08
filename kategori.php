<?php
include 'koneksi.php';
include 'fungsi.php';
wajib_login();
wajib_admin();

// ===== tambah kategori =====
if (isset($_POST['tambah'])) {
    $nama = post_teks('nama');

    if ($nama === '') {
        set_pesan('Nama kategori wajib diisi.', false);
    } elseif (mb_strlen($nama) > 100) {
        set_pesan('Nama kategori maksimal 100 karakter.', false);
    } else {
        // huruf besar dan kecil dianggap sama
        $sudah = ambil_satu("SELECT nama FROM kategori WHERE nama = '" . esc($nama) . "'");
        if ($sudah) {
            set_pesan('Kategori "' . $sudah['nama'] . '" sudah ada.', false);
        } else {
            mysqli_query($koneksi, "INSERT INTO kategori (nama) VALUES ('" . esc($nama) . "')");
            set_pesan('Kategori berhasil ditambahkan.');
        }
    }
    pindah('kategori.php');
}

// ===== ubah kategori =====
if (isset($_POST['ubah'])) {
    $id = (int) post_teks('id');
    $nama = post_teks('nama');

    if ($nama === '' || mb_strlen($nama) > 100) {
        set_pesan('Nama kategori wajib diisi, maksimal 100 karakter.', false);
    } elseif (ambil_satu("SELECT id FROM kategori WHERE nama = '" . esc($nama) . "' AND id <> $id")) {
        set_pesan('Nama kategori sudah dipakai.', false);
    } else {
        mysqli_query($koneksi, "UPDATE kategori SET nama = '" . esc($nama) . "' WHERE id = $id");
        set_pesan('Kategori berhasil diubah.');
    }
    pindah('kategori.php');
}

// ===== hapus kategori, ditolak kalau masih dipakai kegiatan =====
if (isset($_POST['hapus'])) {
    $id = (int) post_teks('id');

    if (ambil_satu("SELECT id FROM kegiatan WHERE kategori_id = $id LIMIT 1")) {
        set_pesan('Kategori masih dipakai kegiatan, tidak bisa dihapus.', false);
    } else {
        mysqli_query($koneksi, "DELETE FROM kategori WHERE id = $id");
        set_pesan('Kategori berhasil dihapus.');
    }
    pindah('kategori.php');
}

$daftar = ambil_semua("SELECT c.id, c.nama, COUNT(k.id) AS jumlah
                       FROM kategori c
                       LEFT JOIN kegiatan k ON k.kategori_id = c.id
                       GROUP BY c.id, c.nama
                       ORDER BY c.id");

$halaman = 'kategori';
include 'header.php';
?>
            <h3 class="fw-bold mb-4">Data Kategori</h3>
            <div class="card p-3 shadow-sm">
                <form method="post" action="" class="d-flex flex-wrap gap-2 mb-3">
                    <input name="nama" class="form-control w-auto flex-grow-1" style="max-width:360px" placeholder="Nama kategori baru" maxlength="100" required>
                    <button type="submit" name="tambah" class="btn btn-primary">+ Tambah Kategori</button>
                </form>
                <table class="table table-bordered align-middle">
                    <thead><tr><th>Kategori</th><th>Jumlah Kegiatan</th><th>Aksi</th></tr></thead>
                    <tbody>
                        <?php if (count($daftar) == 0) { ?>
                            <tr><td colspan="3" class="text-center text-muted">Belum ada data</td></tr>
                        <?php } ?>
                        <?php foreach ($daftar as $c) { ?>
                            <tr>
                                <td><?= h($c['nama']) ?></td>
                                <td><?= (int) $c['jumlah'] ?></td>
                                <td>
                                    <a href="kegiatan.php?kategori=<?= rawurlencode($c['nama']) ?>">Lihat kegiatan</a>
                                    <form method="post" action="" class="d-flex gap-2 mt-2">
                                        <input type="hidden" name="id" value="<?= (int) $c['id'] ?>">
                                        <input name="nama" class="form-control form-control-sm" value="<?= h($c['nama']) ?>" maxlength="100" required>
                                        <button name="ubah" class="btn btn-sm btn-outline-primary">Ubah</button>
                                        <button name="hapus" class="btn btn-sm btn-outline-danger" formnovalidate onclick="return confirm('Hapus kategori ini?')">Hapus</button>
                                    </form>
                                </td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
<?php include 'footer.php'; ?>
