// REG-08: simpan draf otomatis (debounce 2 detik) dan salinan localStorage bila koneksi terputus;
// disinkronkan saat kembali daring. Tanpa JavaScript, tombol simpan di <noscript> tidak dipakai (lihat server).
// Isian yang formatnya belum benar tetap tersimpan; peringatannya tampil di bawah isian. Draf yang belum terkirim
// dikirim dulu sebelum formulir lain di halaman (berkas, pernyataan, kirim) dikirim (feedback QA No. 3).
export function pasangDraf(form) {
    if (form.dataset.boleh !== '1') return;

    const status = form.querySelector('[data-draf-status]');
    const kunci = form.dataset.kunci;
    const token = form.querySelector('input[name=_token]').value;
    let waktu = null;
    let berjalan = null;

    const ambil = () => {
        const hasil = { data_program: {} };
        form.querySelectorAll('input[name], textarea[name]').forEach((el) => {
            if (el.name === '_token') return;
            const m = el.name.match(/^data_program\[(.+)\]$/);
            if (m) hasil.data_program[m[1]] = el.value;
            else hasil[el.name] = el.value;
        });
        return hasil;
    };

    const simpanLokal = (data) => {
        try { localStorage.setItem(kunci, JSON.stringify({ data, belumSinkron: true })); } catch { /* penyimpanan dimatikan */ }
    };

    const tandai = (peringatan) => {
        form.querySelectorAll('input[name], textarea[name]').forEach((el) => {
            if (el.name === '_token' || !el.id) return;
            const pesan = peringatan[el.name.replace(/\[(.+?)\]/g, '.$1')];
            const idGalat = `${el.id}-galat`;
            const lain = (el.getAttribute('aria-describedby') ?? '').split(' ').filter((x) => x && x !== idGalat);
            let p = document.getElementById(idGalat);

            if (pesan) {
                if (!p) {
                    p = document.createElement('p');
                    p.id = idGalat;
                    p.className = 'galat-isian';
                    el.parentElement.appendChild(p);
                }
                const sr = document.createElement('span');
                sr.className = 'sr-only';
                sr.textContent = 'Galat: ';
                p.replaceChildren(sr, document.createTextNode(pesan));
                el.setAttribute('aria-invalid', 'true');
                el.setAttribute('aria-describedby', [...lain, idGalat].join(' '));
            } else {
                p?.remove();
                el.removeAttribute('aria-invalid');
                if (lain.length) el.setAttribute('aria-describedby', lain.join(' '));
                else el.removeAttribute('aria-describedby');
            }
        });
    };

    const kirimSekarang = async (data) => {
        try {
            const res = await fetch(form.action, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(data),
                credentials: 'same-origin',
            });
            if (res.status === 422) {
                simpanLokal(data);
                status.textContent = 'Ada isian yang tidak dapat disimpan. Periksa kembali.';
                return;
            }
            if (!res.ok) throw new Error(String(res.status));
            const json = await res.json();
            const peringatan = json.peringatan ?? {};
            tandai(peringatan);
            status.textContent = Object.keys(peringatan).length
                ? `Tersimpan ${json.tersimpan_pada}. Ada isian yang formatnya belum benar; perbaiki sebelum mengirim.`
                : `Tersimpan ${json.tersimpan_pada}.`;
            try { localStorage.removeItem(kunci); } catch { /* abaikan */ }
        } catch {
            simpanLokal(data);
            status.textContent = 'Tidak ada koneksi. Perubahan disimpan di perangkat ini dan dikirim saat daring.';
        }
    };

    const kirim = (data) => {
        berjalan = kirimSekarang(data).finally(() => { berjalan = null; });
        return berjalan;
    };

    const segera = async () => {
        if (waktu) {
            clearTimeout(waktu);
            waktu = null;
            await kirim(ambil());
        } else if (berjalan) {
            await berjalan;
        }
    };

    form.addEventListener('input', () => {
        status.textContent = 'Menyimpan…';
        clearTimeout(waktu);
        waktu = setTimeout(() => { waktu = null; kirim(ambil()); }, 2000);
    });

    // Enter di isian tidak mengirim formulir biasa (rute draf hanya menerima PUT dari skrip).
    form.addEventListener('submit', (e) => {
        e.preventDefault();
        clearTimeout(waktu);
        waktu = null;
        kirim(ambil());
    });

    document.addEventListener('submit', async (e) => {
        const lain = e.target;
        if (lain === form || lain.dataset.drafSiap === '1' || (!waktu && !berjalan)) return;
        e.preventDefault();
        e.stopImmediatePropagation();
        await segera();
        lain.dataset.drafSiap = '1';
        e.submitter && e.submitter.form === lain ? lain.requestSubmit(e.submitter) : lain.requestSubmit();
    }, true);

    window.addEventListener('pagehide', () => {
        if (!waktu) return;
        clearTimeout(waktu);
        waktu = null;
        const data = ambil();
        simpanLokal(data);
        fetch(form.action, {
            method: 'PUT',
            headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
            body: JSON.stringify(data),
            credentials: 'same-origin',
            keepalive: true,
        }).catch(() => {});
    });

    window.addEventListener('online', () => {
        try {
            const lokal = JSON.parse(localStorage.getItem(kunci) ?? 'null');
            if (lokal?.belumSinkron) kirim(lokal.data);
        } catch { /* abaikan */ }
    });

    // Pulihkan salinan lokal yang belum sempat terkirim (tab tertutup saat luring).
    try {
        const lokal = JSON.parse(localStorage.getItem(kunci) ?? 'null');
        if (lokal?.belumSinkron) {
            Object.entries(lokal.data.data_program ?? {}).forEach(([k, v]) => { const el = form.querySelector(`[name="data_program[${k}]"]`); if (el) el.value = v; });
            ['kk', 'rekening_bjb', 'npwp'].forEach((k) => { const el = form.querySelector(`[name="${k}"]`); if (el && lokal.data[k] !== undefined) el.value = lokal.data[k]; });
            kirim(lokal.data);
        }
    } catch { /* abaikan */ }
}
