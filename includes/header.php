<?php
// bagian atas semua halaman setelah login: sidebar dan navbar
// halaman yang memanggil harus mengisi $halaman dan sudah memanggil wajib_login()
include 'includes/head.php';
?>
<body class="d-flex flex-column min-vh-100">

    <div id="app" class="main-wrapper flex-grow-1 d-flex">

        <div class="sidebar p-3 text-white">
            <h4 class="fw-bold px-3 py-2 border-bottom border-secondary mb-2 mb-lg-4 d-flex justify-content-between align-items-center">
                <a href="index.php" class="text-white text-decoration-none d-flex align-items-center gap-2">
                    <span class="logo-badge logo-badge-sm"><img src="LOGOFIXJADWALIN.png" alt="Logo Jadwalin"></span>Jadwalin
                </a>
                <button class="btn btn-outline-light btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#menu-sidebar" title="Menu"><i class="bi bi-list"></i></button>
            </h4>
            <ul class="nav nav-pills flex-column collapse d-lg-block" id="menu-sidebar">
                <li><a href="index.php" class="nav-link<?= aktif($halaman, 'dashboard') ?>"><i class="bi bi-house"></i>Dashboard</a></li>
                <li><a href="kegiatan.php" class="nav-link<?= aktif($halaman, 'kegiatan') ?>"><i class="bi bi-calendar-week"></i>Kegiatan</a></li>
                <?php if ($user['role'] === 'admin') { ?>
                    <li><a href="pengguna.php" class="nav-link<?= aktif($halaman, 'pengguna') ?>"><i class="bi bi-person-lines-fill"></i>Pengguna</a></li>
                    <li><a href="peserta.php" class="nav-link<?= aktif($halaman, 'peserta') ?>"><i class="bi bi-person-check"></i>Peserta</a></li>
                    <li><a href="pendaftaran.php" class="nav-link<?= aktif($halaman, 'pendaftaran') ?>"><i class="bi bi-clipboard-check"></i>Pendaftaran</a></li>
                    <li><a href="kategori.php" class="nav-link<?= aktif($halaman, 'kategori') ?>"><i class="bi bi-tags"></i>Kategori</a></li>
                    <li class="border-top pt-2 mt-2"><a href="laporan.php" class="nav-link<?= aktif($halaman, 'laporan') ?>"><i class="bi bi-file-earmark-bar-graph"></i>Laporan</a></li>
                <?php } ?>
                <li class="border-top pt-2 mt-2"><a href="profil.php" class="nav-link<?= aktif($halaman, 'profil') ?>"><i class="bi bi-person-circle"></i>Profil</a></li>
                <li class="mt-4"><a href="logout.php" class="nav-link text-warning fw-bold"><i class="bi bi-box-arrow-right"></i>Logout</a></li>
            </ul>
        </div>

        <div class="content-area">

            <!-- NAVBAR ATAS sama PENCARIAN -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 bg-body p-3 rounded shadow-sm">
                <form class="input-group flex-grow-1" style="max-width:360px;min-width:200px" method="get" action="kegiatan.php">
                    <?php
                    // di halaman Kegiatan, pencarian tidak menghapus filter yang sedang dipakai
                    if ($halaman === 'kegiatan') {
                        foreach (['pic', 'kategori', 'status', 'tanggal'] as $nama_filter) {
                            if (get_teks($nama_filter) !== '') {
                                echo '<input type="hidden" name="' . $nama_filter . '" value="' . h(get_teks($nama_filter)) . '">';
                            }
                        }
                    }
                    ?>
                    <input name="q" class="form-control" placeholder="Cari kegiatan / lokasi..." value="<?= h($halaman === 'kegiatan' ? get_teks('q') : '') ?>">
                    <button class="btn btn-outline-secondary" title="Cari"><i class="bi bi-search"></i></button>
                </form>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <button type="button" class="btn btn-outline-secondary btn-sm tombol-tema" onclick="ubahTema()" title="Terang / Gelap"></button>
                    <?php if ($user['role'] === 'admin') { ?>
                        <span class="badge bg-primary">Admin</span>
                    <?php } else { ?>
                        <span class="badge bg-secondary">User</span>
                    <?php } ?>
                    <a href="profil.php" class="text-reset text-decoration-none fw-semibold small text-nowrap"><?= h($user['username']) ?></a>
                    <a href="profil.php" class="avatar text-decoration-none"><?= h(mb_strtoupper(mb_substr($user['username'], 0, 1))) ?></a>
                </div>
            </div>

            <?php tampil_pesan(); ?>
