<div x-data="petaKerja({{ Js::from($titik ?? null) }}, {{ Js::from($acuan ?? true) }})">
<div class="peta-kerja">
    <div class="kanvas" x-ref="kanvas" aria-label="{{ isset($titik) ? 'Peta titik laporan' : 'Peta wilayah pemantauan' }}" role="region"></div>
    <div class="pesan-peta" x-show="memuat || gagal" role="status">
        <span x-text="memuat ? 'Memuat peta…' : 'Batas desa gagal dimuat.'"></span>
        <button type="button" x-show="gagal" class="teks" @click="muat()">Coba lagi</button>
    </div>
    <div class="kaki-peta" x-show="(!gagal && !memuat) || jalanAktif">
        <span x-show="!jalanAktif" x-text="info"></span>
    </div>
</div>
@if(isset($titik) && !($acuan ?? true))
    <details class="lapisan-kerja">
        <summary>Lapisan peta</summary>
        <div class="deret">
            <button type="button" class="tombol" @click="zonaWisata()" :aria-pressed="wisataAktif" x-text="wisataAktif ? 'Sembunyikan wisata' : 'Zona wisata'"></button>
        </div>
        <p x-show="gagalJalan && jalanAktif" role="status">Peta jalan belum lengkap.</p>
        <p x-text="statusWisata" role="status"></p>
    </details>
@endif
</div>
