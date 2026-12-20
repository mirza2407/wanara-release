<?php

// Pemeriksaan CLI untuk rilis staging tunggal. Tidak menampilkan isi DB atau kunci.
use App\Models\Zona;
use App\Services\Risiko\GerbangCuaca;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

if (PHP_SAPI !== 'cli' || getenv('WANARA_PROFILE') !== 'staging') {
    exit(1);
}

try {
    require __DIR__.'/../vendor/autoload.php';
    $app = require __DIR__.'/../bootstrap/app.php';
    $app->make(Kernel::class)->bootstrap();
    $require = static function ($ok, $name) {
        if (!$ok) {
            throw new RuntimeException('Gagal');
        }
        echo "OK | $name\n";
    };
    $require(app()->environment('staging') && config('app.debug') === false
        && str_starts_with(config('app.url'), 'https://') && !GerbangCuaca::regresi()
        && !GerbangCuaca::tertahan()['operational_ready'] && config('services') === [],
        'staging, HTTPS, debug mati, gerbang tertahan');
    $require(config('session.driver') === 'database' && config('session.encrypt')
        && config('session.secure') && config('session.http_only') && config('session.same_site') === 'strict',
        'sesi terenkripsi dan cookie aman');
    $require(DB::selectOne('PRAGMA quick_check')->quick_check === 'ok'
        && DB::table('migrations')->count() === count(glob(database_path('migrations/*.php')))
        && Zona::desa()->count() === 30 && Zona::desa()->where('sumber_geografi', 'SIMULASI')->count() === 30,
        'integritas SQLite, migrasi, 30 desa sintetis');
    $require(!DB::table('status_siaga')->exists() && !DB::table('jobs')->exists()
        && !DB::table('langganan_push')->exists()
        && !DB::table('log_siaran')->where(function ($q) {
            $q->where('adalah_simulasi', '!=', true)->orWhereNull('adalah_simulasi')
                ->orWhere('jumlah_penerima', '!=', 0)->orWhereNull('jumlah_penerima');
        })->exists(), 'tanpa siaga, pekerjaan antrean, pelanggan push atau penerima');
    $require(Cache::lock('staging-check-'.bin2hex(random_bytes(8)), 10)->get(fn () => true),
        'cache database dengan kunci atomik');
    $disk = Storage::disk('local');
    $require(realpath($disk->path('')) === storage_path('app/private')
        && is_writable($disk->path('')) && is_writable(storage_path('framework/views')),
        'penyimpanan privat dan cache tampilan');
    $sample = random_bytes(32);
    $require(Crypt::decryptString(Crypt::encryptString($sample)) === $sample, 'enkripsi');
    $drafts = $disk->files('siaran');
    foreach ($drafts as $file) {
        json_decode(Crypt::decryptString($disk->get($file)), true, flags: JSON_THROW_ON_ERROR);
    }
    $require(true, 'draf dapat dibuka = '.count($drafts));
    $manifest = json_decode(file_get_contents(public_path('build/manifest.json')), true, flags: JSON_THROW_ON_ERROR);
    foreach (['resources/js/app.js','resources/css/app.css'] as $entry) {
        $require(isset($manifest[$entry]['file']) && is_file(public_path('build/'.$manifest[$entry]['file'])), $entry);
    }
} catch (Throwable $e) {
    fwrite(STDERR, "Pemeriksaan terhenti. Periksa profil, izin, database, kunci dan aset.\n");
    exit(1);
}
