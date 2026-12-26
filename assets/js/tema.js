// mengatur tema terang / gelap, pilihannya disimpan di browser
function setTema(tema) {
    document.documentElement.setAttribute('data-bs-theme', tema);
    localStorage.setItem('tema', tema);

    var ikon = '<i class="bi bi-moon-stars-fill"></i>';
    if (tema === 'dark') {
        ikon = '<i class="bi bi-sun-fill"></i>';
    }

    var tombol = document.querySelectorAll('.tombol-tema');
    for (var i = 0; i < tombol.length; i++) {
        tombol[i].innerHTML = ikon;
    }
}

function ubahTema() {
    var sekarang = document.documentElement.getAttribute('data-bs-theme');
    if (sekarang === 'dark') {
        setTema('light');
    } else {
        setTema('dark');
    }
}

setTema(document.documentElement.getAttribute('data-bs-theme'));
