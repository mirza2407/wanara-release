<div class="locate-result" x-ref="hasilLokasi" x-show="lokasiPengguna && (!desaTerpilih || desaTerpilih.kode === desaPengguna?.kode)" x-cloak role="status" aria-live="polite">
            <template x-if="hasilLokasi">
                <div class="locate-result-body is-none" style="overflow-wrap:anywhere">
                    <template x-if="!desaTerpilih"><div class="pilih-manual">
                        <h2 x-text="tujuan?.nama || (jenisLokasi === 'gps' ? 'Perkiraan lokasimu' : 'Tujuan pilihanmu')"></h2>
                        <strong x-text="alasanPosisi"></strong>
                        <template x-for="d in kandidat" :key="d.kode">
                            <button class="tautan" @click="pilihDesa(d.kode)" x-text="[d.nama,d.kecamatan,d.kabupaten].join(', ')"></button>
                        </template>
                        <button class="tautan" @click="bukaDaftar()">Cari desa tujuan</button>
                    </div></template>
                    <strong x-show="jenisLokasi === 'manual' || luarWilayah" x-text="(jenisLokasi === 'gps' ? 'GPS' : jenisLokasi === 'poi' ? 'Titik wisata' : 'Titik manual') + ' · ' + hasilLokasi.pesan"></strong>
                    <p x-show="jenisLokasi !== 'poi'" x-text="hasilLokasi.akurasi.meter == null ? 'Akurasi GPS tidak diketahui' : 'Akurasi GPS ±' + Math.ceil(hasilLokasi.akurasi.meter) + ' m'"></p>
                    <p x-text="'Zona wisata · ' + infoWisata"></p>
                    <details class="poi-summary"><summary>Objek Wisata Terdekat</summary>
                        <template x-if="hasilLokasi.poi_terdekat">
                            <div>
                                <p x-text="hasilLokasi.poi_terdekat.nama + ' · sekitar ' + hasilLokasi.poi_terdekat.jarak_meter.toLocaleString('id-ID') + ' m garis lurus'"></p>
                                <p x-text="hasilLokasi.poi_terdekat.label + ' · ' + hasilLokasi.poi_terdekat.sumber + ' · ' + hasilLokasi.poi_terdekat.id_sumber"></p>
                                <p x-text="hasilLokasi.poi_terdekat.rentang_meter ? 'Perkiraan sesuai akurasi GPS · ' + hasilLokasi.poi_terdekat.rentang_meter.join('–') + ' m' : ''"></p>
                                <p>Jarak perjalanan dapat berbeda. Kedekatan dengan titik wisata tidak menentukan batas kawasan atau keamanan jalur.</p>
                            </div>
                        </template>
                        <p x-text="hasilLokasi.kedekatan_poi?.pesan ?? 'Informasi POI belum tersedia.'"></p>
                    </details>
                    <details class="rinci" x-show="desaPengguna || luarWilayah" :open="luarWilayah"><summary>Rincian lokasi</summary>
                    <p x-text="'Kerawanan historis · ' + hasilLokasi.kerawanan_historis.kategori + ' · ' + (hasilLokasi.kerawanan_historis.tanggal_referensi || 'periode tidak tersedia')"></p>
                    <p x-text="'Risiko dinamis · ' + (hasilLokasi.risiko_dinamis.tersedia ? 'Lihat sumber' : 'Data Tidak Tersedia') + ' · ' + (hasilLokasi.risiko_dinamis.sumber || 'cuaca belum memadai')"></p>
                    <p x-text="'Cuaca tersimpan · ' + formatWaktu(hasilLokasi.risiko_dinamis.cuaca_diperbarui_pada)"></p>
                    <p x-show="hasilLokasi.risiko_dinamis.tersedia" x-text="'CDD / FDI · ' + formatWaktu(hasilLokasi.risiko_dinamis.dihitung_pada)"></p>
                    </details>
                    <p x-show="tujuan && !desaTerpilih">Titik wisata tidak mewakili seluruh kawasan atau jalur perjalanan.</p>
                </div>
            </template>
            <template x-if="!desaPengguna && luarWilayah"><div class="locate-result-body is-none">
                <strong>Di luar cakupan desa</strong>
                <p class="locate-advice-title">Kerawanan di sini belum dapat dinilai.</p>
                <ul class="locate-advice">
                    <template x-for="langkah in panduan(null).langkah" :key="langkah"><li x-text="langkah"></li></template>
                </ul>
                <div class="locate-actions"><a href="{{ route('lapor.index') }}" class="primary-button">Lapor asap</a><a href="tel:112" class="outline-button">Darurat 112</a></div>
            </div></template>
        </div>
