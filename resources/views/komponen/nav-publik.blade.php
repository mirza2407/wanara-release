<header class="bar-publik">
    <a class="merek" href="{{ route('beranda') }}" aria-label="WANARA, beranda">
        <svg width="43" height="40" viewBox="0 0 48 40" aria-hidden="true">
            <path fill="#247a52" d="M23 19C13 12 23 6 23 0c2 5 13 11 3 19 3-4-2-6-2-9-1 3-4 6-1 9Z"/>
            <path fill="currentColor" d="M0 33 14 11l11 17 9-17 14 22h-8l-6-10-9 15-11-15-6 10z"/>
            <path fill="#247a52" d="m10 35 4-7 5 7zm19 0 5-7 4 7z"/>
        </svg>WANARA
    </a>
    <nav aria-label="Navigasi utama" class="nav-utama">
        @foreach([['beranda','Beranda','home'],['pantauan','Pantauan','map'],['lapor.index','Lapor','report'],['metode','Informasi','info']] as [$rute,$label,$ikon])
            <a href="{{ route($rute) }}" @if(request()->routeIs($rute, ...match($rute) { 'metode' => ['evakuasi','notifikasi'], 'lapor.index' => ['lapor.*'], default => [] })) aria-current="page" @endif><x-ikon :nama="$ikon"/>{{ $label }}</a>
        @endforeach
    </nav>
    <div class="akun">
        <button type="button" class="alat" title="Kontras tinggi" aria-label="Alihkan kontras tinggi" onclick="this.setAttribute('aria-pressed',window.toggleModeTerangTinggi())" x-init="$nextTick(() => $el.setAttribute('aria-pressed',document.documentElement.classList.contains('mode-terang-tinggi')))"><x-ikon nama="contrast"/></button>
        @guest
            @unless(request()->routeIs('masuk', 'daftar-petugas'))
                <a class="aksi garis" href="{{ route('masuk') }}"><x-ikon nama="account"/>Masuk</a>
            @endunless
        @else
            <details @click.outside="$el.open=false" @keydown.escape="$el.open=false; $el.querySelector('summary').focus()">
                <summary class="aksi garis"><x-ikon nama="account"/>Akun<x-ikon nama="down"/></summary>
                <div class="menu-akun">
                    <strong>{{ auth()->user()->nama }}</strong>
                    @if(auth()->user()->status_pengajuan === 'pending') Menunggu persetujuan
                    @elseif(auth()->user()->status_pengajuan === 'rejected') Akses ditolak @endif
                    @if(auth()->user()->isPetugas() || auth()->user()->isAdmin())<a href="{{ route('petugas.index') }}">Antrean bersama</a>@endif
                    @if(auth()->user()->isAdmin())<a href="{{ route('admin.tinjauan') }}">Ruang otoritas</a>@endif
                    <form method="POST" action="{{ route('keluar') }}">@csrf<button type="submit">Keluar</button></form>
                </div>
            </details>
        @endguest
    </div>
</header>
