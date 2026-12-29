<?php
// mengaktifkan session, lalu menghubungkan PHP ke database MySQL
session_start();
$koneksi = mysqli_connect("localhost", "root", "", "jadwalin");
if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}
mysqli_set_charset($koneksi, "utf8mb4");
