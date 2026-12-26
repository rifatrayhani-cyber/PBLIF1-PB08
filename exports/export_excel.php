<?php
include 'config/koneksi.php';
include 'config/fungsi.php';
wajib_login();
wajib_admin();

$data = data_laporan(get_teks('tanggal'), get_teks('kategori'), get_teks('status'));

if (count($data) == 0) {
    set_pesan('Tidak ada data untuk diekspor.', false);
    pindah('laporan.php');
}

// mengatur header dan tipe konten
header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="Laporan_Kegiatan_Jadwalin.xls"');
?>
<meta charset="UTF-8">
<table border="1">
    <tr>
        <th>No</th><th>Nama Kegiatan</th><th>Tanggal</th><th>Lokasi</th><th>Kategori</th><th>Status</th><th>PIC</th>
    </tr>
    <?php
    $no = 1;
    foreach ($data as $k) {
        echo '<tr>';
        echo '<td>' . $no . '</td>';
        echo '<td>' . h($k['nama']) . '</td>';
        echo '<td>' . h($k['tanggal']) . '</td>';
        echo '<td>' . h($k['lokasi']) . '</td>';
        echo '<td>' . h($k['kategori']) . '</td>';
        echo '<td>' . h($k['status']) . '</td>';
        echo '<td>' . h($k['pic']) . '</td>';
        echo '</tr>';
        $no++;
    }
    ?>
</table>
