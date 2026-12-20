@extends('layouts.admin')
@section('judul','Log Siaran')
@section('konten')
@php
    use App\Services\EditorSiaran;
    use App\Services\Risiko\Simulasi\StatusKanal;
@endphp
<header class="judul-kerja">
    <div><h1>Riwayat siaran</h1><p>Simulasi hanya tercatat di sini. Draf tetap privat.</p></div>
    <a class="tombol utama" href="{{ route('admin.siaran') }}"><x-ikon nama="send"/>Susun siaran</a>
</header>
<section class="bidang">
    <form method="GET" class="filter-kerja">
        <select name="kanal" aria-label="Kanal">
            <option value="">Semua kanal</option>
            @foreach(EditorSiaran::KANAL as $id=>$nama)
                <option value="{{ $id }}" @selected(request('kanal')===$id)>{{ $nama }}</option>
            @endforeach
        </select>
        <select name="jenis" aria-label="Jenis siaran">
            <option value="">Semua jenis</option>
            @foreach(['waspada'=>'Waspada','siaga_1'=>'Siaga 1','titik_api'=>'Titik api','pencabutan'=>'Pencabutan'] as $id=>$nama)
                <option value="{{ $id }}" @selected(request('jenis')===$id)>{{ $nama }}</option>
            @endforeach
        </select>
        <button class="tombol utama">Terapkan</button>
        <a class="teks" href="{{ route('admin.log-siaran.ekspor') }}">Ekspor semua CSV</a>
    </form>
    @forelse($logs as $log)
        <details class="buka-kerja">
            <summary>{{ EditorSiaran::label($log->adalah_simulasi ? StatusKanal::Simulation : null) }} · {{ $log->judul_pesan }}
                <small>{{ $log->dikirim_pada?->timezone('Asia/Jakarta')->locale('id')->translatedFormat('d M Y, H.i') ?? 'Waktu belum tersedia' }} WIB · {{ EditorSiaran::KANAL[$log->kanal] ?? str_replace('_',' ',$log->kanal) }} · {{ $log->zona?->data_analisis['Label'] ?? $log->zona?->nama ?? 'Wilayah tidak dirinci' }}</small>
            </summary>
            <p class="catatan">{{ $log->isi_pesan }}</p>
            <p>{{ EditorSiaran::TEMPLAT[$log->jenis_siaran][0] ?? str_replace('_',' ',$log->jenis_siaran) }} · {{ $log->penyetuju?->nama ?? 'Akun tidak tercatat' }}</p>
            <p>{{ $log->adalah_simulasi ? 'Tidak ada pengiriman nyata.' : 'Angka tercatat '.($log->jumlah_penerima ?? '—').' · Penerimaan belum dibuktikan.' }}</p>
        </details>
    @empty
        <p class="kosong">Belum ada catatan yang sesuai.</p>
    @endforelse
    @include('internal.halaman',['data'=>$logs])
    <details class="buka-kerja">
        <summary>Arti status</summary>
        <p>Draf hanya tersimpan di editor. Simulasi tidak menghubungi penerima.</p>
        <p>Tertahan berarti pengiriman belum diizinkan. Antre berarti menunggu diproses.</p>
        <p>Diterima penyedia belum membuktikan pesan sampai. Berhasil memerlukan bukti penerimaan. Gagal berarti ada kegagalan yang tercatat.</p>
        <p>Catatan lama tanpa bukti hasil ditampilkan sebagai “Status belum diketahui”.</p>
    </details>
</section>
@endsection
