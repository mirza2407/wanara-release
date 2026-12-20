@if($peringatan->isNotEmpty())
    <div class="resmi" role="status">
        <x-ikon nama="bell"/><strong>SIAGA 1 resmi aktif</strong>
        <span>{{ $peringatan->pluck('nama')->join(', ') }}</span>
        <a href="{{ route('notifikasi') }}">Lihat peringatan</a>
    </div>
@endif
