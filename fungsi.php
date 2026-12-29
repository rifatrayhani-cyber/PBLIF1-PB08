<?php
// kumpulan fungsi dan konstanta yang dipakai di banyak halaman

const STATUS_KEGIATAN = ['Direncanakan' => 'info', 'Berlangsung' => 'success', 'Selesai' => 'secondary', 'Batal' => 'danger'];
const STATUS_HADIR = ['Hadir' => 'success', 'Izin' => 'info', 'Tidak Hadir' => 'danger', 'Belum' => 'warning'];
const STATUS_DAFTAR = ['Menunggu' => 'warning', 'Disetujui' => 'success', 'Ditolak' => 'danger'];

// ---------- teks aman ----------

// untuk menampilkan teks di HTML
function h($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8');
}

// untuk memasukkan teks ke dalam query
function esc($teks)
{
    global $koneksi;
    return mysqli_real_escape_string($koneksi, (string) $teks);
}

// teks untuk query, kalau kosong jadi NULL
function sql_teks($teks)
{
    $teks = trim((string) $teks);
    if ($teks === '') {
        return "NULL";
    }
    return "'" . esc($teks) . "'";
}

// ---------- data dari form ----------

function get_teks($nama)
{
    if (isset($_GET[$nama]) && is_string($_GET[$nama])) {
        return trim($_GET[$nama]);
    }
    return '';
}

function post_teks($nama)
{
    if (isset($_POST[$nama]) && is_string($_POST[$nama])) {
        return trim($_POST[$nama]);
    }
    return '';
}

// untuk password, spasi tidak boleh dibuang
function post_mentah($nama)
{
    if (isset($_POST[$nama]) && is_string($_POST[$nama])) {
        return $_POST[$nama];
    }
    return '';
}

function tanggal_valid($tanggal)
{
    if (!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $tanggal, $bagian)) {
        return false;
    }
    return checkdate((int) $bagian[2], (int) $bagian[3], (int) $bagian[1]);
}

// ---------- database ----------

// mengambil semua baris hasil query
function ambil_semua($query)
{
    global $koneksi;
    $hasil = mysqli_query($koneksi, $query);
    $baris = [];
    while ($row = mysqli_fetch_assoc($hasil)) {
        $baris[] = $row;
    }
    return $baris;
}

// mengambil satu baris hasil query, kosong = null
function ambil_satu($query)
{
    global $koneksi;
    $hasil = mysqli_query($koneksi, $query);
    $row = mysqli_fetch_assoc($hasil);
    if ($row) {
        return $row;
    }
    return null;
}

// ---------- pindah halaman dan pesan ----------

function pindah($alamat)
{
    header("location:" . $alamat);
    exit;
}

function set_pesan($teks, $sukses = true)
{
    $_SESSION['pesan'] = ['teks' => $teks, 'sukses' => $sukses];
}

function tampil_pesan()
{
    if (!isset($_SESSION['pesan'])) {
        return;
    }
    $kelas = 'danger';
    if ($_SESSION['pesan']['sukses']) {
        $kelas = 'success';
    }
    echo '<div class="alert alert-' . $kelas . ' alert-dismissible fade show" role="alert">'
        . h($_SESSION['pesan']['teks'])
        . '<button type="button" class="btn-close" data-bs-dismiss="alert"></button></div>';
    unset($_SESSION['pesan']);
}

// ---------- login dan hak akses ----------

// dipanggil di awal setiap halaman yang butuh login, hasilnya ada di variabel $user
function wajib_login()
{
    global $koneksi, $user;

    if (!isset($_SESSION['user_id'])) {
        pindah('login.php');
    }

    $id = (int) $_SESSION['user_id'];
    $user = ambil_satu("SELECT id, username, nama, role FROM users WHERE id = $id");

    if (!$user) {
        session_unset();
        session_destroy();
        pindah('login.php');
    }

    // role selalu mengikuti data terbaru di database
    $_SESSION['role'] = $user['role'];
}

function wajib_admin()
{
    global $user;
    if ($user['role'] !== 'admin') {
        pindah('index.php');
    }
}

// cek password akun yang sedang login
function password_cocok($id, $password)
{
    $id = (int) $id;
    $row = ambil_satu("SELECT password FROM users WHERE id = $id");
    return $row && password_verify($password, $row['password']);
}

// ---------- potongan tampilan ----------

function aktif($halaman, $menu)
{
    if ($halaman === $menu) {
        return ' active';
    }
    return '';
}

function badge($teks, $daftarWarna)
{
    $warna = 'secondary';
    if (isset($daftarWarna[$teks])) {
        $warna = $daftarWarna[$teks];
    }
    $tambahan = '';
    if ($warna === 'warning' || $warna === 'info') {
        $tambahan = ' text-dark';
    }
    return '<span class="badge bg-' . $warna . $tambahan . '">' . h($teks) . '</span>';
}

// membuat <option> untuk dropdown
function opsi($daftar, $dipilih = '', $labelSemua = null)
{
    $hasil = '';
    if ($labelSemua !== null) {
        $hasil .= '<option value="">' . h($labelSemua) . '</option>';
    }
    foreach ($daftar as $item) {
        $pilih = '';
        if ((string) $item === (string) $dipilih) {
            $pilih = ' selected';
        }
        $hasil .= '<option' . $pilih . '>' . h($item) . '</option>';
    }
    return $hasil;
}

function tautan_lokasi($lokasi)
{
    if ($lokasi === null || $lokasi === '') {
        return '-';
    }
    return '<a href="https://www.google.com/maps/search/?api=1&amp;query=' . rawurlencode($lokasi)
        . '" target="_blank" class="text-decoration-none">' . h($lokasi) . '</a>';
}

// nama PIC, nomor HP (link WhatsApp), dan Instagram (link)
function tampil_pic($k)
{
    $hasil = '<b>' . h($k['pic']) . '</b>';

    if (!empty($k['picHp'])) {
        $nomor = preg_replace('/^0/', '62', preg_replace('/\D/', '', $k['picHp']));
        $hasil .= '<br><a href="https://wa.me/' . $nomor . '" target="_blank" class="text-decoration-none small">'
            . h($k['picHp']) . '</a>';
    }
    if (!empty($k['picSosmed'])) {
        $username = str_replace('@', '', $k['picSosmed']);
        $hasil .= '<br><a href="https://instagram.com/' . rawurlencode($username)
            . '" target="_blank" class="text-decoration-none small">' . h($k['picSosmed']) . '</a>';
    }
    return $hasil;
}

// tombol kecil untuk daftar atau batal daftar
function form_daftar($id, $aksi, $teks, $kelas, $konfirmasi = '')
{
    $on = '';
    if ($konfirmasi !== '') {
        $on = ' onsubmit="return confirm(\'' . $konfirmasi . '\')"';
    }
    return '<form method="post" action="" class="d-inline"' . $on . '>'
        . '<input type="hidden" name="aksi" value="' . $aksi . '">'
        . '<input type="hidden" name="id" value="' . (int) $id . '">'
        . '<button class="' . $kelas . '">' . $teks . '</button></form>';
}

// kolom "Pendaftaran" di tabel kegiatan, khusus user
function tampil_daftar($k)
{
    $id = (int) $k['id'];
    $tutup = ($k['status'] === 'Selesai' || $k['status'] === 'Batal');
    $status = $k['statusSaya'];

    if ($status === 'Peserta') {
        return '<span class="badge bg-success">Terdaftar sebagai peserta</span>';
    }
    if ($status === 'Menunggu') {
        return '<span class="badge bg-warning text-dark">Menunggu persetujuan</span><br>'
            . form_daftar($id, 'batal', 'Batalkan', 'btn btn-link btn-sm text-danger p-0', 'Batalkan pendaftaran kegiatan ini?');
    }
    if ($status === 'Ditolak') {
        if ($tutup) {
            return '<span class="badge bg-danger">Ditolak</span>';
        }
        return '<span class="badge bg-danger">Ditolak</span><br>'
            . form_daftar($id, 'daftar', 'Daftar lagi', 'btn btn-sm btn-primary');
    }
    if ($tutup) {
        return '<span class="text-muted small">Pendaftaran ditutup</span>';
    }
    return form_daftar($id, 'daftar', 'Daftar', 'btn btn-sm btn-primary');
}

// ---------- laporan ----------

// data yang dipakai halaman Laporan, export Excel, dan export PDF
function data_laporan($dari, $sampai, $kategori, $status)
{
    $syarat = [];
    if ($dari !== '' && tanggal_valid($dari)) {
        $syarat[] = "k.tanggal >= '" . esc($dari) . "'";
    }
    if ($sampai !== '' && tanggal_valid($sampai)) {
        $syarat[] = "k.tanggal <= '" . esc($sampai) . "'";
    }
    if ($kategori !== '') {
        $syarat[] = "c.nama = '" . esc($kategori) . "'";
    }
    if ($status !== '') {
        $syarat[] = "k.status = '" . esc($status) . "'";
    }

    $where = '';
    if (count($syarat) > 0) {
        $where = 'WHERE ' . implode(' AND ', $syarat);
    }

    return ambil_semua("SELECT k.id, k.nama, k.tanggal, k.lokasi, c.nama AS kategori, k.status,
                               COALESCE(u.nama, k.pic) AS pic,
                               (SELECT COUNT(*) FROM peserta p WHERE p.kegiatan_id = k.id) AS jumlah_peserta,
                               (SELECT COUNT(*) FROM peserta p WHERE p.kegiatan_id = k.id AND p.kehadiran = 'Hadir') AS jumlah_hadir
                        FROM kegiatan k
                        JOIN kategori c ON c.id = k.kategori_id
                        LEFT JOIN users u ON u.id = k.pic_user_id
                        $where
                        ORDER BY k.tanggal, k.id");
}

// data lengkap satu kegiatan untuk halaman detail laporan dan export
function detail_laporan($id)
{
    global $koneksi;
    $id = (int) $id;

    // kolom catatan dibuat otomatis kalau belum ada
    if (!ambil_satu("SHOW COLUMNS FROM kegiatan LIKE 'catatan_laporan'")) {
        mysqli_query($koneksi, "ALTER TABLE kegiatan ADD catatan_laporan TEXT NULL");
    }

    $k = ambil_satu("SELECT k.*, c.nama AS kategori, COALESCE(u.nama, k.pic) AS nama_pic
                     FROM kegiatan k
                     LEFT JOIN kategori c ON c.id = k.kategori_id
                     LEFT JOIN users u ON u.id = k.pic_user_id
                     WHERE k.id = $id");
    if (!$k) {
        set_pesan('Kegiatan tidak ditemukan.', false);
        pindah('laporan.php');
    }

    $peserta = ambil_semua("SELECT u.nama, u.nim, u.jabatan, p.kehadiran, p.keterangan
                            FROM peserta p JOIN users u ON u.id = p.user_id
                            WHERE p.kegiatan_id = $id ORDER BY u.nama");

    $info = [
        'Nama Kegiatan' => $k['nama'],
        'Kategori' => $k['kategori'],
        'Tanggal' => $k['tanggal'],
        'Jam' => substr((string) $k['jam'], 0, 5),
        'Lokasi' => $k['lokasi'],
        'Status' => $k['status'],
        'PIC' => $k['nama_pic'],
        'No. HP PIC' => $k['pic_hp'] ?? '',
        'Sosmed PIC' => $k['pic_sosmed'] ?? '',
        'Deskripsi' => $k['deskripsi'] ?? '',
    ];

    return [$info, $peserta, (string) $k['catatan_laporan']];
}
