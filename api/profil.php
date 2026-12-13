<?php
session_start();
require 'koneksi.php';
header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    http_response_code(401);
    exit;
}
$id = $_SESSION['user_id'];

function gagal($kode, $pesan) {
    http_response_code($kode);
    echo json_encode(['pesan' => $pesan]);
    exit;
}

function ambilProfil($pdo, $id) {
    $q = $pdo->prepare('SELECT username, nama, role, nim, prodi, no_hp AS noHp, email, instagram FROM users WHERE id = ?');
    $q->execute([$id]);
    return $q->fetch();
}

function passwordBenar($pdo, $id, $password) {
    $q = $pdo->prepare('SELECT password FROM users WHERE id = ?');
    $q->execute([$id]);
    $hash = $q->fetchColumn();
    return $hash && password_verify($password, $hash);
}

function kosongJadiNull($teks) {
    $teks = trim($teks ?? '');
    return $teks === '' ? null : $teks;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $d = json_decode(file_get_contents('php://input'), true);
    $aksi = $d['aksi'] ?? '';

        if ($aksi === 'biodata') {
        if ($_SESSION['role'] === 'admin') {
            gagal(403, 'Admin tidak memiliki biodata.');
        }
        $nama = trim($d['nama'] ?? '');
        $nim = kosongJadiNull($d['nim'] ?? '');
        $prodi = kosongJadiNull($d['prodi'] ?? '');
        $noHp = kosongJadiNull($d['noHp'] ?? '');
        $email = kosongJadiNull($d['email'] ?? '');
        $instagram = kosongJadiNull(ltrim(trim($d['instagram'] ?? ''), '@'));

        if ($nama === '' || mb_strlen($nama) > 100) {
            gagal(422, 'Nama wajib diisi (maksimal 100 karakter).');
        }
        if ($nim !== null && !preg_match('/^[0-9]{1,20}$/', $nim)) {
            gagal(422, 'NIM hanya boleh angka.');
        }
        if ($prodi !== null && mb_strlen($prodi) > 100) {
            gagal(422, 'Prodi terlalu panjang.');
        }
        if ($noHp !== null && !preg_match('/^[0-9+\- ]{6,20}$/', $noHp)) {
            gagal(422, 'No. HP tidak valid.');
        }
        if ($email !== null && (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 100)) {
            gagal(422, 'Email tidak valid.');
        }
        if ($instagram !== null && !preg_match('/^[A-Za-z0-9._]{1,30}$/', $instagram)) {
            gagal(422, 'Username Instagram hanya boleh huruf, angka, titik, atau _.');
        }

        $pdo->prepare('UPDATE users SET nama=?, nim=?, prodi=?, no_hp=?, email=?, instagram=? WHERE id=?')
            ->execute([$nama, $nim, $prodi, $noHp, $email, $instagram, $id]);

    } elseif ($aksi === 'username') {
        $baru = trim($d['username'] ?? '');
        if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $baru)) {
            gagal(422, 'Username 3-30 karakter: huruf, angka, atau _.');
        }
        if (!passwordBenar($pdo, $id, $d['password'] ?? '')) {
            gagal(403, 'Password saat ini salah.');
        }
        try {
            $pdo->prepare('UPDATE users SET username = ? WHERE id = ?')->execute([$baru, $id]);
        } catch (PDOException $e) {
            if ($e->getCode() == 23000) {
                gagal(409, 'Username sudah dipakai.');
            }
            throw $e;
        }

    } elseif ($aksi === 'password') {
        $baru = $d['passwordBaru'] ?? '';
        if (strlen($baru) < 6 || strlen($baru) > 72) {
            gagal(422, 'Password baru 6-72 karakter.');
        }
        if (!passwordBenar($pdo, $id, $d['passwordLama'] ?? '')) {
            gagal(403, 'Password saat ini salah.');
        }
        $pdo->prepare('UPDATE users SET password = ? WHERE id = ?')
            ->execute([password_hash($baru, PASSWORD_DEFAULT), $id]);
        session_regenerate_id(true);

    } else {
        gagal(400, 'Aksi tidak dikenal.');
    }
}

echo json_encode(ambilProfil($pdo, $id));