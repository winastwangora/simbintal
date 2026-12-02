// US-6.2: kompresi foto di klien (sisi terpanjang 1.600 px, JPEG 0,8) sebelum diunggah, agar foto ponsel
// beberapa MB tidak ditolak batas unggah server. Tanpa JavaScript atau bila gagal, berkas asli tetap terkirim
// dan server yang memeriksa.
export function pasangKtp(form) {
    const input = form.querySelector('input[type=file]');
    const status = form.querySelector('[data-ktp-status]');
    if (!input || !('DataTransfer' in window)) return;

    input.addEventListener('change', async () => {
        const berkas = input.files?.[0];
        if (!berkas || !berkas.type.startsWith('image/')) return;
        status.textContent = 'Memperkecil gambar…';

        try {
            const bitmap = await createImageBitmap(berkas, { imageOrientation: 'from-image' });
            const skala = Math.min(1, 1600 / Math.max(bitmap.width, bitmap.height));
            const kanvas = document.createElement('canvas');
            kanvas.width = Math.round(bitmap.width * skala);
            kanvas.height = Math.round(bitmap.height * skala);
            kanvas.getContext('2d').drawImage(bitmap, 0, 0, kanvas.width, kanvas.height);

            const blob = await new Promise((ok) => kanvas.toBlob(ok, 'image/jpeg', 0.8));
            if (!blob || blob.size >= berkas.size) {
                status.textContent = `${(berkas.size / 1024).toFixed(0)} KB`;
                return;
            }

            const baru = new File([blob], berkas.name.replace(/\.\w+$/, '') + '.jpg', { type: 'image/jpeg' });
            const daftar = new DataTransfer();
            daftar.items.add(baru);
            input.files = daftar.files;
            status.textContent = `Gambar diperkecil: ${(berkas.size / 1024).toFixed(0)} KB menjadi ${(blob.size / 1024).toFixed(0)} KB.`;
        } catch {
            status.textContent = '';
        }
    });
}
