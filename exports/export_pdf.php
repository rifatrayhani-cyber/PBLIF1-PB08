<?php
include 'config/koneksi.php';
include 'config/fungsi.php';
wajib_login();
wajib_admin();

// pustaka FPDF: unduh dari fpdf.org, lalu letakkan di folder fpdf/
if (!file_exists('fpdf/fpdf.php')) {
    die('Pustaka FPDF belum dipasang. Unduh dari fpdf.org, lalu letakkan file fpdf.php dan folder font di dalam folder "fpdf".');
}
require 'fpdf/fpdf.php';

$data = data_laporan(get_teks('tanggal'), get_teks('kategori'), get_teks('status'));

if (count($data) == 0) {
    set_pesan('Tidak ada data untuk diekspor.', false);
    pindah('laporan.php');
}

// FPDF memakai huruf Latin, jadi teks diubah dulu dan dipotong kalau terlalu panjang
function teks_pdf($teks, $panjang)
{
    $teks = mb_strimwidth((string) $teks, 0, $panjang, '...', 'UTF-8');
    return mb_convert_encoding($teks, 'ISO-8859-1', 'UTF-8');
}

$judul = ['No', 'Nama Kegiatan', 'Tanggal', 'Lokasi', 'Kategori', 'Status', 'PIC'];
$lebar = [12, 70, 28, 55, 35, 28, 49];
$batas = [3, 42, 12, 32, 20, 14, 28];

function kepala_tabel($pdf, $judul, $lebar)
{
    $pdf->SetFont('Arial', 'B', 10);
    $pdf->SetFillColor(43, 76, 126);
    $pdf->SetTextColor(255, 255, 255);
    for ($i = 0; $i < count($judul); $i++) {
        $pdf->Cell($lebar[$i], 8, $judul[$i], 1, 0, 'C', true);
    }
    $pdf->Ln();
    $pdf->SetFont('Arial', '', 9);
    $pdf->SetTextColor(0, 0, 0);
}

$pdf = new FPDF('L', 'mm', 'A4');
$pdf->AddPage();
$pdf->SetFont('Arial', 'B', 14);
$pdf->Cell(0, 10, 'Laporan Kegiatan - Jadwalin', 0, 1);
kepala_tabel($pdf, $judul, $lebar);

$no = 1;
foreach ($data as $k) {
    // halaman penuh, lanjut ke halaman baru dengan judul kolom lagi
    if ($pdf->GetY() > 185) {
        $pdf->AddPage();
        kepala_tabel($pdf, $judul, $lebar);
    }

    $pdf->Cell($lebar[0], 8, (string) $no, 1);
    $pdf->Cell($lebar[1], 8, teks_pdf($k['nama'], $batas[1]), 1);
    $pdf->Cell($lebar[2], 8, teks_pdf($k['tanggal'], $batas[2]), 1);
    $pdf->Cell($lebar[3], 8, teks_pdf($k['lokasi'], $batas[3]), 1);
    $pdf->Cell($lebar[4], 8, teks_pdf($k['kategori'], $batas[4]), 1);
    $pdf->Cell($lebar[5], 8, teks_pdf($k['status'], $batas[5]), 1);
    $pdf->Cell($lebar[6], 8, teks_pdf($k['pic'], $batas[6]), 1);
    $pdf->Ln();
    $no++;
}

$pdf->Output('D', 'Laporan_Kegiatan_Jadwalin.pdf');
