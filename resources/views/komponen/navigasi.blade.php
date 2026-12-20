@php
    $menuPublik = [
        ['pantauan', 'Dashboard peta risiko', '01'],
        ['evakuasi', 'Logistik & evakuasi', '02'],
        ['lapor.index', 'Lapor asap', '03'],
        ['notifikasi', 'Terima peringatan', '04'],
        ['metode', 'Metode & sumber data', '05'],
    ];
    $menuAdmin = [
        ['admin.pengajuan', 'Pengajuan petugas', '07'],
        ['admin.tinjauan', 'Tinjauan risiko', '01'],
        ['admin.siaga', 'Persetujuan siaga', '02'],
        ['admin.laporan', 'Laporan warga', '03'],
        ['admin.siaran', 'Tulis siaran', '04'],
        ['admin.log-siaran', 'Riwayat siaran', '05'],
        ['admin.poi-wisata', 'POI wisata', '08'],
        ['admin.dataset', 'Dataset & integrasi', '06'],
    ];
@endphp
<nav class="workspace-nav" aria-label="{{ $areaAdmin ? 'Menu otoritas' : 'Menu kawasan' }}">
    <span class="nav-caption">{{ $areaAdmin ? 'Koordinasi' : 'Eksplorasi' }}</span>
    @foreach($areaAdmin ? $menuAdmin : $menuPublik as [$namaRute, $label, $nomor])
        <a href="{{ route($namaRute) }}" @if(request()->routeIs($namaRute)) aria-current="page" @endif><span>{{ $label }}</span><span class="nav-arrow" aria-hidden="true">↗</span></a>
    @endforeach
    @auth
        @if(auth()->user()->isPetugas() || auth()->user()->isAdmin())
            <span class="nav-caption">Operasional</span>
            <a href="{{ route('petugas.index') }}" @if(request()->routeIs('petugas.*')) aria-current="page" @endif>Antrean bersama <span class="nav-arrow" aria-hidden="true">↗</span></a>
        @endif
        @if(auth()->user()->isAdmin())
            <a href="{{ route($areaAdmin ? 'pantauan' : 'admin.tinjauan') }}">{{ $areaAdmin ? 'Pantauan publik' : 'Ruang otoritas' }} <span aria-hidden="true">↗</span></a>
        @endif
    @endauth
</nav>
