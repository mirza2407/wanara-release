@php
    $sasaran = $t->nomor_tiket.' · '.$t->label_lokasi;
    $dasar = 'Laporan latihan · '.$temuan.' · '.$waktu.' WIB · '.str_replace('_',' ',$t->status_tiket);
    $awal = in_array($t->status_tiket, \App\Services\AntreanLaporan::PERLU, true);
@endphp
@unless(session('mode_demo'))
    @if($awal && !$t->hasil_verifikasi)
        <form method="POST" action="{{ route('petugas.menuju-lokasi', $t->nomor_tiket) }}" data-sasaran="{{ $sasaran }}" data-dasar="{{ $dasar }}">
            @csrf
            <input type="hidden" name="status_asal" value="{{ $t->status_tiket }}">
            <button disabled :disabled="false" class="tombol utama penuh" data-akibat="Status berubah menjadi Menuju lokasi. Hasil pemeriksaan tetap kosong."><x-ikon nama="pin"/>Menuju lokasi</button>
        </form>
    @endif
    @if(($awal || $t->status_tiket === 'menuju_lokasi') && !$t->hasil_verifikasi)
        <details class="buka-kerja" @if(!$awal || $errors->any()) open @endif>
            <summary>Verifikasi lapangan</summary>
            <form method="POST" action="{{ route('petugas.verifikasi',$t->nomor_tiket) }}" enctype="multipart/form-data" class="susun"
                data-sasaran="{{ $sasaran }}" data-dasar="{{ $dasar }}. Pilih hasil untuk skenario latihan." x-data="{ hasil: {{ Js::from(old('hasil_verifikasi', '')) }} }">
                @csrf
                <input type="hidden" name="status_asal" value="{{ $t->status_tiket }}">
                <label>Hasil pemeriksaan
                    <select required name="hasil_verifikasi" x-model="hasil">
                        <option value="">Pilih hasil</option>
                        <option value="api_nyata">Api dalam latihan</option>
                        <option value="bukan_api">Bukan api</option>
                        <option value="ganda">Laporan ganda</option>
                    </select>
                </label>
                <label x-show="hasil === 'ganda'" x-cloak>Tiket induk
                    <select name="tiket_induk_id" :required="hasil === 'ganda'" :disabled="hasil !== 'ganda'">
                        <option value="">Pilih tiket aktif</option>
                        @foreach($tiketLainAktif as $induk)
                            <option value="{{ $induk->id }}" @selected((string) old('tiket_induk_id') === (string) $induk->id)>{{ $induk->nomor_tiket }} · {{ $induk->label_lokasi }} · {{ str_replace('_',' ',$induk->jenis_temuan) }}</option>
                        @endforeach
                    </select>
                    @if($tiketLainAktif->isEmpty()) <small>Belum ada tiket induk aktif.</small> @endif
                </label>
                <label>Catatan petugas (opsional)<textarea name="catatan" rows="2" maxlength="500">{{ old('catatan') }}</textarea></label>
                @if($errors->any())<p role="alert">Jika memakai foto, pilih kembali sebelum meninjau hasil.</p>@endif
                <label>Foto pemeriksaan (opsional)
                    @include('internal.berkas',['nama'=>'foto_verifikasi','tipe'=>'.jpg,.jpeg,.png,.webp','label'=>'Foto pemeriksaan'])
                    <small>JPG, PNG atau WebP hingga 5 MB. HEIC belum didukung. Hindari data pribadi.</small>
                </label>
                <button disabled :disabled="false" class="tombol utama" :data-akibat="{
                    api_nyata: 'Api dalam latihan akan tercatat sebagai hasil verifikasi. Tidak ada peringatan resmi atau pengiriman eksternal.',
                    bukan_api: 'Tiket ditutup sebagai bukan api. Tidak ada siaran.',
                    ganda: 'Tiket ini ditutup dan dihubungkan dengan tiket induk yang dipilih.'
                }[hasil]">Tinjau hasil</button>
            </form>
        </details>
    @elseif(in_array($t->status_tiket,['terverifikasi','ditangani'],true) && $t->hasil_verifikasi === 'api_nyata')
        <form method="POST" action="{{ route('petugas.tandai-ditangani',$t->nomor_tiket) }}" data-sasaran="{{ $sasaran }}" data-dasar="{{ $dasar }} · Api dalam latihan telah diverifikasi.">
            @csrf
            <input type="hidden" name="status_asal" value="{{ $t->status_tiket }}">
            <button disabled :disabled="false" class="tombol utama penuh" data-akibat="{{ $t->status_tiket === 'ditangani' ? 'Tiket akan ditutup. Status resmi wilayah tidak berubah.' : 'Tiket akan masuk tahap penanganan.' }}">{{ $t->status_tiket === 'ditangani' ? 'Tandai selesai' : 'Tandai ditangani' }}</button>
        </form>
    @endif
@endunless
