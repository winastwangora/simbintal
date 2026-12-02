// Ilustrasi hero interaktif: linimasa status usulan (contoh), pilihan program, putar/jeda, dan
// kemiringan halus mengikuti penunjuk. Menghormati prefers-reduced-motion (tidak ada putar otomatis
// dan kemiringan). Pengumuman pembaca layar hanya untuk perubahan yang dipicu pengguna.
export function pasangHero(akar) {
    const data = JSON.parse(akar.querySelector('[data-hero-data]').textContent);
    const tombolTahap = [...akar.querySelectorAll('[data-tahap-tombol]')];
    const tombolProgram = [...akar.querySelectorAll('[data-program-pilih]')];
    const kartuProgram = [...akar.querySelectorAll('[data-program-kartu]')];
    const putar = akar.querySelector('[data-hero-putar]');
    const putarLabel = akar.querySelector('[data-hero-putar-label]');
    const umumkan = akar.querySelector('[data-hero-umumkan]');
    const keterangan = akar.querySelector('[data-tahap-keterangan]');
    const bilah = akar.querySelector('[data-tahap-bilah]');
    const nomor = akar.querySelector('[data-tahap-nomor]');
    const notif = akar.querySelector('[data-tahap-notif]');
    const ponsel = akar.querySelector('[data-hero-ponsel]');
    const total = data.tahap.length;
    const gerakDikurangi = window.matchMedia('(prefers-reduced-motion: reduce)');

    let aktif = Number(akar.dataset.tahap) || 0;
    let pewaktu = null;

    const ganti = (el, teks) => {
        el.textContent = teks;
        el.classList.remove('hero-ganti');
        void el.offsetWidth; // mulai ulang animasi
        el.classList.add('hero-ganti');
    };

    const tampilkan = (i, dariPengguna = false) => {
        aktif = (i + total) % total;
        akar.dataset.tahap = String(aktif);

        tombolTahap.forEach((t, n) => {
            const keadaan = n < aktif ? 'selesai' : n === aktif ? 'aktif' : 'menunggu';
            t.dataset.keadaan = keadaan;
            n === aktif ? t.setAttribute('aria-current', 'step') : t.removeAttribute('aria-current');
            t.querySelector('.hero-tahap-sr').textContent =
                keadaan === 'selesai' ? '(selesai)' : keadaan === 'aktif' ? '(sedang berlangsung)' : '(belum)';
        });

        const t = data.tahap[aktif];
        ganti(keterangan, t.keterangan);
        ganti(notif, t.judul);
        nomor.textContent = String(aktif + 1);
        bilah.style.width = `${((aktif + 1) / total) * 100}%`;

        if (dariPengguna) {
            umumkan.textContent = `Tahap ${aktif + 1} dari ${total}: ${t.judul}. ${t.keterangan}`;
        }
    };

    const berhenti = () => {
        clearInterval(pewaktu);
        pewaktu = null;
        putar.setAttribute('aria-pressed', 'true');
        putarLabel.textContent = 'Putar animasi';
    };

    const mulai = () => {
        if (gerakDikurangi.matches) return berhenti();
        clearInterval(pewaktu);
        pewaktu = setInterval(() => tampilkan(aktif + 1), 3200);
        putar.setAttribute('aria-pressed', 'false');
        putarLabel.textContent = 'Jeda animasi';
    };

    tombolTahap.forEach((t, n) => t.addEventListener('click', () => {
        berhenti();
        tampilkan(n, true);
    }));

    tombolProgram.forEach((t) => t.addEventListener('click', () => {
        const pilih = t.dataset.programPilih;
        akar.dataset.program = pilih;
        tombolProgram.forEach((b) => b.setAttribute('aria-pressed', String(b === t)));
        kartuProgram.forEach((k) => {
            k.hidden = k.dataset.programKartu !== pilih;
            if (!k.hidden) k.classList.add('hero-ganti');
        });
        umumkan.textContent = `Contoh program ${t.textContent.trim()} ditampilkan.`;
    }));

    putar.hidden = false;
    putar.addEventListener('click', () => (pewaktu ? berhenti() : mulai()));

    // Jangan bergerak saat pengguna sedang berinteraksi dengan ilustrasi.
    akar.addEventListener('focusin', () => pewaktu && berhenti());

    // Berhenti saat tidak terlihat (hemat baterai) dan saat preferensi gerak berubah.
    if ('IntersectionObserver' in window) {
        new IntersectionObserver(([e]) => {
            if (!e.isIntersecting && pewaktu) clearInterval(pewaktu), (pewaktu = 'tertunda');
            else if (e.isIntersecting && pewaktu === 'tertunda') mulai();
        }).observe(akar);
    }

    gerakDikurangi.addEventListener('change', () => (gerakDikurangi.matches ? berhenti() : null));

    // Kemiringan halus mengikuti penunjuk (hanya mouse, hanya bila gerak tidak dikurangi).
    const penunjukHalus = window.matchMedia('(pointer: fine)');
    akar.addEventListener('pointermove', (e) => {
        if (!penunjukHalus.matches || gerakDikurangi.matches) return;
        const r = akar.getBoundingClientRect();
        const x = (e.clientX - r.left) / r.width - 0.5;
        const y = (e.clientY - r.top) / r.height - 0.5;
        ponsel.style.setProperty('--miring-y', `${(x * 10).toFixed(2)}deg`);
        ponsel.style.setProperty('--miring-x', `${(-y * 8).toFixed(2)}deg`);
    });
    akar.addEventListener('pointerleave', () => {
        ponsel.style.setProperty('--miring-y', '0deg');
        ponsel.style.setProperty('--miring-x', '0deg');
    });

    tampilkan(aktif);
    mulai();
}
