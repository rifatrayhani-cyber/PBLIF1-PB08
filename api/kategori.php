<?php
session_start();
require 'koneksi.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

// menambah kategori (khusus admin)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($_SESSION['role'] !== 'admin') {
        http_response_code(403);
        exit;
    }
    $input = json_decode(file_get_contents('php://input'), true);
    $nama = trim($input['nama'] ?? '');
    if ($nama !== '') {
        $q = $pdo->prepare('INSERT IGNORE INTO kategori (nama) VALUES (?)');
        $q->execute([$nama]);
    }
}

// kirim semua nama kategori
echo json_encode($pdo->query('SELECT nama FROM kategori ORDER BY id')->fetchAll(PDO::FETCH_COLUMN));