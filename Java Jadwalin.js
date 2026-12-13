// warna badge Bootstrap untuk tiap status
const WARNA_STATUS = { Direncanakan: 'info', Berlangsung: 'success', Selesai: 'secondary', Batal: 'danger' };
const WARNA_HADIR = { Hadir: 'success', Izin: 'info', 'Tidak Hadir': 'danger', Belum: 'warning' };
const DAFTAR_JABATAN = ['Ketua', 'Wakil Ketua', 'Sekretaris', 'Bendahara', 'Anggota'];
const JUDUL_LAPORAN = ['No', 'Nama Kegiatan', 'Tanggal', 'Lokasi', 'Kategori', 'Status', 'PIC'];

// data utama aplikasi
let db = {
    dataKegiatan: [],
    anggota: [],
    peserta: [],
    kategori: ['Lomba', 'Workshop', 'Pengaderan', 'Event Besar', 'PKKMB']
};
let role = 'admin';
let modalForm;


/* ---------- Fungsi bantu ---------- */

function ambil(id) {
    return document.getElementById(id);
}

// supaya tanda < > " ' yang diketik user tidak merusak HTML
function aman(teks) {
    if (teks === undefined || teks === null) {
        return '';
    }
    teks = String(teks);
    teks = teks.replace(/&/g, '&amp;');
    teks = teks.replace(/</g, '&lt;');
    teks = teks.replace(/>/g, '&gt;');
    teks = teks.replace(/"/g, '&quot;');
    teks = teks.replace(/'/g, '&#39;');
    return teks;
}

function isAdmin() {
    return role === 'admin';
}

// membuat isi <option> untuk dropdown
function buatOpsi(daftar, dipilih, labelSemua) {
    let hasil = '';
    if (labelSemua) {
        hasil = '<option value="">' + labelSemua + '</option>';
    }
    for (let i = 0; i < daftar.length; i++) {
        if (daftar[i] === dipilih) {
            hasil += '<option selected>' + aman(daftar[i]) + '</option>';
        } else {
            hasil += '<option>' + aman(daftar[i]) + '</option>';
        }
    }
    return hasil;
}

function buatBadge(teks, daftarWarna) {
    const warna = daftarWarna[teks];
    let tambahan = '';
    // warna kuning dan biru muda butuh tulisan gelap
    if (warna === 'warning' || warna === 'info') {
        tambahan = ' text-dark';
    }
    return '<span class="badge bg-' + warna + tambahan + '">' + aman(teks) + '</span>';
}

function buatDropdown(daftarWarna, nilai, aksi) {
    const pilihan = Object.keys(daftarWarna);
    return '<select class="form-select form-select-sm border-2 border-' + daftarWarna[nilai] + '" onchange="' + aksi + '">'
        + buatOpsi(pilihan, nilai) + '</select>';
}

// membuat satu baris tabel dari array isi kolom
function buatBaris(kolom, tambahan) {
    let hasil = '<tr>';
    for (let i = 0; i < kolom.length; i++) {
        hasil += '<td>' + kolom[i] + '</td>';
    }
    if (tambahan) {
        hasil += tambahan;
    }
    return hasil + '</tr>';
}

// kalau tidak ada data, tampilkan tulisan "Belum ada data"
function isiTabel(idTabel, html, jumlahKolom) {
    if (html === '') {
        html = '<tr><td colspan="' + jumlahKolom + '" class="text-center text-muted">Belum ada data.</td></tr>';
    }
    ambil(idTabel).innerHTML = html;
}

function buatLink(alamat, teks, kelas) {
    return '<a href="' + alamat + '" target="_blank" class="text-decoration-none ' + (kelas || '') + '">' + aman(teks) + '</a>';
}

// lokasi dibuat link ke Google Maps
function tampilLokasi(lokasi) {
    if (!lokasi) {
        return '-';
    }
    return buatLink('https://www.google.com/maps/search/?api=1&query=' + encodeURIComponent(lokasi), lokasi);
}

// nama PIC + link WhatsApp + link Instagram
function tampilPic(k) {
    let hasil = '<b>' + aman(k.pic) + '</b>';
    if (k.picHp) {
        const nomor = k.picHp.replace(/\D/g, '').replace(/^0/, '62');
        hasil += '<br>' + buatLink('https://wa.me/' + nomor, k.picHp, 'small');
    }
    if (k.picSosmed) {
        const username = k.picSosmed.replace('@', '');
        hasil += '<br>' + buatLink('https://instagram.com/' + encodeURIComponent(username), k.picSosmed, 'small');
    }
    return hasil;
}

// kategori bawaan + kategori baru yang pernah diketik
function ambilKategori() {
    const hasil = [];
    for (let i = 0; i < db.kategori.length; i++) {
        hasil.push(db.kategori[i]);
    }
    for (let i = 0; i < db.dataKegiatan.length; i++) {
        const kat = db.dataKegiatan[i].kategori;
        if (!hasil.includes(kat)) {
            hasil.push(kat);
        }
    }
    return hasil;
}

// cek filter tanggal, kategori, dan status
// awalan = 'flt' (halaman kegiatan) atau 'lap' (halaman laporan)
function cocokFilter(awalan, k) {
    const daftarFilter = ['tanggal', 'kategori', 'status'];
    for (let i = 0; i < daftarFilter.length; i++) {
        const nilai = ambil(awalan + '-' + daftarFilter[i]).value;
        if (nilai !== '' && k[daftarFilter[i]] !== nilai) {
            return false;
        }
    }
    return true;
}

function cariKegiatan(id) {
    for (let i = 0; i < db.dataKegiatan.length; i++) {
        if (db.dataKegiatan[i].id === id) {
            return db.dataKegiatan[i];
        }
    }
    return null;
}

function cariAnggota(nim) {
    for (let i = 0; i < db.anggota.length; i++) {
        if (db.anggota[i].nim === nim) {
            return db.anggota[i];
        }
    }
    return null;
}


/* ---------- Simpan dan tampilkan data ---------- */

function simpanData() {
    tampilSemua();
}

function tampilSemua() {
    const kategori = ambilKategori();
    const status = Object.keys(WARNA_STATUS);

    // isi dropdown pada form dan filter
    ambil('f-kategori').innerHTML = buatOpsi(kategori) + '<option value="__baru">+ Tambah kategori baru...</option>';
    ambil('f-status').innerHTML = buatOpsi(status);

    const awalan = ['flt', 'lap'];
    for (let i = 0; i < awalan.length; i++) {
        const katDipilih = ambil(awalan[i] + '-kategori').value;
        const stDipilih = ambil(awalan[i] + '-status').value;
        ambil(awalan[i] + '-kategori').innerHTML = buatOpsi(kategori, katDipilih, 'Semua Kategori');
        ambil(awalan[i] + '-status').innerHTML = buatOpsi(status, stDipilih, 'Semua Status');
    }

    tampilDashboard();
    tampilAnggota();
    tampilKategori();
    renderKegiatan();
    renderPeserta();
    renderLaporan();
}

function tampilDashboard() {
    const semua = db.dataKegiatan;

    // hitung kegiatan yang sedang dijalankan
    let jumlahJalan = 0;
    for (let i = 0; i < semua.length; i++) {
        if (semua[i].status === 'Berlangsung') {
            jumlahJalan++;
        }
    }
    ambil('d-kegiatan').textContent = semua.length;
    ambil('d-peserta').textContent = db.peserta.length;
    ambil('d-jalan').textContent = jumlahJalan;

    // urutkan dari tanggal paling awal, ambil 5 saja
    const urut = semua.slice();
    urut.sort(function (a, b) {
        return (a.tanggal + a.jam).localeCompare(b.tanggal + b.jam);
    });

    let html = '';
    for (let i = 0; i < urut.length && i < 5; i++) {
        const k = urut[i];
        html += buatBaris([aman(k.nama), k.tanggal, k.jam, tampilLokasi(k.lokasi), buatBadge(k.status, WARNA_STATUS)]);
    }
    isiTabel('t-agenda', html, 5);
}

function tampilAnggota() {
    let html = '';
    for (let i = 0; i < db.anggota.length; i++) {
        const a = db.anggota[i];

        // hitung anggota ini ikut berapa kegiatan
        let jumlah = 0;
        for (let j = 0; j < db.peserta.length; j++) {
            if (db.peserta[j].nim === a.nim) {
                jumlah++;
            }
        }

        const aksi = '<td class="text-nowrap"><a href="#" onclick="formAnggota(\'' + a.nim + '\');return false">Edit</a> | '
            + '<a href="#" class="text-danger" onclick="hapusAnggota(\'' + a.nim + '\');return false">Hapus</a></td>';
        html += buatBaris([a.nim, aman(a.nama), aman(a.jabatan), aman(a.noHp) || '-', jumlah + ' kegiatan'], aksi);
    }
    isiTabel('t-anggota', html, 6);
}

function tampilKategori() {
    const kategori = ambilKategori();
    let html = '';
    for (let i = 0; i < kategori.length; i++) {
        let jumlah = 0;
        for (let j = 0; j < db.dataKegiatan.length; j++) {
            if (db.dataKegiatan[j].kategori === kategori[i]) {
                jumlah++;
            }
        }
        // kirim nomor urut ke lihatKategori supaya nama kategori tidak bentrok dengan tanda kutip
        const aksi = '<a href="#" onclick="lihatKategori(' + i + ');return false">Lihat kegiatan</a>';
        html += buatBaris([aman(kategori[i]), jumlah, aksi]);
    }
    isiTabel('t-kategori', html, 3);
}


/* ---------- Mode terang / gelap ---------- */

function setTema(tema) {
    document.documentElement.setAttribute('data-bs-theme', tema);
    localStorage.setItem('tema', tema);
    const ikon = (tema === 'dark')
        ? '<i class="bi bi-sun-fill"></i>'
        : '<i class="bi bi-moon-stars-fill"></i>';
    ambil('btn-tema').innerHTML = ikon;
    ambil('btn-tema-login').innerHTML = ikon;
}

function ubahTema() {
    const sekarang = document.documentElement.getAttribute('data-bs-theme');
    if (sekarang === 'dark') {
        setTema('light');
    } else {
        setTema('dark');
    }
}


/* ---------- Login dan navigasi ---------- */

async function muatKategori() {
    const respon = await fetch('api/kategori.php');
    if (respon.ok) {
        db.kategori = await respon.json();
    }
}

function pesanProfil(id, teks, sukses) {
    const el = ambil(id);
    el.textContent = teks;
    el.className = 'small mt-2 ' + (sukses ? 'text-success' : 'text-danger');
}

async function kirimProfil(data) {
    const respon = await fetch('api/profil.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    const hasil = await respon.json().catch(function () { return {}; });
    return { ok: respon.ok, hasil: hasil };
}

let profilTersimpan = {};

// isi tampilan dan form dengan data profil dari server, dan segarkan username di pojok kanan atas
function isiProfil(p) {
    profilTersimpan = p;

    ambil('t-nama').textContent = p.nama || '-';
    ambil('t-nim').textContent = p.nim || '-';
    ambil('t-prodi').textContent = p.prodi || '-';
    ambil('t-hp').textContent = p.noHp || '-';
    ambil('t-email').textContent = p.email || '-';
    ambil('t-instagram').textContent = p.instagram ? '@' + p.instagram : '-';

    ambil('p-nama').value = p.nama || '';
    ambil('p-nim').value = p.nim || '';
    ambil('p-prodi').value = p.prodi || '';
    ambil('p-hp').value = p.noHp || '';
    ambil('p-email').value = p.email || '';
    ambil('p-instagram').value = p.instagram || '';
    ambil('p-username').value = p.username || '';

    ambil('user-name').textContent = p.username;
    ambil('avatar').textContent = p.username[0].toUpperCase();
}

// true = tampilkan form edit, false = tampilkan biodata biasa
function modeBiodata(edit) {
    ambil('biodata-tampil').classList.toggle('d-none', edit);
    ambil('biodata-form').classList.toggle('d-none', !edit);
    ambil('btn-edit-biodata').classList.toggle('d-none', edit);
    if (edit) {
        ambil('pesan-biodata').textContent = '';
    }
}

// batal edit: isi form dikembalikan ke data yang tersimpan
function batalBiodata() {
    isiProfil(profilTersimpan);
    modeBiodata(false);
}

async function muatProfil() {
    modeBiodata(false);
    ['pesan-biodata', 'pesan-username', 'pesan-password'].forEach(function (id) {
        ambil(id).textContent = '';
    });
    ambil('p-username-pw').value = '';
    ambil('p-pw-lama').value = '';
    ambil('p-pw-baru').value = '';
    ambil('p-pw-baru2').value = '';

    const respon = await fetch('api/profil.php');
    if (respon.ok) {
        isiProfil(await respon.json());
    }
}

async function simpanBiodata(e) {
    e.preventDefault();
    const hasil = await kirimProfil({
        aksi: 'biodata',
        nama: ambil('p-nama').value,
        nim: ambil('p-nim').value,
        prodi: ambil('p-prodi').value,
        noHp: ambil('p-hp').value,
        email: ambil('p-email').value,
        instagram: ambil('p-instagram').value
    });
    if (hasil.ok) {
        isiProfil(hasil.hasil);
        modeBiodata(false);
        pesanProfil('pesan-biodata', 'Biodata berhasil disimpan.', true);
    } else {
        pesanProfil('pesan-biodata', hasil.hasil.pesan || 'Gagal menyimpan.', false);
    }
}

async function gantiUsername(e) {
    e.preventDefault();
    const hasil = await kirimProfil({
        aksi: 'username',
        username: ambil('p-username').value,
        password: ambil('p-username-pw').value
    });
    ambil('p-username-pw').value = '';
    if (hasil.ok) {
        isiProfil(hasil.hasil);
        pesanProfil('pesan-username', 'Username berhasil diganti.', true);
    } else {
        pesanProfil('pesan-username', hasil.hasil.pesan || 'Gagal mengganti username.', false);
    }
}

async function gantiPassword(e) {
    e.preventDefault();
    if (ambil('p-pw-baru').value !== ambil('p-pw-baru2').value) {
        pesanProfil('pesan-password', 'Konfirmasi password tidak sama.', false);
        return;
    }
    const hasil = await kirimProfil({
        aksi: 'password',
        passwordLama: ambil('p-pw-lama').value,
        passwordBaru: ambil('p-pw-baru').value
    });
    ambil('p-pw-lama').value = '';
    ambil('p-pw-baru').value = '';
    ambil('p-pw-baru2').value = '';
    if (hasil.ok) {
        pesanProfil('pesan-password', 'Password berhasil diganti.', true);
    } else {
        pesanProfil('pesan-password', hasil.hasil.pesan || 'Gagal mengganti password.', false);
    }
}

function tukarForm(mode) {
    ambil('form-login').classList.toggle('d-none', mode === 'daftar');
    ambil('form-daftar').classList.toggle('d-none', mode !== 'daftar');
}

async function daftar(e) {
    e.preventDefault();
    const pesan = ambil('daftar-error');
    pesan.classList.add('d-none');

    if (ambil('daftar-password').value !== ambil('daftar-password2').value) {
        pesan.textContent = 'Konfirmasi password tidak sama.';
        pesan.classList.remove('d-none');
        return;
    }

    const respon = await fetch('api/register.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            nama: ambil('daftar-nama').value.trim(),
            username: ambil('daftar-username').value.trim(),
            password: ambil('daftar-password').value
        })
    });

    if (!respon.ok) {
        const hasil = await respon.json().catch(function () { return {}; });
        pesan.textContent = hasil.pesan || 'Pendaftaran gagal.';
        pesan.classList.remove('d-none');
        return;
    }

    await bukaAplikasi(await respon.json());
}

async function login(e) {
    e.preventDefault();

    const respon = await fetch('api/login.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({
            username: ambil('username').value.trim(),
            password: ambil('password').value
        })
    });

    ambil('login-error').classList.toggle('d-none', respon.ok);
    if (!respon.ok) {
        return;
    }

    await bukaAplikasi(await respon.json());
}

// dipakai saat login dan saat halaman dibuka ulang (session masih aktif)
async function bukaAplikasi(user) {
    role = user.role;
    // class role-user dipakai CSS untuk menyembunyikan menu admin
    document.body.classList.toggle('role-user', !isAdmin());

    ambil('role-label').textContent = isAdmin() ? 'Admin' : 'User';
    ambil('role-label').className = isAdmin() ? 'badge bg-primary' : 'badge bg-secondary';
    ambil('user-name').textContent = user.username;
    ambil('avatar').textContent = user.username[0].toUpperCase();

    ambil('page-login').classList.add('d-none');
    ambil('app').classList.remove('d-none');
    ambil('app').classList.add('d-flex');

    await muatKategori();
    await muatKegiatan();
    if (isAdmin()) {
        await muatAnggota();
    }
    await muatPeserta();
    tampilSemua();
    show('dashboard');
}

async function cekSesi() {
    const respon = await fetch('api/sesi.php');
    if (respon.ok) {
        await bukaAplikasi(await respon.json());
    }
}

async function logout() {
    await fetch('api/logout.php');
    location.reload();
}
    
// menampilkan satu halaman dan menyembunyikan yang lain
function show(halaman) {
    // user biasa tidak boleh membuka halaman admin
    const halamanAdmin = ['anggota', 'peserta', 'kategori', 'laporan'];
    if (!isAdmin() && halamanAdmin.includes(halaman)) {
        halaman = 'dashboard';
    }

    // data profil diambil dari server setiap halaman Profil dibuka
    if (halaman === 'profil') {
        muatProfil();
    }

    const semuaHalaman = document.querySelectorAll('.page-view');
    for (let i = 0; i < semuaHalaman.length; i++) {
        semuaHalaman[i].classList.toggle('d-none', semuaHalaman[i].id !== 'view-' + halaman);
    }

    // menu "Kegiatan" tetap menyala saat membuka form tambah/edit
    let menuAktif = halaman;
    if (halaman === 'form') {
        menuAktif = 'kegiatan';
    }
    const semuaMenu = document.querySelectorAll('.sidebar .nav-link');
    for (let i = 0; i < semuaMenu.length; i++) {
        semuaMenu[i].classList.toggle('active', semuaMenu[i].dataset.page === menuAktif);
    }
}

// klik menu di sidebar
document.querySelector('.sidebar').addEventListener('click', function (e) {
    // closest() supaya klik di logo / ikon juga terbaca
    const tujuan = e.target.closest('[data-page]');
    if (tujuan) {
        e.preventDefault();
        show(tujuan.dataset.page);

        // di layar sempit, menu menutup sendiri setelah dipilih
        const menu = ambil('menu-sidebar');
        if (menu.classList.contains('show')) {
            bootstrap.Collapse.getOrCreateInstance(menu).hide();
        }
    }
});

// dipanggil saat tekan Enter atau klik ikon kaca pembesar
function search(e) {
    e.preventDefault();
    show('kegiatan');
    renderKegiatan();
}

function pickDate(tanggal) {
    let html = '';
    for (let i = 0; i < db.dataKegiatan.length; i++) {
        const k = db.dataKegiatan[i];
        if (k.tanggal === tanggal) {
            html += '<li>' + aman(k.nama) + ' (' + k.jam + ') - ' + k.status + '</li>';
        }
    }

    if (html !== '') {
        ambil('cal-info').innerHTML = '<b>Agenda (' + tanggal + '):</b><ul class="text-start mb-0 mt-2">' + html + '</ul>';
    } else if (tanggal !== '') {
        ambil('cal-info').innerHTML = 'Tidak ada agenda pada tanggal ' + tanggal;
    } else {
        ambil('cal-info').innerHTML = 'Pilih tanggal untuk melihat agenda.';
    }
}


/* ---------- Kegiatan ---------- */

function renderKegiatan() {
    const cari = ambil('q').value.toLowerCase().trim();
    const filterPic = ambil('flt-pic').value.toLowerCase().trim();
    let html = '';

    for (let i = 0; i < db.dataKegiatan.length; i++) {
        const k = db.dataKegiatan[i];

        // cari berdasarkan nama atau lokasi
        const teksKegiatan = (k.nama + ' ' + k.lokasi).toLowerCase();
        if (!teksKegiatan.includes(cari)) {
            continue;
        }
        // filter berdasarkan PIC, no HP, atau sosmed
        const teksPic = (k.pic + ' ' + (k.picHp || '') + ' ' + (k.picSosmed || '')).toLowerCase();
        if (!teksPic.includes(filterPic)) {
            continue;
        }
        if (!cocokFilter('flt', k)) {
            continue;
        }

        // admin bisa ubah status langsung, user hanya melihat
        let status = buatBadge(k.status, WARNA_STATUS);
        if (isAdmin()) {
            status = buatDropdown(WARNA_STATUS, k.status, 'setStatus(' + k.id + ',this.value)');
        }

        const aksi = '<td class="text-nowrap admin-only"><a href="#" onclick="showForm(' + k.id + ');return false">Edit</a> | '
            + '<a href="#" class="text-danger" onclick="hapusKegiatan(' + k.id + ');return false">Hapus</a></td>';

        html += buatBaris([aman(k.nama), aman(k.kategori), k.tanggal, k.jam, tampilLokasi(k.lokasi), tampilPic(k), status], aksi);
    }
    isiTabel('t-kegiatan', html, 8);
}

function resetFilter() {
    ambil('q').value = '';
    ambil('flt-pic').value = '';
    ambil('flt-kategori').value = '';
    ambil('flt-status').value = '';
    ambil('flt-tanggal').value = '';
    renderKegiatan();
}

function setStatus(id, nilai) {
    kirimKegiatan({ aksi: 'status', id: id, status: nilai });
}

// kolom "kategori baru" hanya muncul kalau opsi tambah kategori dipilih
function toggleKategoriBaru() {
    const pilihBaru = (ambil('f-kategori').value === '__baru');
    ambil('f-kategoriBaru').classList.toggle('d-none', !pilihBaru);
    ambil('f-kategoriBaru').required = pilihBaru;
}

// kalau ada id = edit, kalau tidak ada = tambah baru
function showForm(id) {
    let k = cariKegiatan(id);
    if (k === null) {
        k = {};
    }

    if (k.id) {
        ambil('form-title').textContent = 'Edit Kegiatan';
    } else {
        ambil('form-title').textContent = 'Tambah Kegiatan';
    }

    ambil('f-id').value = k.id || '';
    ambil('f-nama').value = k.nama || '';
    ambil('f-tanggal').value = k.tanggal || '';
    ambil('f-jam').value = k.jam || '';
    ambil('f-lokasi').value = k.lokasi || '';
    ambil('f-pic').value = k.pic || '';
    ambil('f-picHp').value = k.picHp || '';
    ambil('f-picSosmed').value = k.picSosmed || '';
    ambil('f-deskripsi').value = k.deskripsi || '';
    ambil('f-kategori').value = k.kategori || ambilKategori()[0];
    ambil('f-status').value = k.status || 'Direncanakan';
    ambil('f-kategoriBaru').value = '';

    toggleKategoriBaru();
    show('form');
}

async function muatKegiatan() {
    const respon = await fetch('api/kegiatan.php');
    if (respon.ok) {
        db.dataKegiatan = await respon.json();
    }
}

async function kirimKegiatan(data) {
    const respon = await fetch('api/kegiatan.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    if (!respon.ok) {
        alert('Gagal menyimpan data kegiatan.');
        return false;
    }
    await muatKategori();
    await muatKegiatan();
    await muatPeserta();
    simpanData();
    return true;
}

async function saveKegiatan(e) {
    e.preventDefault();

    let kategori = ambil('f-kategori').value;
    if (kategori === '__baru') {
        kategori = ambil('f-kategoriBaru').value;
    }

    const berhasil = await kirimKegiatan({
        aksi: 'simpan',
        id: Number(ambil('f-id').value),
        nama: ambil('f-nama').value.trim(),
        kategori: kategori.trim(),
        tanggal: ambil('f-tanggal').value,
        jam: ambil('f-jam').value,
        lokasi: ambil('f-lokasi').value.trim(),
        pic: ambil('f-pic').value.trim(),
        picHp: ambil('f-picHp').value.trim(),
        picSosmed: ambil('f-picSosmed').value.trim(),
        status: ambil('f-status').value,
        deskripsi: ambil('f-deskripsi').value.trim()
    });

    if (berhasil) {
        show('kegiatan');
    }
}

function hapusKegiatan(id) {
    if (confirm('Hapus kegiatan ini beserta daftar pesertanya?')) {
        kirimKegiatan({ aksi: 'hapus', id: id });
    }
}

function lihatKategori(nomor) {
    show('kegiatan');
    ambil('flt-kategori').value = ambilKategori()[nomor];
    renderKegiatan();
}


/* ---------- Popup (dipakai Anggota dan Peserta) ---------- */

function bukaModal(judul, isiForm, fungsiSimpan) {
    ambil('m-title').textContent = judul;
    ambil('m-body').innerHTML = isiForm;
    ambil('m-form').onsubmit = function (e) {
        e.preventDefault();
        // kalau fungsiSimpan mengembalikan false berarti ada error, popup tetap terbuka
        if (fungsiSimpan() !== false) {
            modalForm.hide();
        }
    };
    modalForm.show();
}

function buatInput(id, label, nilai, tambahan) {
    return '<div class="mb-3"><label class="form-label small fw-semibold">' + label + '</label>'
        + '<input id="' + id + '" class="form-control" value="' + aman(nilai) + '" ' + tambahan + '></div>';
}

function buatSelect(id, label, isiOpsi) {
    return '<div class="mb-3"><label class="form-label small fw-semibold">' + label + '</label>'
        + '<select id="' + id + '" class="form-select">' + isiOpsi + '</select></div>';
}


/* ---------- Anggota ---------- */

async function muatAnggota() {
    if (!isAdmin()) {
        return;
    }
    const respon = await fetch('api/anggota.php');
    if (respon.ok) {
        db.anggota = await respon.json();
    }
}

async function kirimAnggota(data) {
    const respon = await fetch('api/anggota.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    if (respon.status === 409) {
        alert('NIM sudah terdaftar.');
        return false;
    }
    if (!respon.ok) {
        alert('Gagal menyimpan data anggota.');
        return false;
    }

    await muatPeserta();

    db.anggota = await respon.json();
    simpanData();
    return true;
}

// ada nimLama = edit, kosong = tambah baru
function formAnggota(nimLama) {
    let a = cariAnggota(nimLama);
    if (a === null) {
        a = {};
    }

    let judul = 'Tambah Anggota';
    if (nimLama) {
        judul = 'Edit Anggota';
    }

    const isiForm = buatInput('m-nim', 'NIM', a.nim, 'required pattern="\\d+" title="Hanya angka"')
        + buatInput('m-nama', 'Nama Anggota', a.nama, 'required')
        + buatSelect('m-jabatan', 'Jabatan', buatOpsi(DAFTAR_JABATAN, a.jabatan || 'Anggota'))
        + buatInput('m-hp', 'No. HP', a.noHp, '');

    bukaModal(judul, isiForm, function () {
        const baru = {
            aksi: 'simpan',
            nimLama: nimLama || '',
            nim: ambil('m-nim').value.trim(),
            nama: ambil('m-nama').value.trim(),
            jabatan: ambil('m-jabatan').value,
            noHp: ambil('m-hp').value.trim()
        };

        // NIM tidak boleh kembar
        if (baru.nim !== nimLama && cariAnggota(baru.nim) !== null) {
            alert('NIM sudah terdaftar.');
            return false;
        }

        kirimAnggota(baru);
    });
}

function hapusAnggota(nim) {
    if (confirm('Hapus anggota ini beserta data kepesertaannya?')) {
        kirimAnggota({ aksi: 'hapus', nim: nim });
    }
}

/* ---------- Peserta dan kehadiran ---------- */

// id kegiatan yang sedang dipilih di dropdown
function idKegiatanDipilih() {
    return Number(ambil('p-kegiatan').value);
}

function renderPeserta() {
    // simpan pilihan sekarang supaya dropdown tidak reset
    const sekarang = ambil('p-kegiatan').value;
    let opsi = '';
    for (let i = 0; i < db.dataKegiatan.length; i++) {
        const k = db.dataKegiatan[i];
        if (String(k.id) === sekarang) {
            opsi += '<option value="' + k.id + '" selected>' + aman(k.nama) + '</option>';
        } else {
            opsi += '<option value="' + k.id + '">' + aman(k.nama) + '</option>';
        }
    }
    ambil('p-kegiatan').innerHTML = opsi;

    let html = '';
    for (let i = 0; i < db.peserta.length; i++) {
        const p = db.peserta[i];
        if (p.kegiatanId !== idKegiatanDipilih()) {
            continue;
        }
        // nama, jabatan, dan no HP diambil dari data anggota lewat NIM
        let a = cariAnggota(p.nim);
        if (a === null) {
            a = {};
        }
        const dropdown = buatDropdown(WARNA_HADIR, p.kehadiran, "setHadir('" + p.nim + "',this.value)");
        const aksi = '<td><a href="#" class="text-danger" onclick="hapusPeserta(\'' + p.nim + '\');return false">Hapus</a></td>';
        html += buatBaris([p.nim, aman(a.nama), aman(a.jabatan), aman(a.noHp) || '-', dropdown], aksi);
    }
    isiTabel('t-peserta', html, 6);
}
async function muatPeserta() {
    const respon = await fetch('api/peserta.php');
    if (respon.ok) {
        db.peserta = await respon.json();
    }
}

async function kirimPeserta(data) {
    const respon = await fetch('api/peserta.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify(data)
    });
    if (!respon.ok) {
        alert('Gagal menyimpan data peserta.');
        return false;
    }
    db.peserta = await respon.json();
    simpanData();
    return true;
}

function setHadir(nim, nilai) {
    kirimPeserta({ aksi: 'hadir', kegiatanId: idKegiatanDipilih(), nim: nim, kehadiran: nilai });
}

function hapusPeserta(nim) {
    kirimPeserta({ aksi: 'hapus', kegiatanId: idKegiatanDipilih(), nim: nim });
}

function formPeserta() {
    // tampilkan hanya anggota yang belum jadi peserta di kegiatan ini
    let opsi = '';
    let jumlahSisa = 0;
    for (let i = 0; i < db.anggota.length; i++) {
        const a = db.anggota[i];
        let sudahTerdaftar = false;
        for (let j = 0; j < db.peserta.length; j++) {
            if (db.peserta[j].kegiatanId === idKegiatanDipilih() && db.peserta[j].nim === a.nim) {
                sudahTerdaftar = true;
            }
        }
        if (!sudahTerdaftar) {
            opsi += '<option value="' + a.nim + '">' + a.nim + ' - ' + aman(a.nama) + ' (' + aman(a.jabatan) + ')</option>';
            jumlahSisa++;
        }
    }

    if (!idKegiatanDipilih() || jumlahSisa === 0) {
        alert('Pilih kegiatan dan pastikan masih ada anggota yang belum terdaftar (tambah anggota di menu Anggota).');
        return;
    }

    const isiForm = buatSelect('m-nim', 'Pilih Anggota', opsi)
        + buatSelect('m-hadir', 'Kehadiran', buatOpsi(Object.keys(WARNA_HADIR), 'Belum'));

    bukaModal('Tambah Peserta', isiForm, function () {
        kirimPeserta({
            aksi: 'tambah',
            kegiatanId: idKegiatanDipilih(),
            nim: ambil('m-nim').value,
            kehadiran: ambil('m-hadir').value
        });
    });
}
/* ---------- Laporan dan export ---------- */

// kegiatan yang lolos filter di halaman laporan
function dataLaporan() {
    const hasil = [];
    for (let i = 0; i < db.dataKegiatan.length; i++) {
        if (cocokFilter('lap', db.dataKegiatan[i])) {
            hasil.push(db.dataKegiatan[i]);
        }
    }
    return hasil;
}

function renderLaporan() {
    const data = dataLaporan();
    let html = '';
    for (let i = 0; i < data.length; i++) {
        const k = data[i];
        html += buatBaris([aman(k.nama), k.tanggal, tampilLokasi(k.lokasi), aman(k.kategori), buatBadge(k.status, WARNA_STATUS), aman(k.pic)]);
    }
    isiTabel('t-laporan', html, 6);
}

// data untuk export (sudah diberi nomor urut)
function barisExport() {
    const data = dataLaporan();
    const hasil = [];
    for (let i = 0; i < data.length; i++) {
        const k = data[i];
        hasil.push([i + 1, k.nama, k.tanggal, k.lokasi, k.kategori, k.status, k.pic]);
    }
    return hasil;
}

function exportExcel() {
    const baris = barisExport();
    if (baris.length === 0) {
        alert('Tidak ada data untuk diekspor.');
        return;
    }
    const buku = XLSX.utils.book_new();
    const sheet = XLSX.utils.aoa_to_sheet([JUDUL_LAPORAN].concat(baris));
    XLSX.utils.book_append_sheet(buku, sheet, 'Laporan Kegiatan');
    XLSX.writeFile(buku, 'Laporan_Kegiatan_Jadwalin.xlsx');
}

function exportPDF() {
    const baris = barisExport();
    if (baris.length === 0) {
        alert('Tidak ada data untuk diekspor.');
        return;
    }
    const doc = new window.jspdf.jsPDF({ orientation: 'landscape' });
    doc.text('Laporan Kegiatan - Jadwalin', 14, 15);
    doc.autoTable({
        startY: 22,
        head: [JUDUL_LAPORAN],
        body: baris,
        headStyles: { fillColor: [43, 76, 126] },
        styles: { fontSize: 9 }
    });
    doc.save('Laporan_Kegiatan_Jadwalin.pdf');
}


/* ---------- Dijalankan saat halaman dibuka ---------- */

modalForm = new bootstrap.Modal(ambil('modal'));

// buang sisa data lama di browser (sekarang data ada di database)
localStorage.removeItem('jadwalin-db-v3');

// jaga-jaga kalau data belum lengkap
if (!db.dataKegiatan) db.dataKegiatan = [];
if (!db.anggota) db.anggota = [];
if (!db.peserta) db.peserta = [];
if (!db.kategori) db.kategori = ['Lomba', 'Workshop', 'Pengaderan', 'Event Besar', 'PKKMB'];

// tema sudah dipasang di <head>, di sini tinggal mengatur ikon tombolnya
setTema(document.documentElement.getAttribute('data-bs-theme'));
tampilSemua();
cekSesi();