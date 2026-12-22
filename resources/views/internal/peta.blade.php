<div x-data="petaKerja({{ Js::from($titik ?? null) }})">
<div class="peta-kerja">
    <div class="kanvas" x-ref="kanvas" aria-label="{{ isset($titik) ? 'Peta titik laporan' : 'Peta wilayah pemantauan' }}" role="region"></div>
    <div class="pesan-peta" x-show="memuat || gagal" role="status">
        <span x-text="memuat ? 'Memuat peta…' : 'Batas desa gagal dimuat.'"></span>
        <button type="button" x-show="gagal" class="teks" @click="muat()">Coba lagi</button>
    </div>
    <div class="kaki-peta" x-show="(!gagal && !memuat) || jalanAktif">
        <span x-show="!jalanAktif" x-text="info"></span>
        <a class="teks" href="https://www.openstreetmap.org/copyright" target="_blank" rel="noreferrer" x-cloak x-show="jalanAktif">© OpenStreetMap contributors</a>
    </div>
</div>
@if(isset($titik))
    <details class="lapisan-kerja">
        <summary>Lapisan peta</summary>
        <small>Batas desa dari Lapak GIS 2024. Peta jalan meminta ubin area ini dari OpenStreetMap.</small>
        <div class="deret">
            <button type="button" class="tombol" @click="petaJalan()" :aria-pressed="jalanAktif" x-text="jalanAktif ? 'Sembunyikan jalan' : 'Peta jalan'"></button>
            <button type="button" class="tombol" @click="zonaWisata()" :aria-pressed="wisataAktif" x-text="wisataAktif ? 'Sembunyikan wisata' : 'Zona wisata'"></button>
        </div>
        <p x-show="gagalJalan && jalanAktif" role="status">Peta jalan belum lengkap.</p>
        <p x-text="statusWisata" role="status"></p>
    </details>
@endif
</div>
