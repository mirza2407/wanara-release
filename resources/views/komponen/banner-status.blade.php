@props([
    'zonaTertinggi' => null, // Instance Zona dengan risiko tertinggi
    'kesegaran' => null,     // Array status kesegaran data
])

@if (!in_array($kesegaran['status'] ?? null, ['segar', 'perhatian'], true))
    <div class="data-notice">{{ $kesegaran['label'] ?? 'DATA CUACA BELUM TERSEDIA' }}</div>
@elseif (! $zonaTertinggi?->risikoTerbaru?->dihitung_pada?->between(now()->subHours(6), now()))
    <div class="data-notice">Data risiko terkini belum tersedia.</div>
@else
@php
    $risiko = $zonaTertinggi?->risikoTerbaru;
    $status = $risiko?->status_siaga === 'SIAGA_1' ? 'SIAGA 1' : ($risiko?->kategori_risiko ?? 'BELUM TERSEDIA');

    $isSiaga = in_array($status, ['SIAGA 1', 'SIAGA OTOMATIS']);
    $isBahaya = $status === 'BAHAYA';
    $isWaspada = $status === 'WASPADA';

    // Warna latar banner mengikuti status tertinggi kawasan (§6.1 design.md)
    $bgClass = match (true) {
        $isSiaga => 'bg-siaga text-white',
        $isBahaya => 'bg-danger text-white',
        $isWaspada => 'bg-warn text-white',
        default => 'bg-forest text-white',
    };

    // 1 Kalimat Larangan Tegas (Maksimal 12 kata sesuai §13 copy rules & prompt)
    $instruksi = match (true) {
        $isSiaga => 'Dilarang keras menyalakan api terbuka sampai status dicabut.',
        $isBahaya => 'Dilarang membuat api terbuka, membakar sampah, atau menyalakan flare.',
        $isWaspada => 'Jangan membakar semak dan pastikan puntung rokok padam sempurna.',
        default => 'Tetap waspada dan jangan membakar semak.',
    };

    $cdd = $risiko?->hari_tanpa_hujan ?? 0;
    $fdi = $risiko?->indeks_bahaya_api ?? 0;
    $angin = round($risiko?->kecepatan_angin_kmj ?? 0);
    $arahAngin = strtolower($risiko?->arah_angin ?? 'tenggara');
    $durasiJam = $kesegaran['durasi_jam'] ?? null;
@endphp

<div class="relative w-full rounded-lg p-5 sm:p-6 shadow-none overflow-hidden transition-all duration-base {{ $bgClass }}">
    @if ($durasiJam >= 2)
        <div class="mb-4 -mt-2 -mx-2 px-3.5 py-2 bg-warn-fill text-[#5C3D06] border border-warn/50 rounded-md text-xs font-sans flex items-center justify-between font-bold">
            <span class="flex items-center gap-1.5">
                <span></span>
                <span>DATA {{ $durasiJam }} JAM LALU · PERLU PEMBARUAN</span>
            </span>
            <button onclick="window.location.reload()" class="underline hover:text-black transition min-h-[36px] flex items-center">Segarkan</button>
        </div>
    @endif

    {{-- Baris 1: Header metadata mono --}}
    <div class="flex items-center justify-between text-xs font-sans tracking-normal opacity-90 mb-1.5">
        <span class="uppercase font-bold">
            STATUS KAWASAN TERTINGGI · {{ $zonaTertinggi?->kode ?? '—' }}
        </span>
        <span class="px-2.5 py-1 rounded-sm bg-black/30 text-white font-semibold">
            {{ $kesegaran['label'] }}
        </span>
    </div>

    {{-- Baris 2: Judul Status Display 34-40px bold (§6.1) --}}
    <div class="flex items-baseline justify-between mt-1">
        <h2 class="text-3xl sm:text-4xl font-display font-bold tracking-tight leading-none text-white">
            {{ $isSiaga ? $status : \App\Services\InformasiRisiko::label($status) }}
        </h2>
        <x-komponen.lencana-risiko :status="$status" varian="solid" ukuran="md" class="border border-white/60 shadow-none" />
    </div>

    {{-- Baris 3: Lokasi & Hari Tanpa Hujan (Inter 16px) --}}
    <p class="text-base font-medium opacity-95 mt-2.5">
        {{ $zonaTertinggi?->nama ?? 'Savana & Jemplang' }} ·
        <strong class="font-bold underline decoration-white/50 underline-offset-4">{{ $cdd }} hari tanpa hujan</strong>
    </p>

    {{-- Baris 4: Metrik FDI & Angin (mono tabular) --}}
    <div class="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs font-sans opacity-90 mt-1.5 tabular-nums">
        <span>FDI <strong>{{ $fdi }}/100</strong></span>
        <span>•</span>
        <span>Angin <strong>{{ $angin }} km/j</strong> dari {{ $arahAngin }}</span>
    </div>

    {{-- Baris 5: Larangan tegas (Teks Instruksi 16px mudah dibaca di bawah terik matahari Bromo) --}}
    <div class="mt-4 pt-3.5 border-t border-white/20">
        <p class="text-sm sm:text-base font-semibold leading-snug">
             {{ $instruksi }}
        </p>
    </div>

    {{-- Baris 6: Tombol Tindakan Outline 44px --}}
    <div class="mt-4 flex items-center justify-between gap-3">
        <button
            type="button"
            @click="$dispatch('buka-panel-zona', { kode: '{{ $zonaTertinggi?->kode ?? '—' }}' })"
            class="min-h-[44px] inline-flex items-center gap-2 px-4 py-2 border-2 border-white text-white hover:bg-white hover:text-ink font-semibold rounded-md text-sm transition active:scale-[0.98]"
            aria-label="Lihat tindakan dan detail risiko untuk zona {{ $zonaTertinggi?->nama ?? 'Savana' }}"
        >
            <span>Lihat tindakan yang harus dilakukan</span>
            <svg class="w-4 h-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
        </button>

        @if ($isSiaga || $isBahaya)
            <span class="text-xs font-sans opacity-90 hidden sm:inline-block font-bold">Darurat: 112</span>
        @endif
    </div>
</div>
@endif
