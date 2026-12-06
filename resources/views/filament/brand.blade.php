{{-- Merek panel admin: logo Kabupaten Tangerang Gemilang + nama aplikasi (warna menyesuaikan mode gelap). --}}
<style>
    .merek-simbintal{display:inline-flex;align-items:center;gap:.6rem}
    .merek-simbintal img{height:2.5rem;width:auto}
    .merek-simbintal .nama{font-family:'Poppins','Inter Variable',sans-serif;font-weight:800;font-size:1.05rem;color:#4f113d;line-height:1.1}
    .merek-simbintal .sub{font-size:.72rem;color:#5a4b5c;line-height:1.1}
    .dark .merek-simbintal .nama{color:#ffffff}
    .dark .merek-simbintal .sub{color:#f3e5f5}
</style>
<span class="merek-simbintal">
    <img src="{{ asset('images/logo-tangerang-gemilang.png') }}" alt="" width="360" height="182">
    <span style="display:flex;flex-direction:column">
        <span class="nama">SIMBINTAL</span>
        <span class="sub">Bagian Kesra Kab. Tangerang</span>
    </span>
</span>
