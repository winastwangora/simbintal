// REG-08: simpan draf otomatis (debounce 2 detik) dan salinan localStorage bila koneksi terputus;
// disinkronkan saat kembali daring. Tanpa JavaScript, tombol simpan di <noscript> tidak dipakai (lihat server).
export function pasangDraf(form) {
    if (form.dataset.boleh !== '1') return;

    const status = form.querySelector('[data-draf-status]');
    const kunci = form.dataset.kunci;
    const token = form.querySelector('input[name=_token]').value;
    let waktu = null;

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

    const kirim = async (data) => {
        try {
            const res = await fetch(form.action, {
                method: 'PUT',
                headers: { 'Content-Type': 'application/json', Accept: 'application/json', 'X-CSRF-TOKEN': token },
                body: JSON.stringify(data),
                credentials: 'same-origin',
            });
            if (res.status === 422) {
                status.textContent = 'Ada isian yang formatnya belum benar. Periksa kembali.';
                return;
            }
            if (!res.ok) throw new Error(String(res.status));
            const json = await res.json();
            status.textContent = `Tersimpan ${json.tersimpan_pada}.`;
            try { localStorage.removeItem(kunci); } catch { /* abaikan */ }
        } catch {
            simpanLokal(data);
            status.textContent = 'Tidak ada koneksi. Perubahan disimpan di perangkat ini dan dikirim saat daring.';
        }
    };

    form.addEventListener('input', () => {
        status.textContent = 'Menyimpan…';
        clearTimeout(waktu);
        waktu = setTimeout(() => kirim(ambil()), 2000);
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
            ['rekening_bjb', 'npwp'].forEach((k) => { const el = form.querySelector(`[name="${k}"]`); if (el && lokal.data[k] !== undefined) el.value = lokal.data[k]; });
            kirim(lokal.data);
        }
    } catch { /* abaikan */ }
}
