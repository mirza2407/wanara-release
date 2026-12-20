<a class="baris-tugas" href="{{ route('petugas.index', $parameter + ['tiket'=>$t->nomor_tiket]) }}"
    @if($terpilih ?? false) aria-current="true" @endif>
    <div>
        <strong>{{ $t->label_lokasi }}</strong>
        <p>{{ ucfirst(str_replace('_',' ',$t->jenis_temuan)) }} · <span class="nomor">{{ $t->nomor_tiket }}</span></p>
        <small>{{ $t->created_at?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') ?? 'Waktu belum tersedia' }} WIB @isset($t->jarak_km) · {{ $t->jarak_km }} km @endisset</small>
    </div>
    @include('internal.status')
    <x-ikon nama="right"/>
</a>
