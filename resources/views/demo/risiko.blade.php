@extends('layouts.publik')
@section('judul', 'Latihan tinjauan risiko cuaca')
@section('konten')
<section class="space-y-4 py-6">
    <h1 class="font-display text-2xl font-bold">SIMULASI · Tinjauan risiko cuaca</h1>
    <p>Data uji Tamansari. Tidak ada peringatan resmi atau pengiriman pesan. FDI adalah skor aturan, bukan probabilitas kebakaran.</p>
    <p class="break-all">ID kalkulasi {{ $data['calculation_id'] }}</p>
    @if(isset($data['horizons']))
        <p>Edisi {{ $data['edition'] }} · Batas data 17.00 WIB · CDD observasi {{ $data['observed']['cdd'] ?? '—' }}</p>
        <table class="w-full text-left">
            <thead><tr><th>Horizon</th><th>Tanggal WIB</th><th>CDD</th><th>FDI</th></tr></thead>
            <tbody>
            @foreach($data['horizons'] as $label => $row)
                <tr><td>{{ $label }}</td><td>{{ $row['valid_date'] }}</td>
                <td>{{ $row['cdd'] ?? (isset($row['cdd_lower_bound']) ? '≥ '.$row['cdd_lower_bound'] : '—') }}</td>
                <td>{{ $row['fdi'] ?? 'Ditahan' }}</td></tr>
            @endforeach
            </tbody>
        </table>
        @if($data['reviewable'])
            <form method="post" action="{{ route('demo.risiko.setujui', $data['calculation_id']) }}">
                @csrf
                <input type="hidden" name="kode_desa" value="{{ $data['kode_desa'] }}">
                <input type="hidden" name="checksum" value="{{ $data['checksum'] }}">
                <button class="font-bold underline">Setujui latihan untuk D+1</button>
            </form>
        @else
            <p>Usulan latihan ditahan karena data tidak lengkap atau aturan tidak terpenuhi.</p>
        @endif
    @else
        <p>{{ $data['state'] === 'simulation_approved' ? 'Persetujuan simulasi tercatat.' : 'Tinjau ulang. Dasar usulan sudah tidak berlaku.' }}</p>
    @endif
    <a class="underline" href="{{ route('demo') }}">Kembali ke demo</a>
</section>
@endsection
