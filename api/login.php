<?php
session_start();
require 'koneksi.php';
header('Content-Type: application/json');

$input = json_decode(file_get_contents('php://input'), true);
$q = $pdo->prepare('SELECT * FROM users WHERE username = ?');
$q->execute([trim($input['username'] ?? '')]);
$user = $q->fetch();

if (!$user || !password_verify($input['password'] ?? '', $user['password'])) {
    http_response_code(401);
    echo json_encode(['pesan' => 'Username atau password salah']);
    exit;
}

session_regenerate_id(true);
$_SESSION['user_id'] = $user['id'];
$_SESSION['role'] = $user['role'];
echo json_encode(['username' => $user['username'], 'nama' => $user['nama'], 'role' => $user['role']]);