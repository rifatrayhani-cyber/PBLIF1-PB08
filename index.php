<?php
session_start();
require 'api/koneksi.php';

$user = null;
if (isset($_SESSION['user_id'])) {
    $q = $pdo->prepare('SELECT username, nama, role FROM users WHERE id = ?');
    $q->execute([$_SESSION['user_id']]);
    $user = $q->fetch() ?: null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Jadwalin - Agenda Kegiatan Organisasi Mahasiswa</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <link rel="stylesheet" href="CSS Jadwalin.css">

    <!-- Biar tidak shutter -->
    <script>document.documentElement.setAttribute('data-bs-theme', localStorage.getItem('tema') || (matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'));</script>
</head>
<body class="d-flex flex-column min-vh-100 <?= ($user['role'] ?? '') === 'user' ? 'role-user' : '' ?>">

    <!-- LOGIN -->
        <div id="page-login" class="container my-auto <?= $user ? 'd-none' : '' ?>">
        <button id="btn-tema-login" type="button" class="btn btn-outline-secondary btn-sm btn-tema-login" onclick="ubahTema()" title="Terang / Gelap"></button>
        <div class="card login-card border-0"><div class="row g-0">
            <div class="col-md-6 login-left d-flex flex-column justify-content-center">
                <div class="d-flex align-items-center gap-3 mb-3">
                 <span class="logo-badge logo-badge-lg"><img src="LOGOFIXJADWALIN.png" alt="Logo Jadwalin"></span>
                 <h2 class="fw-bold m-0">Jadwalin</h2>
                </div>
                <p class="lead text-white login-desc">Kelola agenda, peserta, dan kehadiran kegiatan organisasi mahasiswa dalam satu tempat.</p>
            </div>
                        <div class="col-md-6 login-right">
                <div id="form-login">
                    <h4 class="fw-bold mb-2">Masuk</h4>
                    <p class="text-muted small mb-4">Masuk ke akun Jadwalin</p>
                    <form onsubmit="login(event)">
                        <input id="username" class="form-control mb-3" placeholder="Username" required>
                        <input id="password" type="password" class="form-control mb-3" placeholder="Password" required>
                        <button class="btn btn-primary w-100 fw-semibold">Masuk</button>
                        <div id="login-error" class="text-danger small mt-2 d-none">Username atau password salah.</div>
                    </form>
                    <p class="small text-center mt-3 mb-0">Belum punya akun? <a href="#" onclick="tukarForm('daftar');return false">Daftar</a></p>
                </div>
                <div id="form-daftar" class="d-none">
                    <h4 class="fw-bold mb-2">Daftar</h4>
                    <p class="text-muted small mb-4">Buat akun baru</p>
                    <form onsubmit="daftar(event)">
                        <input id="daftar-nama" class="form-control mb-3" placeholder="Nama lengkap" maxlength="100" required>
                        <input id="daftar-username" class="form-control mb-3" placeholder="Username (huruf, angka, _)" pattern="[A-Za-z0-9_]{3,30}" title="3-30 karakter: huruf, angka, atau _" required>
                        <input id="daftar-password" type="password" class="form-control mb-3" placeholder="Password (minimal 6 karakter)" minlength="6" maxlength="72" required>
                        <input id="daftar-password2" type="password" class="form-control mb-3" placeholder="Ulangi password" required>
                        <button class="btn btn-primary w-100 fw-semibold">Daftar</button>
                        <div id="daftar-error" class="text-danger small mt-2 d-none"></div>
                    </form>
                    <p class="small text-center mt-3 mb-0">Sudah punya akun? <a href="#" onclick="tukarForm('login');return false">Masuk</a></p>
                </div>
            </div>
        </div></div>
    </div>

    
  <!-- APLIKASI -->
    <div id="app" class="main-wrapper flex-grow-1 <?= $user ? 'd-flex' : 'd-none' ?>">

        <div class="sidebar p-3 text-white">
            <h4 class="fw-bold px-3 py-2 border-bottom border-secondary mb-2 mb-lg-4 d-flex justify-content-between align-items-center">
                <a href="#" class="text-white text-decoration-none d-flex align-items-center gap-2" data-page="dashboard">
                    <span class="logo-badge logo-badge-sm"><img src="LOGOFIXJADWALIN.png" alt="Logo Jadwalin"></span>Jadwalin
                </a>
                <button class="btn btn-outline-light btn-sm d-lg-none" type="button" data-bs-toggle="collapse" data-bs-target="#menu-sidebar" title="Menu"><i class="bi bi-list"></i></button>
            </h4>
            <ul class="nav nav-pills flex-column collapse d-lg-block" id="menu-sidebar">
                <li><a href="#" class="nav-link active" data-page="dashboard"><i class="bi bi-house"></i>Dashboard</a></li>
                <li><a href="#" class="nav-link" data-page="kegiatan"><i class="bi bi-calendar-week"></i>Kegiatan</a></li>
                <li class="admin-only"><a href="#" class="nav-link" data-page="anggota"><i class="bi bi-people"></i>Anggota</a></li>
                <li class="admin-only"><a href="#" class="nav-link" data-page="peserta"><i class="bi bi-person-check"></i>Peserta</a></li>
                <li class="admin-only"><a href="#" class="nav-link" data-page="kategori"><i class="bi bi-tags"></i>Kategori</a></li>
                <li class="admin-only border-top pt-2 mt-2"><a href="#" class="nav-link" data-page="laporan"><i class="bi bi-file-earmark-bar-graph"></i>Laporan</a></li>
                <li class="border-top pt-2 mt-2"><a href="#" class="nav-link" data-page="profil"><i class="bi bi-person-circle"></i>Profil</a></li>
                <li class="mt-4"><a href="#" class="nav-link text-warning fw-bold" onclick="logout()"><i class="bi bi-box-arrow-right"></i>Logout</a></li>
            </ul>
        </div>

        <div class="content-area">

            <!-- NAVBAR ATAS + PENCARIAN -->
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 bg-body p-3 rounded shadow-sm">
                <form class="input-group flex-grow-1" style="max-width:360px;min-width:200px" onsubmit="search(event)">
                    <input id="q" class="form-control" placeholder="Cari kegiatan / lokasi...">
                    <button class="btn btn-outline-secondary" title="Cari"><i class="bi bi-search"></i></button>
                </form>
                <div class="d-flex align-items-center gap-2 ms-auto">
                    <button id="btn-tema" type="button" class="btn btn-outline-secondary btn-sm" onclick="ubahTema()" title="Terang / Gelap"></button>
                    <span id="role-label" class="badge <?= ($user['role'] ?? 'admin') === 'user' ? 'bg-secondary' : 'bg-primary' ?>"><?= ($user['role'] ?? 'admin') === 'user' ? 'User' : 'Admin' ?></span>
                    <span id="user-name" role="button" onclick="show('profil')" class="fw-semibold small text-nowrap"><?= htmlspecialchars($user['username'] ?? '') ?></span>
                    <div id="avatar" role="button" onclick="show('profil')" class="avatar"><?= htmlspecialchars(mb_strtoupper(mb_substr($user['username'] ?? '', 0, 1))) ?></div>
                </div>
            </div>

             <!-- DASHBOARD -->
            <div id="view-dashboard" class="page-view">
                <h3 class="fw-bold mb-4">Dashboard</h3>
                <div class="row g-3 mb-4">
                    <div class="col-md-4"><div class="card p-3 shadow-sm"><span class="text-muted small">Total Kegiatan</span><h2 class="fw-bold m-0" id="d-kegiatan">0</h2></div></div>
                    <div class="col-md-4"><div class="card p-3 shadow-sm"><span class="text-muted small">Peserta Terdaftar</span><h2 class="fw-bold m-0" id="d-peserta">0</h2></div></div>
                    <div class="col-md-4"><div class="card p-3 shadow-sm"><span class="text-muted small">Kegiatan Berlangsung</span><h2 class="fw-bold m-0" id="d-jalan">0</h2></div></div>
                </div>
                <div class="row g-3">
                    <div class="col-md-8"><div class="card p-3 shadow-sm">
                        <h5 class="fw-bold mb-3">Agenda Terdekat</h5>
                        <table class="table table-bordered align-middle">
                            <thead><tr><th>Kegiatan</th><th>Tanggal</th><th>Jam</th><th>Lokasi</th><th>Status</th></tr></thead>
                            <tbody id="t-agenda"></tbody>
                        </table>
                    </div></div>
                    <div class="col-md-4"><div class="card p-3 shadow-sm text-center h-100">
                        <h5 class="fw-bold text-start mb-3">Kalender</h5>
                        <input type="date" class="form-control mb-3" onchange="pickDate(this.value)">
                        <div id="cal-info" class="border rounded p-3 text-muted bg-body-tertiary">Pilih tanggal untuk melihat agenda.</div>
                    </div></div>
                </div>
            </div>

            <!-- KEGIATAN -->
            <div id="view-kegiatan" class="page-view d-none">
                <h3 class="fw-bold mb-4">Data Kegiatan</h3>
                <div class="card p-3 shadow-sm">
                    <div class="row g-2 mb-3" oninput="renderKegiatan()">
                        <div class="col-md-3"><input id="flt-pic" class="form-control form-control-sm" placeholder="Filter PIC / No. HP / Sosmed"></div>
                        <div class="col-md-3"><select id="flt-kategori" class="form-select form-select-sm"></select></div>
                        <div class="col-md-2"><select id="flt-status" class="form-select form-select-sm"></select></div>
                        <div class="col-md-2"><input id="flt-tanggal" type="date" class="form-control form-control-sm" title="Tanggal"></div>
                        <div class="col-md-2"><button type="button" class="btn btn-outline-secondary btn-sm w-100" onclick="resetFilter()">Reset</button></div>
                    </div>
                    <div class="mb-3"><button class="btn btn-primary admin-only" onclick="showForm()">+ Tambah Kegiatan</button></div>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                            <thead><tr><th>Nama Kegiatan</th><th>Kategori</th><th>Tanggal</th><th>Jam</th><th>Lokasi</th><th>PIC &amp; Kontak</th><th>Status</th><th class="admin-only">Aksi</th></tr></thead>
                            <tbody id="t-kegiatan"></tbody>
                        </table>
                    </div>
                </div>
            </div>

             <!-- FORM TAMBAH / EDIT KEGIATAN -->
            <div id="view-form" class="page-view d-none">
                <h3 class="fw-bold mb-4" id="form-title"></h3>
                <form class="card p-4 shadow-sm" onsubmit="saveKegiatan(event)">
                    <input type="hidden" id="f-id">
                    <div class="row g-3">
                        <div class="col-12"><label class="form-label small fw-semibold">Nama Kegiatan</label><input id="f-nama" class="form-control" required></div>
                        <div class="col-md-6">
                            <label class="form-label small fw-semibold">Kategori / Nama Event</label>
                            <select id="f-kategori" class="form-select" onchange="toggleKategoriBaru()"></select>
                            <input id="f-kategoriBaru" class="form-control mt-2 d-none" placeholder="Ketik nama kategori baru">
                        </div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Tanggal</label><input id="f-tanggal" type="date" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Jam</label><input id="f-jam" type="time" class="form-control" required></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Lokasi</label><input id="f-lokasi" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold">PIC (Penanggung Jawab)</label><input id="f-pic" class="form-control" required></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold">No. HP PIC</label><input id="f-picHp" class="form-control" placeholder="08xxxxxxxxxx"></div>
                        <div class="col-md-4"><label class="form-label small fw-semibold">Media Sosial PIC</label><input id="f-picSosmed" class="form-control" placeholder="@username"></div>
                        <div class="col-md-6"><label class="form-label small fw-semibold">Status</label><select id="f-status" class="form-select"></select></div>
                        <div class="col-12"><label class="form-label small fw-semibold">Deskripsi</label><textarea id="f-deskripsi" class="form-control" rows="3"></textarea></div>
                    </div>
                    <div class="d-flex gap-2 mt-4">
                        <button type="button" class="btn btn-secondary" onclick="show('kegiatan')">Batal</button>
                        <button class="btn btn-primary">Simpan</button>
                    </div>
                </form>
            </div>

             <!-- ANGGOTA -->
            <div id="view-anggota" class="page-view d-none">
                <h3 class="fw-bold mb-4">Data Anggota</h3>
                <div class="card p-3 shadow-sm">
                    <div class="mb-3"><button class="btn btn-primary" onclick="formAnggota()">+ Tambah Anggota</button></div>
                    <table class="table table-bordered align-middle">
                        <thead><tr><th>NIM</th><th>Nama</th><th>Jabatan</th><th>No. HP</th><th>Terdaftar di</th><th>Aksi</th></tr></thead>
                        <tbody id="t-anggota"></tbody>
                    </table>
                </div>
            </div>

            <!-- PESERTA -->
            <div id="view-peserta" class="page-view d-none">
                <h3 class="fw-bold mb-4">Peserta dan Kehadiran</h3>
                <div class="card p-3 shadow-sm">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3">
                        <div class="d-flex align-items-center gap-2">
                            <b>Kegiatan:</b><select id="p-kegiatan" class="form-select w-auto" onchange="renderPeserta()"></select>
                        </div>
                        <button class="btn btn-primary text-nowrap" onclick="formPeserta()">+ Tambah Peserta</button>
                    </div>
                    <div class="table-responsive">
                        <table class="table table-bordered align-middle">
                          <thead><tr><th>NIM</th><th>Nama Anggota</th><th>Jabatan</th><th>No. HP</th><th>Kehadiran</th><th>Aksi</th></tr></thead>
                          <tbody id="t-peserta"></tbody>
                        </table>
                    </div>
                </div>
            </div>

             <!-- KATEGORI -->
            <div id="view-kategori" class="page-view d-none">
                <h3 class="fw-bold mb-4">Data Kategori</h3>
                <div class="card p-3 shadow-sm">
                    <table class="table table-bordered align-middle">
                        <thead><tr><th>Kategori</th><th>Jumlah Kegiatan</th><th>Aksi</th></tr></thead>
                        <tbody id="t-kategori"></tbody>
                    </table>
                </div>
            </div>

            <!-- PROFIL -->
            <div id="view-profil" class="page-view d-none">
                <h3 class="fw-bold mb-4">Profil Saya</h3>
                <div class="row g-4">
                                        <div class="col-lg-7">
                        <div class="card p-4 shadow-sm">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <h5 class="fw-bold m-0">Biodata</h5>
                                <button id="btn-edit-biodata" type="button" class="btn btn-outline-primary btn-sm" onclick="modeBiodata(true)"><i class="bi bi-pencil me-1"></i>Edit</button>
                            </div>

                            <!-- tampilan biasa -->
                            <dl id="biodata-tampil" class="row mb-0">
                                <dt class="col-sm-4 text-muted fw-normal">Nama lengkap</dt>
                                <dd class="col-sm-8" id="t-nama">-</dd>
                                <dt class="col-sm-4 text-muted fw-normal">NIM</dt>
                                <dd class="col-sm-8" id="t-nim">-</dd>
                                <dt class="col-sm-4 text-muted fw-normal">Program studi</dt>
                                <dd class="col-sm-8" id="t-prodi">-</dd>
                                <dt class="col-sm-4 text-muted fw-normal">No. HP</dt>
                                <dd class="col-sm-8" id="t-hp">-</dd>
                                <dt class="col-sm-4 text-muted fw-normal">Email</dt>
                                <dd class="col-sm-8" id="t-email">-</dd>
                                <dt class="col-sm-4 text-muted fw-normal">Instagram</dt>
                                <dd class="col-sm-8 mb-0" id="t-instagram">-</dd>
                            </dl>

                            <!-- form edit -->
                            <form id="biodata-form" class="d-none" onsubmit="simpanBiodata(event)">
                                <label class="form-label small">Nama lengkap</label>
                                <input id="p-nama" class="form-control mb-3" maxlength="100" required>
                                <div class="row">
                                    <div class="col-md-6">
                                        <label class="form-label small">NIM</label>
                                        <input id="p-nim" class="form-control mb-3" maxlength="20" pattern="[0-9]*" title="Hanya angka">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">Program studi</label>
                                        <input id="p-prodi" class="form-control mb-3" maxlength="100">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">No. HP</label>
                                        <input id="p-hp" class="form-control mb-3" maxlength="20">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">Email</label>
                                        <input id="p-email" type="email" class="form-control mb-3" maxlength="100">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small">Instagram</label>
                                        <div class="input-group mb-3">
                                            <span class="input-group-text">@</span>
                                            <input id="p-instagram" class="form-control" maxlength="31" placeholder="username">
                                        </div>
                                    </div>
                                </div>
                                <button class="btn btn-primary">Simpan</button>
                                <button type="button" class="btn btn-outline-secondary" onclick="batalBiodata()">Batal</button>
                            </form>

                            <div id="pesan-biodata" class="small mt-2"></div>
                        </div>
                    </div>

                    <div class="col-lg-5">
                        <div class="card p-4 shadow-sm mb-4">
                            <h5 class="fw-bold mb-3">Ganti Username</h5>
                            <form onsubmit="gantiUsername(event)">
                                <label class="form-label small">Username</label>
                                <input id="p-username" class="form-control mb-3" pattern="[A-Za-z0-9_]{3,30}" title="3-30 karakter: huruf, angka, atau _" required>
                                <label class="form-label small">Password saat ini</label>
                                <input id="p-username-pw" type="password" class="form-control mb-3" required>
                                <button class="btn btn-primary">Ganti username</button>
                                <div id="pesan-username" class="small mt-2"></div>
                            </form>
                        </div>

                        <div class="card p-4 shadow-sm">
                            <h5 class="fw-bold mb-3">Ganti Password</h5>
                            <form onsubmit="gantiPassword(event)">
                                <label class="form-label small">Password saat ini</label>
                                <input id="p-pw-lama" type="password" class="form-control mb-3" required>
                                <label class="form-label small">Password baru (minimal 6 karakter)</label>
                                <input id="p-pw-baru" type="password" class="form-control mb-3" minlength="6" maxlength="72" required>
                                <label class="form-label small">Ulangi password baru</label>
                                <input id="p-pw-baru2" type="password" class="form-control mb-3" required>
                                <button class="btn btn-primary">Ganti password</button>
                                <div id="pesan-password" class="small mt-2"></div>
                            </form>
                        </div>
                    </div>
                </div>
            </div>

            <!-- LAPORAN -->
            <div id="view-laporan" class="page-view d-none">
                <h3 class="fw-bold mb-4">Laporan Kegiatan</h3>
                <div class="card p-3 shadow-sm">
                    <div class="row g-2 mb-3" oninput="renderLaporan()">
                        <div class="col-md-4"><input id="lap-tanggal" type="date" class="form-control" title="Tanggal"></div>
                        <div class="col-md-4"><select id="lap-kategori" class="form-select"></select></div>
                        <div class="col-md-4"><select id="lap-status" class="form-select"></select></div>
                    </div>
                    <div class="d-flex gap-2 mb-3">
                        <button class="btn btn-outline-danger btn-sm" onclick="exportPDF()">Export PDF</button>
                        <button class="btn btn-outline-success btn-sm" onclick="exportExcel()">Export Excel</button>
                    </div>
                    <table class="table table-bordered text-center align-middle">
                        <thead><tr><th>Nama Kegiatan</th><th>Tanggal</th><th>Lokasi</th><th>Kategori</th><th>Status</th><th>PIC</th></tr></thead>
                        <tbody id="t-laporan"></tbody>
                    </table>
                </div>
            </div>

        </div>
    </div>

     <!-- MODAL UMUM (dipakai Anggota, Peserta, Kategori) -->
    <div class="modal fade" id="modal" tabindex="-1">
        <div class="modal-dialog"><form class="modal-content" id="m-form">
            <div class="modal-header"><h5 class="modal-title fw-bold" id="m-title"></h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
            <div class="modal-body" id="m-body"></div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Batal</button>
                <button class="btn btn-primary">Simpan</button>
            </div>
        </form></div>
    </div>

    <footer class="mt-auto py-3 bg-body border-top text-center text-muted small">@2026 PBLIF1-PB08</footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.8/dist/js/bootstrap.bundle.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/jspdf-autotable/3.8.2/jspdf.plugin.autotable.min.js"></script>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
    <script src="Java Jadwalin.js?v=3"></script>
</body>
</html>
