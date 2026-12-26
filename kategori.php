<?php
include 'config/koneksi.php';
include 'config/fungsi.php';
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

$daftar = ambil_semua("SELECT c.nama, COUNT(k.id) AS jumlah
                       FROM kategori c
                       LEFT JOIN kegiatan k ON k.kategori_id = c.id
                       GROUP BY c.id, c.nama
                       ORDER BY c.id");

$halaman = 'kategori';
include 'includes/includes/footer.php';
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
                                <td><a href="kegiatan.php?kategori=<?= rawurlencode($c['nama']) ?>">Lihat kegiatan</a></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
<?php include 'footer.php'; ?>
