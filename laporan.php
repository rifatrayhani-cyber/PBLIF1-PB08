<?php
include 'config/koneksi.php';
include 'config/fungsi.php';
wajib_login();
wajib_admin();

$f_tanggal = get_teks('tanggal');
$f_kategori = get_teks('kategori');
$f_status = get_teks('status');
if (!tanggal_valid($f_tanggal)) {
    $f_tanggal = '';
}

$data = data_laporan($f_tanggal, $f_kategori, $f_status);

$nama_kategori = [];
foreach (ambil_semua("SELECT nama FROM kategori ORDER BY id") as $baris) {
    $nama_kategori[] = $baris['nama'];
}

// filter yang sama dibawa ke halaman export
$filter = http_build_query(['tanggal' => $f_tanggal, 'kategori' => $f_kategori, 'status' => $f_status]);

$halaman = 'laporan';
include 'includes/includes/footer.php';
?>
            <h3 class="fw-bold mb-4">Laporan Kegiatan</h3>
            <div class="card p-3 shadow-sm">
                <form method="get" action="" class="row g-2 mb-3">
                    <div class="col-md-4"><input name="tanggal" type="date" class="form-control" title="Tanggal" value="<?= h($f_tanggal) ?>" onchange="this.form.submit()"></div>
                    <div class="col-md-4"><select name="kategori" class="form-select" onchange="this.form.submit()"><?= opsi($nama_kategori, $f_kategori, 'Semua Kategori') ?></select></div>
                    <div class="col-md-4"><select name="status" class="form-select" onchange="this.form.submit()"><?= opsi(array_keys(STATUS_KEGIATAN), $f_status, 'Semua Status') ?></select></div>
                </form>
                <div class="d-flex gap-2 mb-3">
                    <a href="export_pdf.php?<?= h($filter) ?>" class="btn btn-outline-danger btn-sm">Export PDF</a>
                    <a href="export_excel.php?<?= h($filter) ?>" class="btn btn-outline-success btn-sm">Export Excel</a>
                </div>
                <table class="table table-bordered text-center align-middle">
                    <thead><tr><th>Nama Kegiatan</th><th>Tanggal</th><th>Lokasi</th><th>Kategori</th><th>Status</th><th>PIC</th></tr></thead>
                    <tbody>
                        <?php if (count($data) == 0) { ?>
                            <tr><td colspan="6" class="text-center text-muted">Belum ada data</td></tr>
                        <?php } ?>
                        <?php foreach ($data as $k) { ?>
                            <tr>
                                <td><?= h($k['nama']) ?></td>
                                <td><?= h($k['tanggal']) ?></td>
                                <td><?= tautan_lokasi($k['lokasi']) ?></td>
                                <td><?= h($k['kategori']) ?></td>
                                <td><?= badge($k['status'], STATUS_KEGIATAN) ?></td>
                                <td><?= h($k['pic']) ?></td>
                            </tr>
                        <?php } ?>
                    </tbody>
                </table>
            </div>
<?php include 'footer.php'; ?>
