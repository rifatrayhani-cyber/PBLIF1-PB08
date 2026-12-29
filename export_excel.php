<?php
include 'koneksi.php';
include 'fungsi.php';
wajib_login();
wajib_admin();

[$info, $peserta, $catatan] = detail_laporan(get_teks('id'));

header('Content-Type: application/vnd.ms-excel; charset=UTF-8');
header('Content-Disposition: attachment; filename="Laporan_Kegiatan_Jadwalin.xls"');

// teks yang diawali = + - @ diberi tanda petik agar tidak dibaca sebagai rumus
function sel($t)
{
    $t = (string) $t;
    if ($t !== '' && strpos('=+-@', $t[0]) !== false) {
        $t = "'" . $t;
    }
    return '<td style="mso-number-format:\'\@\'">' . nl2br(h($t)) . '</td>';
}

echo '<meta charset="UTF-8"><table border="1">';
foreach ($info as $label => $isi) {
    echo '<tr><th>' . h($label) . '</th>' . sel($isi) . '</tr>';
}
echo '<tr><th>Catatan</th>' . sel($catatan) . '</tr></table><br>';
echo '<table border="1"><tr><th>Nama</th><th>NIM</th><th>Jabatan</th><th>Kehadiran</th><th>Keterangan</th></tr>';
foreach ($peserta as $p) {
    echo '<tr>' . sel($p['nama']) . sel($p['nim']) . sel($p['jabatan']) . sel($p['kehadiran']) . sel($p['keterangan']) . '</tr>';
}
echo '</table>';
