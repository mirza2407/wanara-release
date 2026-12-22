@extends('layouts.publik')

@section('judul', 'Terima peringatan')

@section('konten')
@php
    $kanalBisaDitautkan = $kanalUsername !== '' && ! str_starts_with($kanalUsername, '-');
    $labelJenis = ['embung' => 'Embung', 'sumber_air' => 'Mata air', 'pos_jaga' => 'Pos jaga', 'titik_kumpul' => 'Titik kumpul'];
@endphp

<div
    x-data="{
        desa: {{ Js::from($dataDesa) }},
        kodeDipilih: '',
        daftar: [
            'Cek peta risiko untuk desa tujuanmu.',
            'Ketahui titik kumpul dan sumber air terdekat dari lokasimu.',
            'Jangan membuat api unggun, menyalakan flare, atau kembang api.',
            'Matikan puntung rokok sepenuhnya dan bawa pulang bersama sampahmu.',
            'Bawa air minum dan kantong sampah sendiri.',
            'Simpan nomor 112 dan ketahui cara lapor asap lewat WANARA.',
            @if ($kanalBisaDitautkan)'Ikuti kanal peringatan Telegram.',@endif
        ],
        centang: [],
        panduan: {
            Tinggi: { judul: 'Desa ini termasuk yang paling rawan di kawasan. Ekstra hati-hati.', langkah: ['Jangan membuat api unggun, menyalakan flare, atau kembang api.', 'Jangan merokok di area rumput atau semak. Jika terpaksa, matikan puntung sampai benar-benar padam dan bawa pulang.', 'Bawa pulang semua sampah. Lihat asap atau api kecil? Segera lapor.'] },
            Sedang: { judul: 'Risiko sedang. Api kecil pun bisa merambat jika rumput kering.', langkah: ['Jangan membuat api unggun kecuali di tempat yang diizinkan petugas.', 'Matikan puntung rokok sepenuhnya; jangan membuangnya ke rumput atau semak kering.', 'Lihat asap atau api kecil? Laporkan sebelum membesar.'] },
            Rendah: { judul: 'Risiko relatif rendah, bukan berarti aman. Rumput kering tetap mudah terbakar.', langkah: ['Jangan membuang puntung rokok sembarangan.', 'Hindari membakar sampah atau membuat api terbuka.', 'Lihat asap? Laporkan lewat tombol Lapor asap.'] },
        },
        jenisLabel: {{ Js::from($labelJenis) }},

        init() {
            try {
                this.kodeDipilih = localStorage.getItem('pyroguard_desaku') || '';
                this.centang = JSON.parse(localStorage.getItem('pyroguard_daftar') || '[]');
            } catch (e) { this.centang = []; }
            if (!this.desa.some(d => d.kode === this.kodeDipilih)) { this.kodeDipilih = ''; }
        },
        get desaku() { return this.desa.find(d => d.kode === this.kodeDipilih) || null; },
        get panduanDesaku() { return this.panduan[this.desaku?.kelas] || { judul: 'Kelas risiko desa ini belum tersedia. Tetap berhati-hati.', langkah: ['Jangan membuat api unggun atau membakar sampah.', 'Matikan puntung rokok sepenuhnya.', 'Lihat asap atau api? Segera lapor.'] }; },
        simpanDesa() { try { localStorage.setItem('pyroguard_desaku', this.kodeDipilih); } catch (e) {} },
        ubahCentang(i) {
            this.centang = this.centang.includes(i) ? this.centang.filter(x => x !== i) : [...this.centang, i];
            try { localStorage.setItem('pyroguard_daftar', JSON.stringify(this.centang)); } catch (e) {}
        },
        get waLink() {
            const d = this.desaku; if (!d) { return '#'; }
            const teks = 'Kerawanan historis kebakaran ' + d.label + ': ' + (d.kelas ? 'risiko ' + d.kelas.toLowerCase() : 'kelas belum tersedia') + '. Cek peta risiko Bromo di WANARA: {{ route('pantauan') }}';
            return 'https://wa.me/?text=' + encodeURIComponent(teks);
        },
    }"
    class="max-w-3xl mx-auto space-y-6 pb-24"
>
    <div>
        <h1 class="text-2xl font-display font-bold text-ink tracking-tight">Terima peringatan</h1>
        <p class="text-sm text-ink-muted mt-1">Lihat peringatan resmi terbaru, ketahui apa yang harus dilakukan di desamu, dan siapkan diri sebelum berkunjung ke Bromo.</p>
    </div>

    {{-- 1. KONDISI KAWASAN --}}
    <section class="p-4 bg-paper-2 border border-line rounded-lg space-y-3" aria-labelledby="judul-kondisi">
        <h2 id="judul-kondisi" class="font-display font-bold text-base text-ink">Kondisi kawasan saat ini</h2>
        <div class="grid grid-cols-3 gap-2 text-center">
            <div class="p-3 bg-paper border border-line rounded-md"><strong class="block text-2xl font-display text-ink">{{ $hitung['Tinggi'] ?? 0 }}</strong><span class="text-xs text-ink-muted">desa risiko tinggi</span></div>
            <div class="p-3 bg-paper border border-line rounded-md"><strong class="block text-2xl font-display text-ink">{{ $hitung['Sedang'] ?? 0 }}</strong><span class="text-xs text-ink-muted">desa risiko sedang</span></div>
            <div class="p-3 bg-paper border border-line rounded-md"><strong class="block text-2xl font-display text-ink">{{ $hitung['Rendah'] ?? 0 }}</strong><span class="text-xs text-ink-muted">desa risiko rendah</span></div>
        </div>
        @if ($desaTeratas)
            <p class="text-sm text-ink">Paling perlu diwaspadai: <strong>{{ $desaTeratas->data_analisis['Label'] ?? $desaTeratas->nama }}</strong>@if ($desaTeratas->kelas_risiko) (risiko {{ strtolower($desaTeratas->kelas_risiko) }})@endif.</p>
        @endif
        <p class="text-xs text-ink-muted">Kelas bersifat relatif antar desa, dari analisis satelit historis. Ini alat bantu prioritas, bukan prediksi. <a href="{{ route('pantauan') }}" class="underline font-semibold">Lihat peta risiko</a></p>
    </section>

    {{-- 2. PERINGATAN RESMI TERBARU --}}
    <section class="space-y-3" aria-labelledby="judul-siaran">
        <h2 id="judul-siaran" class="font-display font-bold text-base text-ink">Peringatan resmi terbaru</h2>
        @forelse ($siaran as $s)
            <article class="p-4 border border-line rounded-md bg-paper">
                <div class="flex items-start justify-between gap-3">
                    <strong class="text-sm text-ink">{{ strip_tags($s->judul_pesan) }}</strong>
                    @if ($s->adalah_simulasi)<span class="shrink-0 px-2 py-0.5 rounded-full border border-danger text-danger text-xs font-semibold">Simulasi</span>@endif
                </div>
                <p class="text-xs text-ink-muted mt-0.5">{{ $s->dikirim_pada?->locale('id')->diffForHumans() }}</p>
                <p class="text-sm text-ink mt-2 whitespace-pre-line">{{ \Illuminate\Support\Str::limit(trim(strip_tags($s->isi_pesan)), 320) }}</p>
            </article>
        @empty
            <div class="p-4 border border-line rounded-md bg-paper-2 text-sm text-ink-muted" role="status">
                <strong class="block text-ink">Belum ada peringatan resmi.</strong>
                Peringatan muncul di sini setelah dikirim oleh petugas berwenang. Tidak adanya peringatan bukan jaminan aman, jadi tetap ikuti panduan di bawah.
            </div>
        @endforelse
    </section>

    {{-- 3. DESAKU --}}
    <section class="p-4 bg-paper-2 border border-line rounded-lg space-y-3" aria-labelledby="judul-desaku">
        <h2 id="judul-desaku" class="font-display font-bold text-base text-ink">Desaku</h2>
        <p class="text-xs text-ink-muted">Pilih desa tempatmu tinggal atau berkunjung. Pilihanmu disimpan di perangkat ini saja.</p>
        <select x-model="kodeDipilih" @change="simpanDesa()" class="w-full px-3 py-2.5 rounded-md border border-line bg-paper text-sm font-sans min-h-[44px]">
            <option value="">Pilih desa…</option>
            <template x-for="d in desa" :key="d.kode"><option :value="d.kode" x-text="d.label"></option></template>
        </select>

        <template x-if="desaku">
            <div class="space-y-3">
                <div class="flex items-center justify-between gap-3 flex-wrap">
                    <strong class="text-lg font-display text-ink" x-text="desaku.label"></strong>
                    <span class="px-3 py-1 rounded-full border border-line text-xs font-bold text-ink" x-text="desaku.kelas ? 'Historis · Risiko ' + desaku.kelas : 'Kelas belum tersedia'"></span>
                </div>
                <p class="text-sm font-semibold text-ink" x-text="panduanDesaku.judul"></p>
                <ul class="list-disc ml-5 text-sm text-ink space-y-1"><template x-for="l in panduanDesaku.langkah" :key="l"><li x-text="l"></li></template></ul>

                <div class="p-3 bg-paper border border-line rounded-md text-xs">
                    <strong class="block text-ink mb-1">Sumber air dan titik kumpul di desa ini</strong>
                    <template x-if="desaku.titik.length"><ul class="space-y-0.5"><template x-for="t in desaku.titik" :key="t.nama"><li class="text-ink"><span x-text="jenisLabel[t.jenis] || t.jenis"></span>: <span x-text="t.nama"></span><span x-show="t.contoh" class="text-danger font-semibold"> (data contoh)</span></li></template></ul></template>
                    <span x-show="!desaku.titik.length" class="text-ink-muted">Belum ada data titik logistik di desa ini.</span>
                </div>

                <div class="flex flex-wrap gap-2">
                    <a :href="'{{ route('lapor.index') }}?zona=' + encodeURIComponent(desaku.kode)" class="min-h-[44px] px-4 py-2 rounded-md bg-ember text-white text-sm font-semibold flex items-center">Lapor asap di desa ini</a>
                    <a :href="waLink" target="_blank" rel="noopener" class="min-h-[44px] px-4 py-2 rounded-md border border-line bg-paper text-ink text-sm font-semibold flex items-center">Bagikan ke WhatsApp</a>
                </div>
            </div>
        </template>
    </section>

    {{-- 4. IKUTI LEWAT TELEGRAM --}}
    @if ($kanalBisaDitautkan || $botInteraktif)
        <section class="p-4 bg-paper-2 border border-line rounded-lg space-y-3" aria-labelledby="judul-telegram">
            <h2 id="judul-telegram" class="font-display font-bold text-base text-ink">Ikuti peringatan lewat Telegram</h2>
            @if ($kanalBisaDitautkan)
                <p class="text-xs text-ink-muted">Kanal publik menyiarkan peringatan resmi, pengumuman akses wisata, dan imbauan pencegahan. Gratis dan tanpa daftar.</p>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2">
                @if ($kanalBisaDitautkan)
                    <a href="https://t.me/{{ $kanalUsername }}" target="_blank" rel="noopener" class="min-h-[46px] bg-[#1E749B] text-white rounded-md font-display font-semibold text-sm flex items-center justify-center">Ikuti kanal {{ '@'.$kanalUsername }}</a>
                @endif
                @if ($botInteraktif)
                    <a href="https://t.me/{{ $botUsername }}" target="_blank" rel="noopener" class="min-h-[46px] bg-paper border border-line text-ink rounded-md font-display font-semibold text-sm flex items-center justify-center">Tanya bot (/status, /zona)</a>
                @endif
            </div>
        </section>
    @endif

    {{-- 5. DAFTAR PERIKSA --}}
    <section class="p-4 bg-paper-2 border border-line rounded-lg space-y-3" aria-labelledby="judul-daftar">
        <div class="flex items-center justify-between gap-3">
            <h2 id="judul-daftar" class="font-display font-bold text-base text-ink">Daftar periksa sebelum ke Bromo</h2>
            <span class="text-xs font-bold text-ink" x-text="centang.length + ' dari ' + daftar.length + ' siap'"></span>
        </div>
        <ul class="space-y-2">
            <template x-for="(item, i) in daftar" :key="i">
                <li>
                    <label class="flex items-start gap-3 p-3 bg-paper border border-line rounded-md cursor-pointer min-h-[44px]">
                        <input type="checkbox" class="mt-0.5 rounded border-line text-forest" :checked="centang.includes(i)" @change="ubahCentang(i)">
                        <span class="text-sm text-ink" x-text="item"></span>
                    </label>
                </li>
            </template>
        </ul>
        <p class="text-xs font-semibold text-forest" x-show="centang.length === daftar.length" x-cloak>Semua siap. Selamat berkunjung dan jaga kawasan tetap hijau.</p>
    </section>

    {{-- 6. DARURAT --}}
    <section class="p-4 border-2 border-danger rounded-lg" role="note">
        <strong class="block text-danger text-sm">Melihat api atau asap yang membesar?</strong>
        <p class="text-xs text-ink mt-1">Jauhi lokasi dan telepon <a href="tel:112" class="font-bold underline">112</a>. Setelah aman, kirim laporan lewat <a href="{{ route('lapor.index') }}" class="font-bold underline">Lapor asap</a>.</p>
    </section>
</div>
@endsection
