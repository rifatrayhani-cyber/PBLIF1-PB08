<?php
session_start();
require 'koneksi.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

// user biasa: daftar kosong untuk membaca, ditolak untuk mengubah
if ($_SESSION['role'] !== 'admin') {
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        http_response_code(403);
    } else {
        echo '[]';
    }
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);

    try {
        if ($d['aksi'] === 'hapus') {
            $pdo->prepare('DELETE FROM anggota WHERE nim = ?')->execute([$d['nim']]);
        } elseif ($d['nimLama']) {
            $pdo->prepare('UPDATE anggota SET nim=?, nama=?, jabatan=?, no_hp=? WHERE nim=?')
                ->execute([$d['nim'], $d['nama'], $d['jabatan'], $d['noHp'], $d['nimLama']]);
        } else {
            $pdo->prepare('INSERT INTO anggota (nim, nama, jabatan, no_hp) VALUES (?,?,?,?)')
                ->execute([$d['nim'], $d['nama'], $d['jabatan'], $d['noHp']]);
        }
    } catch (PDOException $e) {
        // kode 23000 = NIM kembar
        http_response_code($e->getCode() == 23000 ? 409 : 500);
        exit;
    }
}

echo json_encode($pdo->query('SELECT nim, nama, jabatan, no_hp AS noHp FROM anggota ORDER BY nama')->fetchAll());