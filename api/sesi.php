<?php
session_start();
require 'koneksi.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}

$q = $pdo->prepare('SELECT username, nama, role FROM users WHERE id = ?');
$q->execute([$_SESSION['user_id']]);
$user = $q->fetch();

if (!$user) {
    http_response_code(401);
    exit;
}

$_SESSION['role'] = $user['role'];
echo json_encode($user);
?>