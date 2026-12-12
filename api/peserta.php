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

    if ($d['aksi'] === 'tambah') {
        $pdo->prepare('INSERT IGNORE INTO peserta (kegiatan_id, nim, kehadiran) VALUES (?,?,?)')
            ->execute([$d['kegiatanId'], $d['nim'], $d['kehadiran']]);
    } elseif ($d['aksi'] === 'hadir') {
        $pdo->prepare('UPDATE peserta SET kehadiran = ? WHERE kegiatan_id = ? AND nim = ?')
            ->execute([$d['kehadiran'], $d['kegiatanId'], $d['nim']]);
    } elseif ($d['aksi'] === 'hapus') {
        $pdo->prepare('DELETE FROM peserta WHERE kegiatan_id = ? AND nim = ?')
            ->execute([$d['kegiatanId'], $d['nim']]);
    }
}

echo json_encode($pdo->query('SELECT kegiatan_id AS kegiatanId, nim, kehadiran FROM peserta')->fetchAll());
