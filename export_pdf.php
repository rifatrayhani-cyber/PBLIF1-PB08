<?php
include 'koneksi.php';
include 'fungsi.php';
wajib_login();
wajib_admin();

if (!file_exists('fpdf/fpdf.php')) {
    die('Pustaka FPDF belum dipasang di folder "fpdf".');
}
require 'fpdf/fpdf.php';

[$info, $peserta, $catatan] = detail_laporan(get_teks('id'));

function teks_pdf($t)
{
    return mb_convert_encoding((string) $t, 'ISO-8859-1', 'UTF-8');
}

$pdf = new FPDF('P', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 10, 'Laporan Kegiatan - Jadwalin', 0, 1);
foreach ($info + ['Catatan' => $catatan] as $label => $isi) {
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->Cell(40, 7, $label);
    $pdf->SetFont('Arial', '', 10);
    $pdf->MultiCell(0, 7, teks_pdf($isi === '' || $isi === null ? '-' : $isi));
}

$lebar = [55, 30, 30, 25, 50];
function baris($pdf, $lebar, $isi, $gaya = '')
{
    $pdf->SetFont('Arial', $gaya, 9);
    foreach ($isi as $i => $t) {
        $t = teks_pdf($t);
        // potong teks yang lebih lebar dari kolom
        while ($t !== '' && $pdf->GetStringWidth($t) > $lebar[$i] - 2) {
            $t = substr($t, 0, -1);
        }
        $pdf->Cell($lebar[$i], 7, $t, 1);
    }
    $pdf->Ln();
}

$pdf->Ln(4);
baris($pdf, $lebar, ['Nama', 'NIM', 'Jabatan', 'Kehadiran', 'Keterangan'], 'B');
foreach ($peserta as $p) {
    baris($pdf, $lebar, [$p['nama'], $p['nim'], $p['jabatan'], $p['kehadiran'], $p['keterangan']]);
}

$pdf->Output('D', 'Laporan_Kegiatan_Jadwalin.pdf');
