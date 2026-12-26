<?php
include 'config/koneksi.php';
include 'config/fungsi.php';
wajib_login();
wajib_admin();

// ===== keputusan admin, kalau disetujui orangnya otomatis jadi peserta =====
if (isset($_POST['aksi'])) {
    $aksi = post_teks('aksi');
    $kid = (int) post_teks('kegiatan_id');
    $pid = (int) post_teks('user_id');

    if ($aksi === 'setuju') {
        mysqli_begin_transaction($koneksi);
        mysqli_query($koneksi, "UPDATE pendaftaran SET status = 'Disetujui'
                                WHERE kegiatan_id = $kid AND user_id = $pid AND status = 'Menunggu'");
        if (mysqli_affected_rows($koneksi) > 0) {
            mysqli_query($koneksi, "INSERT IGNORE INTO peserta (kegiatan_id, user_id, kehadiran)
                                    VALUES ($kid, $pid, 'Belum')");
            set_pesan('Pendaftaran disetujui, orangnya sudah menjadi peserta.');
        }
        mysqli_commit($koneksi);
    } elseif ($aksi === 'tolak') {
        mysqli_query($koneksi, "UPDATE pendaftaran SET status = 'Ditolak'
                                WHERE kegiatan_id = $kid AND user_id = $pid AND status = 'Menunggu'");
        set_pesan('Pendaftaran ditolak.');
    }

    pindah('pendaftaran.php');
}

// yang menunggu persetujuan tampil paling atas
$daftar = ambil_semua("SELECT d.kegiatan_id, d.user_id, d.status, d.dibuat,
                              k.nama AS kegiatan, u.nama, u.nim
                       FROM pendaftaran d
                       JOIN kegiatan k ON k.id = d.kegiatan_id
                       JOIN users u ON u.id = d.user_id
                       ORDER BY (d.status = 'Menunggu') DESC, d.dibuat DESC");

$halaman = 'pendaftaran';
include 'includes/includes/footer.php';
?>
            <h3 class="fw-bold mb-4">Pendaftaran Peserta</h3>
            <div class="card p-3 shadow-sm">
                <div class="table-responsive">
                    <table class="table table-bordered align-middle">
                        <thead><tr><th>Kegiatan</th><th>Nama</th><th>NIM</th><th>Waktu daftar</th><th>Status</th><th>Aksi</th></tr></thead>
                        <tbody>
                            <?php if (count($daftar) == 0) { ?>
                                <tr><td colspan="6" class="text-center text-muted">Belum ada data</td></tr>
                            <?php } ?>
                            <?php foreach ($daftar as $d) { ?>
                                <tr>
                                    <td><?= h($d['kegiatan']) ?></td>
                                    <td><?= h($d['nama']) ?></td>
                                    <td><?= h($d['nim'] ? $d['nim'] : '-') ?></td>
                                    <td><?= h($d['dibuat']) ?></td>
                                    <td><?= badge($d['status'], STATUS_DAFTAR) ?></td>
                                    <td class="text-nowrap">
                                        <?php if ($d['status'] === 'Menunggu') { ?>
                                            <form method="post" action="" class="d-inline">
                                                <input type="hidden" name="aksi" value="setuju">
                                                <input type="hidden" name="kegiatan_id" value="<?= (int) $d['kegiatan_id'] ?>">
                                                <input type="hidden" name="user_id" value="<?= (int) $d['user_id'] ?>">
                                                <button class="btn btn-link p-0 align-baseline">Setujui</button>
                                            </form> |
                                            <form method="post" action="" class="d-inline">
                                                <input type="hidden" name="aksi" value="tolak">
                                                <input type="hidden" name="kegiatan_id" value="<?= (int) $d['kegiatan_id'] ?>">
                                                <input type="hidden" name="user_id" value="<?= (int) $d['user_id'] ?>">
                                                <button class="btn btn-link text-danger p-0 align-baseline">Tolak</button>
                                            </form>
                                        <?php } else { ?>
                                            -
                                        <?php } ?>
                                    </td>
                                </tr>
                            <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
<?php include 'footer.php'; ?>
