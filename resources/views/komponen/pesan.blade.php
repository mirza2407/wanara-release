@if(session('mode_demo') || request()->routeIs('demo'))
    <div class="data-notice" role="status"><strong>SIMULASI</strong> Tindakan operasional dikunci.
        <form method="POST" action="{{ route('demo.reset') }}">@csrf<button>Keluar dari simulasi</button></form>
    </div>
@endif
@foreach(['pesan','peringatan'] as $jenis)
    @if(session($jenis))
        <div class="{{ $jenis === 'pesan' ? 'feedback-success' : 'data-notice' }}" role="status" x-data="{ buka: true }" x-show="buka">
            {{ session($jenis) }} <button type="button" class="alat" aria-label="Tutup pesan" @click="buka=false"><x-ikon nama="close"/></button>
        </div>
    @endif
@endforeach
