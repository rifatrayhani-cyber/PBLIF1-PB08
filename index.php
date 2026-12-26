<?php
include 'config/koneksi.php';
include 'config/fungsi.php';
wajib_login();

$uid = (int) $user['id'];

// ===== angka ringkasan =====
$total_kegiatan = ambil_satu("SELECT COUNT(*) AS n FROM kegiatan")['n'];
$total_jalan = ambil_satu("SELECT COUNT(*) AS n FROM kegiatan WHERE status = 'Berlangsung'")['n'];

if ($user['role'] === 'admin') {
    $total_peserta = ambil_satu("SELECT COUNT(*) AS n FROM peserta")['n'];
} else {
    // user hanya menghitung peserta dari kegiatan yang ia ikuti atau pimpin
    $total_peserta = ambil_satu("SELECT COUNT(*) AS n FROM peserta WHERE kegiatan_id IN (
                                     SELECT kegiatan_id FROM peserta WHERE user_id = $uid
                                     UNION SELECT id FROM kegiatan WHERE pic_user_id = $uid)")['n'];
}

// ===== agenda terdekat (5 kegiatan) =====
$agenda = ambil_semua("SELECT nama, tanggal, TIME_FORMAT(jam, '%H:%i') AS jam, lokasi, status
                       FROM kegiatan ORDER BY tanggal, jam LIMIT 5");

// ===== kalender =====
$tanggal = get_teks('tanggal');
if (!tanggal_valid($tanggal)) {
    $tanggal = '';
}
$agenda_tanggal = [];
if ($tanggal !== '') {
    $agenda_tanggal = ambil_semua("SELECT nama, TIME_FORMAT(jam, '%H:%i') AS jam, status
                                   FROM kegiatan WHERE tanggal = '$tanggal' ORDER BY jam");
}

$halaman = 'dashboard';
include 'includes/includes/footer.php';
?>
            <h3 class="fw-bold mb-4">Dashboard</h3>
            <div class="row g-3 mb-4">
                <div class="col-md-4"><div class="card p-3 shadow-sm"><span class="text-muted small">Total Kegiatan</span><h2 class="fw-bold m-0"><?= $total_kegiatan ?></h2></div></div>
                <div class="col-md-4"><div class="card p-3 shadow-sm"><span class="text-muted small">Peserta Terdaftar</span><h2 class="fw-bold m-0"><?= $total_peserta ?></h2></div></div>
                <div class="col-md-4"><div class="card p-3 shadow-sm"><span class="text-muted small">Kegiatan Berlangsung</span><h2 class="fw-bold m-0"><?= $total_jalan ?></h2></div></div>
            </div>
            <div class="row g-3">
                <div class="col-md-8"><div class="card p-3 shadow-sm">
                    <h5 class="fw-bold mb-3">Agenda Terdekat</h5>
                    <table class="table table-bordered align-middle">
                        <thead><tr><th>Kegiatan</th><th>Tanggal</th><th>Jam</th><th>Lokasi</th><th>Status</th></tr></thead>
                        <tbody>
                            <?php if (count($agenda) == 0) { ?>
                                <tr><td colspan="5" class="text-center text-muted">Belum ada data</td></tr>
                            <?php } ?>
                            <?php foreach ($agenda as $k) { ?>
                                <tr>
                                    <td><?= h($k['nama']) ?></td>
                                    <td><?= h($k['tanggal']) ?></td>
                                    <td><?= h($k['jam']) ?></td>
                                    <td><?= tautan_lokasi($k['lokasi']) ?></td>
                                    <td><?= badge($k['status'], STATUS_KEGIATAN) ?></td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div></div>
                <div class="col-md-4"><div class="card p-3 shadow-sm text-center h-100">
                    <h5 class="fw-bold text-start mb-3">Kalender</h5>
                    <form method="get" action="" class="d-flex gap-2 mb-3">
                        <input type="date" name="tanggal" class="form-control" value="<?= h($tanggal) ?>" onchange="this.form.submit()">
                        <button class="btn btn-outline-secondary">Lihat</button>
                    </form>
                    <div class="border rounded p-3 text-muted bg-body-tertiary">
                        <?php if (count($agenda_tanggal) > 0) { ?>
                            <b>Agenda (<?= h($tanggal) ?>):</b>
                            <ul class="text-start mb-0 mt-2">
                                <?php foreach ($agenda_tanggal as $k) { ?>
                                    <li><?= h($k['nama']) ?> (<?= h($k['jam']) ?>) - <?= h($k['status']) ?></li>
                                <?php } ?>
                            </ul>
                        <?php } elseif ($tanggal !== '') { ?>
                            Tidak ada agenda pada tanggal <?= h($tanggal) ?>
                        <?php } else { ?>
                            Pilih tanggal untuk melihat agenda.
                        <?php } ?>
                    </div>
                </div></div>
            </div>
<?php include 'footer.php'; ?>
