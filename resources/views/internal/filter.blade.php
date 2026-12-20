<form method="GET" class="filter-kerja">
    <label class="cari-kerja"><x-ikon nama="search"/>
        <input type="search" name="q" value="{{ request('q') }}" maxlength="80" placeholder="Tiket, desa, atau temuan" aria-label="Cari tiket, desa, atau temuan">
    </label>
    <select name="status" aria-label="Status laporan">
        @foreach(['semua'=>'Semua status','perlu'=>'Perlu tindakan','aktif'=>'Tugas aktif'] + \App\Services\AntreanLaporan::STATUS as $id=>$nama)
            <option value="{{ $id }}" @selected(request('status') === $id)>{{ $nama }}</option>
        @endforeach
    </select>
    <select name="urut" aria-label="Urutan">
        <option value="prioritas" @selected(request('urut',request()->routeIs('petugas.index') ? 'prioritas' : 'terbaru') === 'prioritas')>Prioritas</option>
        <option value="terbaru" @selected(request('urut',request()->routeIs('petugas.index') ? 'prioritas' : 'terbaru') === 'terbaru')>Terbaru</option>
        <option value="terlama" @selected(request('urut') === 'terlama')>Terlama</option>
    </select>
    <button class="tombol utama">Terapkan</button>
    @if(request()->filled('q') || request()->has('status') || request()->has('urut'))
        <a class="teks" href="{{ url()->current() }}">Atur ulang</a>
    @endif
</form>
