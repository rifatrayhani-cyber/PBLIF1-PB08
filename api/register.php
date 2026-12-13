<?php
session_start();
require 'koneksi.php';
header('Content-Type: application/json');

$d = json_decode(file_get_contents('php://input'), true);
$username = trim($d['username'] ?? '');
$nama = trim($d['nama'] ?? '');
$password = $d['password'] ?? '';

if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)
    || $nama === '' || mb_strlen($nama) > 100
    || strlen($password) < 6 || strlen($password) > 72) {
    http_response_code(422);
    echo json_encode(['pesan' => 'Data tidak valid.']);
    exit;
}

try {
    // role dikunci 'user', apa pun yang dikirim browser diabaikan
    $q = $pdo->prepare("INSERT INTO users (username, password, nama, role) VALUES (?, ?, ?, 'user')");
    $q->execute([$username, password_hash($password, PASSWORD_DEFAULT), $nama]);
} catch (PDOException $e) {
    if ($e->getCode() == 23000) {
        http_response_code(409);
        echo json_encode(['pesan' => 'Username sudah dipakai.']);
        exit;
    }
    throw $e;
}

session_regenerate_id(true);
$_SESSION['user_id'] = $pdo->lastInsertId();
$_SESSION['role'] = 'user';

echo json_encode(['username' => $username, 'nama' => $nama, 'role' => 'user']);