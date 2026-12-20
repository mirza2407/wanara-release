@extends('layouts.admin')
@section('judul','Editor Siaran Multi-Kanal')
@section('konten')
@php
    $pesan = $draf['pesan'] ?? [
        'jenis_siaran'=>'waspada', 'zona_id'=>null, 'kanal'=>'telegram_publik',
        'judul_pesan'=>$format['waspada'][0], 'isi_pesan'=>$format['waspada'][1],
    ];
    foreach ($pesan as $k => $v) {
        $nilai = old($k, $v);
        $pesan[$k] = is_scalar($nilai) ? (string) $nilai : '';
    }
    $desaHilang = $pesan['zona_id'] !== '' && !$zonas->contains('id', $pesan['zona_id']);
@endphp
<header class="judul-kerja">
    <div>
        <h1>Susun siaran</h1>
        <p id="status-draf" role="status">
            @if($draf)
                Draf tersimpan · {{ \Carbon\Carbon::parse($draf['waktu'])->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') }} WIB
            @else
                Siapkan pesan dan uji tanpa mengirimnya.
            @endif
        </p>
    </div>
    <div class="deret tautan-siaran">
        <a class="teks" href="#pratinjau">Lihat pratinjau</a>
        <a class="teks" href="{{ route('admin.log-siaran') }}"><x-ikon nama="clock"/>Riwayat siaran</a>
    </div>
</header>
<form id="editor-siaran" class="ringkasan editor-siaran" method="POST" action="{{ route('admin.siaran.draf') }}"
      data-terkunci="{{ session('mode_demo') ? '1' : '0' }}" data-galat="{{ $errors->any() ? '1' : '0' }}">
    @csrf
    <input type="hidden" name="versi" value="{{ is_string(old('versi')) ? old('versi') : ($draf['versi'] ?? '') }}">
    <input type="hidden" name="id_simulasi" value="{{ \Illuminate\Support\Str::uuid() }}">
    <section class="bidang susun" aria-label="Pesan">
        <label>Templat
            <select name="jenis_siaran" required>
                @foreach($format as $id => [$judul, $isi])
                    <option value="{{ $id }}" data-isi="{{ $isi }}" @selected($pesan['jenis_siaran'] === $id)>{{ $judul }}</option>
                @endforeach
            </select>
        </label>
        <div class="tujuan-siaran">
            <label>Wilayah
                <select name="zona_id">
                    @if($desaHilang)<option selected disabled>Pilih ulang wilayah</option>@endif
                    <option value="" @selected($pesan['zona_id'] === '')>Kawasan Bromo</option>
                    @foreach($zonas as $z)
                        <option value="{{ $z->id }}" @selected($pesan['zona_id'] === (string) $z->id)>{{ $z->data_analisis['Label'] ?? $z->nama }}</option>
                    @endforeach
                </select>
            </label>
            <label>Kanal
                <select name="kanal" required>
                    @foreach($kanal as $id => $nama)
                        <option value="{{ $id }}" @selected($pesan['kanal'] === $id)>{{ $nama }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <label>Judul<input name="judul_pesan" required maxlength="200" value="{{ $pesan['judul_pesan'] }}"></label>
        <label>Isi<textarea name="isi_pesan" rows="4" maxlength="1000">{{ $pesan['isi_pesan'] }}</textarea></label>
        <div class="sejajar">
            <button type="button" class="teks" id="reset-siaran" disabled>Reset</button>
            <button type="submit" class="tombol" id="simpan-siaran" disabled>Simpan draf</button>
        </div>
    </section>
    <section id="pratinjau" tabindex="-1" class="bidang susun panel-pratinjau" aria-labelledby="judul-pratinjau">
        <div class="sejajar">
            <h2 id="judul-pratinjau">Pratinjau</h2>
            <small id="kanal-siaran"></small>
        </div>
        <div class="catatan" aria-live="polite" aria-atomic="true">
            <small id="wilayah-siaran"></small>
            <strong id="judul-siaran"></strong>
            <p id="isi-siaran"></p>
        </div>
        <p class="pesan-gagal" role="alert" id="galat-siaran">Editor belum siap. Muat ulang halaman.</p>
        <button class="tombol utama" id="uji-siaran" type="button" disabled>Simulasikan</button>
        <div class="kunci-siaran">
            <button class="tombol" type="button" disabled aria-describedby="alasan-kunci"><x-ikon nama="lock"/>Siarkan sekarang</button>
            <small id="alasan-kunci">Tertahan · Pengiriman nyata belum diizinkan.</small>
        </div>
    </section>
    <dialog class="keputusan" aria-labelledby="aksi-siaran" id="konfirmasi-siaran">
        <h2 id="aksi-siaran"></h2>
        <p class="tebal" id="sasaran-siaran"></p>
        <p class="dampak" id="akibat-siaran"></p>
        <div class="deret">
            <button class="tombol" id="batal-siaran" type="button" autofocus>Batal</button>
            <button class="tombol utama" id="terapkan-reset" type="button" hidden>Reset</button>
            <button class="tombol utama" id="terapkan-simulasi" type="submit" name="konfirmasi" value="1"
                    formaction="{{ route('admin.siaran.simulasi') }}" hidden>Konfirmasi simulasi</button>
        </div>
    </dialog>
</form>
<script src="{{ asset('js/editor-siaran.js') }}" defer></script>
@endsection
