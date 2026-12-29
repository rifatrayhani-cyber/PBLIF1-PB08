<?php
include 'koneksi.php';
include 'fungsi.php';
wajib_login();
wajib_admin();

$f_dari = get_teks('dari');
$f_sampai = get_teks('sampai');
$f_kategori = get_teks('kategori');
$f_status = get_teks('status');
if (!tanggal_valid($f_dari)) {
    $f_dari = '';
}
if (!tanggal_valid($f_sampai)) {
    $f_sampai = '';
}

$data = data_laporan($f_dari, $f_sampai, $f_kategori, $f_status);

$total_peserta = 0;
foreach ($data as $k) {
    $total_peserta += $k['jumlah_peserta'];
}

$nama_kategori = [];
foreach (ambil_semua("SELECT nama FROM kategori ORDER BY id") as $baris) {
    $nama_kategori[] = $baris['nama'];
}

$halaman = 'laporan';
include 'header.php';
?>
            <h3 class="fw-bold mb-4">Laporan Kegiatan</h3>
            <div class="card p-3 shadow-sm">
                <form method="get" action="" class="row g-2 mb-3">
                    <div class="col-md-3"><label class="form-label small mb-1">Dari tanggal</label><input name="dari" type="date" class="form-control" value="<?= h($f_dari) ?>" onchange="this.form.submit()"></div>
                    <div class="col-md-3"><label class="form-label small mb-1">Sampai tanggal</label><input name="sampai" type="date" class="form-control" value="<?= h($f_sampai) ?>" onchange="this.form.submit()"></div>
                    <div class="col-md-3 align-self-end"><select name="kategori" class="form-select" onchange="this.form.submit()"><?= opsi($nama_kategori, $f_kategori, 'Semua Kategori') ?></select></div>
                    <div class="col-md-3 align-self-end"><select name="status" class="form-select" onchange="this.form.submit()"><?= opsi(array_keys(STATUS_KEGIATAN), $f_status, 'Semua Status') ?></select></div>
                </form>
                <div class="row g-2 mb-3 text-center">
                    <div class="col-md-6"><div class="border rounded p-2">Total Kegiatan<h3 class="fw-bold m-0"><?= count($data) ?></h3></div></div>
                    <div class="col-md-6"><div class="border rounded p-2">Total Peserta<h3 class="fw-bold m-0"><?= $total_peserta ?></h3></div></div>
                </div>
                <table class="table table-bordered text-center align-middle">
                    <thead><tr><th>Nama Kegiatan</th><th>Tanggal</th><th>Kategori</th><th>Status</th><th>Laporan</th></tr></thead>
                    <tbody>
                        <?php if (count($data) == 0) { ?>
                            <tr><td colspan="5" class="text-muted">Belum ada data</td></tr>
                        <?php } ?>
                        <?php foreach ($data as $k) { ?>
                            <tr>
                                <td><?= h($k['nama']) ?></td>
                                <td><?= h($k['tanggal']) ?></td>
                                <td><?= h($k['kategori']) ?></td>
                                <td><?= badge($k['status'], STATUS_KEGIATAN) ?></td>
                                <td><a href="laporan_detail.php?id=<?= (int) $k['id'] ?>" class="btn btn-sm btn-outline-primary">Lihat Detail</a></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
<?php include 'footer.php'; ?>
