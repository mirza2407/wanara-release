<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="referrer" content="no-referrer">
    <meta name="robots" content="noindex,nofollow">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('judul') · WANARA</title>
    <link rel="icon" href="{{ asset('icons/icon.svg') }}">
    @vite(['resources/css/app.css','resources/js/app.js'])
</head>
@php
    $admin = auth()->user()->isAdmin();
    $menu = $admin ? [
        'Koordinasi' => [
            ['admin.tinjauan','grid','Ringkasan'], ['admin.laporan','list','Laporan'],
            ['petugas.index','brief','Antrean bersama'], ['admin.siaga','bell','Peringatan resmi'],
        ],
        'Komunikasi' => [['admin.siaran','send','Susun siaran'], ['admin.log-siaran','clock','Riwayat siaran']],
        'Pengelolaan' => [['admin.pengajuan','account','Pengajuan petugas'],['admin.poi-wisata','pin','Titik wisata'],['admin.dataset','layers','Data wilayah']],
    ] : ['Lapangan' => [['petugas.index','brief','Antrean bersama'],['petugas.index','clock','Riwayat tugas',['status'=>'selesai']]]];
    $menu['Kawasan'] = [['pantauan','map','Pantauan'],['evakuasi','arrowUp','Jalur evakuasi'],['lapor.index','report','Lapor temuan']];
    $cepat = $admin ? array_slice($menu['Koordinasi'],0,2) : array_slice($menu['Lapangan'],0,1);
    $cepat[] = $admin ? ['admin.siaga','bell','Peringatan'] : ['petugas.index','clock','Riwayat',['status'=>'selesai']];
    if (!$admin) $cepat[] = ['pantauan','map','Pantauan'];
@endphp
<body class="internal" x-data="ruangKerja" :class="{'ringkas': ringkas}" @submit="tinjau($event)">
    <a class="skip-link" href="#kerja">Lewati navigasi</a>
    <aside class="rel-internal">@include('internal.menu')</aside>
    <dialog class="laci" x-ref="menu" aria-label="Navigasi internal">
        <button class="ik tutup" type="button" @click="$refs.menu.close()" aria-label="Tutup menu" autofocus><x-ikon nama="close"/></button>
        @include('internal.menu')
    </dialog>
    <div class="ruang">
        <div role="note" style="position:sticky;top:0;z-index:20;flex:none;text-align:center;background:#713b10;color:#fff;font:bold 11px/20px sans-serif;letter-spacing:.04em">SIMULASI · Laporan dan tindakan latihan</div>
        <header class="bilah">
            <button class="ik desktop" type="button" @click="ringkas = !ringkas" :aria-expanded="!ringkas" :aria-label="ringkas ? 'Perluas menu' : 'Perkecil menu'"><x-ikon nama="panel"/></button>
            <button class="ik genggam" type="button" @click="$refs.menu.showModal()" aria-label="Buka navigasi"><x-ikon nama="menu"/></button>
            <strong>{{ $admin ? 'Administrator' : 'Petugas lapangan' }}</strong>
            <span class="pemisah desktop">/</span><span class="desktop">Bromo Tengger Semeru</span>
            <button type="button" class="ik kontras" onclick="window.toggleModeTerangTinggi()" aria-label="Alihkan kontras tinggi"><x-ikon nama="contrast"/></button>
            <span class="nama-akun desktop">{{ auth()->user()->nama }}</span>
            <span class="avatar" aria-hidden="true">{{ mb_strtoupper(mb_substr(auth()->user()->nama,0,1)) }}</span>
        </header>
        <main tabindex="-1" id="kerja">
            @include('komponen.pesan')
            @if($errors->any())
                <p class="pesan-gagal" role="alert">{{ $errors->first() }}</p>
            @endif
            <p x-cloak x-show="luring" role="status" class="pesan-gagal">Koneksi terputus. Periksa ulang data saat tersambung.</p>
            @yield('konten')
        </main>
    </div>
    <nav class="bawah" aria-label="Navigasi cepat">
        @foreach($cepat as $item)
            @include('internal.tautan')
        @endforeach
        <button type="button" @click="$refs.menu.showModal()"><x-ikon nama="menu"/>Menu</button>
    </nav>
    <dialog class="keputusan" x-ref="keputusan" aria-labelledby="judul-keputusan" @cancel="if (sibuk) $event.preventDefault()">
        <div class="sejajar">
            <h2 id="judul-keputusan" x-text="aksi"></h2>
            <button type="button" class="ik" :disabled="sibuk" @click="$refs.keputusan.close()" aria-label="Tutup konfirmasi"><x-ikon nama="close"/></button>
        </div>
        <p class="tebal" x-text="sasaran"></p>
        <p x-text="dasar"></p>
        <p x-show="catatan" class="catatan" x-text="catatan"></p>
        <p class="dampak" x-text="akibat"></p>
        <p role="alert" x-show="luring">Koneksi terputus. Tunggu hingga terhubung.</p>
        <div class="deret">
            <button type="button" class="tombol" autofocus :disabled="sibuk" @click="$refs.keputusan.close()">Batal</button>
            <button type="button" class="tombol utama" :disabled="sibuk || luring" @click="lanjut()" x-text="sibuk ? 'Memproses…' : 'Konfirmasi'"></button>
        </div>
    </dialog>
</body>
</html>
