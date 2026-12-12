<?php
session_start();
require 'koneksi.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        exit;
    }
    $d = json_decode(file_get_contents('php://input'), true);

    if ($d['aksi'] === 'hapus') {
        $pdo->prepare('DELETE FROM kegiatan WHERE id = ?')->execute([$d['id']]);
    } elseif ($d['aksi'] === 'status') {
        $pdo->prepare('UPDATE kegiatan SET status = ? WHERE id = ?')->execute([$d['status'], $d['id']]);
    } else {
        $pdo->prepare('INSERT IGNORE INTO kategori (nama) VALUES (?)')->execute([$d['kategori']]);
        $q = $pdo->prepare('SELECT id FROM kategori WHERE nama = ?');
        $q->execute([$d['kategori']]);

        $isi = [$d['nama'], $q->fetchColumn(), $d['tanggal'], $d['jam'], $d['lokasi'],
                $d['pic'], $d['picHp'], $d['picSosmed'], $d['status'], $d['deskripsi']];

        if ($d['id']) {
            $isi[] = $d['id'];
            $sql = 'UPDATE kegiatan SET nama=?, kategori_id=?, tanggal=?, jam=?, lokasi=?,
                    pic=?, pic_hp=?, pic_sosmed=?, status=?, deskripsi=? WHERE id=?';
        } else {
            $sql = 'INSERT INTO kegiatan (nama, kategori_id, tanggal, jam, lokasi,
                    pic, pic_hp, pic_sosmed, status, deskripsi) VALUES (?,?,?,?,?,?,?,?,?,?)';
        }
        $pdo->prepare($sql)->execute($isi);
    }
}

$sql = "SELECT k.id, k.nama, c.nama AS kategori, k.tanggal, TIME_FORMAT(k.jam, '%H:%i') AS jam,
        k.lokasi, k.pic, k.pic_hp AS picHp, k.pic_sosmed AS picSosmed, k.status, k.deskripsi
        FROM kegiatan k JOIN kategori c ON c.id = k.kategori_id ORDER BY k.id";
echo json_encode($pdo->query($sql)->fetchAll());