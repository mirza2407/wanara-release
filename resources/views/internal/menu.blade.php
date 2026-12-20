<a class="identitas" href="{{ route($admin ? 'admin.tinjauan' : 'petugas.index') }}" aria-label="WANARA">
    <svg width="41" height="39" viewBox="0 0 48 40" aria-hidden="true">
        <path fill="#91c9a8" d="M23 19C13 12 23 6 23 0c2 5 13 11 3 19 3-4-2-6-2-9-1 3-4 6-1 9Z"/>
        <path fill="currentColor" d="M0 33 14 11l11 17 9-17 14 22h-8l-6-10-9 15-11-17-6 10z"/>
        <path fill="#91c9a8" d="m10 35 4-7 5 7zm19 0 5-7 4 7z"/>
    </svg><span>WANARA</span>
</a>
<nav aria-label="Menu utama">
    @foreach($menu as $grup => $items)
        <h2>{{ $grup }}</h2>
        @foreach($items as $item)
            @include('internal.tautan')
        @endforeach
    @endforeach
</nav>
<div class="akhir-menu">
    <a href="{{ route('metode') }}#dataset" aria-label="Sumber dan batasan" title="Sumber dan batasan"><x-ikon nama="info"/><span>Sumber dan batasan</span></a>
    <form method="POST" action="{{ route('keluar') }}">@csrf
        <button type="submit" aria-label="Keluar" title="Keluar"><x-ikon nama="logout"/><span>Keluar</span></button>
    </form>
</div>
