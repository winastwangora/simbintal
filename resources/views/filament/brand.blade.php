{{-- Merek panel admin: lambang Kabupaten Tangerang + nama aplikasi (warna menyesuaikan mode gelap). --}}
<style>
    .merek-simbintal{display:inline-flex;align-items:center;gap:.6rem}
    .merek-simbintal img{height:2.5rem;width:auto}
    .merek-simbintal .nama{font-family:'Plus Jakarta Sans Variable','Inter Variable',sans-serif;font-weight:800;font-size:1.05rem;color:#103f18;line-height:1.1}
    .merek-simbintal .sub{font-size:.72rem;color:#4b5a50;line-height:1.1}
    .dark .merek-simbintal .nama{color:#ffffff}
    .dark .merek-simbintal .sub{color:#d6f5dc}
</style>
<span class="merek-simbintal">
    <img src="{{ asset('images/logo-kab-tangerang.webp') }}" alt="" width="34" height="40">
    <span style="display:flex;flex-direction:column">
        <span class="nama">SIMBINTAL</span>
        <span class="sub">Bagian Kesra Kab. Tangerang</span>
    </span>
</span>
