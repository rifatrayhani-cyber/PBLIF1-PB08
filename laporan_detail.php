<?php
include 'koneksi.php';
include 'fungsi.php';
wajib_login();
wajib_admin();

$id = (int) get_teks('id');
[$info, $peserta, $catatan] = detail_laporan($id);

if (isset($_POST['simpan_catatan'])) {
    mysqli_query($koneksi, "UPDATE kegiatan SET catatan_laporan = " . sql_teks(post_teks('catatan')) . " WHERE id = $id");
    set_pesan('Catatan berhasil disimpan.');
    pindah('laporan_detail.php?id=' . $id);
}

$halaman = 'laporan';
include 'header.php';
?>
            <h3 class="fw-bold mb-4">Detail Laporan</h3>
            <div class="card p-3 shadow-sm mb-3">
                <h5 class="fw-bold">Data Kegiatan</h5>
                <table class="table table-sm">
                    <?php foreach ($info as $label => $isi) { ?>
                        <tr><th style="width:200px"><?= h($label) ?></th><td><?= nl2br(h($isi === '' || $isi === null ? '-' : $isi)) ?></td></tr>
                    <?php } ?>
                </table>
            </div>
            <div class="card p-3 shadow-sm mb-3">
                <h5 class="fw-bold">Peserta dan Kehadiran (<?= count($peserta) ?>)</h5>
                <div class="table-responsive">
                    <table class="table table-bordered table-sm">
                        <thead><tr><th>Nama</th><th>NIM</th><th>Jabatan</th><th>Kehadiran</th><th>Keterangan</th></tr></thead>
                        <tbody>
                            <?php if (count($peserta) == 0) { ?>
                                <tr><td colspan="5" class="text-center text-muted">Belum ada peserta</td></tr>
                            <?php } ?>
                            <?php foreach ($peserta as $p) { ?>
                                <tr><td><?= h($p['nama']) ?></td><td><?= h($p['nim']) ?></td><td><?= h($p['jabatan']) ?></td><td><?= h($p['kehadiran']) ?></td><td><?= h($p['keterangan']) ?></td></tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
            <form method="post" action="" class="card p-3 shadow-sm mb-3">
                <label class="fw-bold mb-2" for="catatan">Catatan</label>
                <textarea id="catatan" name="catatan" class="form-control mb-2" rows="4"><?= h($catatan) ?></textarea>
                <div><button name="simpan_catatan" class="btn btn-primary btn-sm">Simpan Catatan</button></div>
            </form>
            <div class="d-flex gap-2">
                <a href="export_pdf.php?id=<?= $id ?>" class="btn btn-outline-danger btn-sm">Export PDF</a>
                <a href="export_excel.php?id=<?= $id ?>" class="btn btn-outline-success btn-sm">Export Excel</a>
                <a href="laporan.php" class="btn btn-secondary btn-sm">Kembali</a>
            </div>
<?php include 'footer.php'; ?>
