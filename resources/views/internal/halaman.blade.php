@if($data->hasPages())
    <nav class="sejajar halaman-kerja" aria-label="Halaman data">
        @if($data->previousPageUrl()) <a class="teks" href="{{ $data->previousPageUrl() }}">Sebelumnya</a> @endif
        <span>{{ $data->currentPage() }} dari {{ $data->lastPage() }}</span>
        @if($data->nextPageUrl()) <a class="teks" href="{{ $data->nextPageUrl() }}">Berikutnya</a> @endif
    </nav>
@endif
