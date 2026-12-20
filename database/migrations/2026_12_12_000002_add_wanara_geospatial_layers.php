<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('zona', function (Blueprint $t) {
            $t->string('jenis_wilayah', 16)->default('legacy')->index();
            $t->string('kabupaten')->nullable();
            $t->string('kecamatan')->nullable();
            $t->unsignedBigInteger('id_sumber')->nullable()->unique();
            $t->string('sumber_geografi')->nullable();
            $t->char('versi_dataset', 64)->nullable();
            $t->timestamp('diimpor_pada')->nullable();
        });
        // Pertahankan PK serta semua FK lama. Hanya kenali kode impor Phase 1 yang cocok.
        foreach (DB::table('zona')->where('kode', 'like', 'DS-%')->whereNotNull('data_analisis')->get() as $z) {
            $p = json_decode($z->data_analisis, true);
            if (! isset($p['Kabupaten'],$p['Kecamatan'],$p['Desa'])) {
                continue;
            }
            $identitas = implode('|', [$p['Kabupaten'], $p['Kecamatan'], $p['Desa']]);
            if ($z->kode === 'DS-'.strtoupper(substr(hash('sha256', $identitas), 0, 12))) {
                DB::table('zona')->where('id', $z->id)->update(['jenis_wilayah' => 'desa', 'kabupaten' => $p['Kabupaten'], 'kecamatan' => $p['Kecamatan']]);
            }
        }

        Schema::create('zona_wisata', function (Blueprint $t) {
            $t->id();
            $t->string('kode', 40)->unique();
            $t->string('nama');
            $t->text('deskripsi')->nullable();
            $t->json('poligon_geojson')->nullable();
            $t->string('sumber_geografi');
            $t->char('versi_dataset', 64)->nullable();
            $t->string('status_verifikasi', 32)->default('belum_diverifikasi');
            $t->boolean('aktif')->default(false);
            $t->timestamps();
        });
        Schema::create('desa_zona_wisata', function (Blueprint $t) {
            $t->foreignId('desa_id')->constrained('zona')->restrictOnDelete();
            $t->foreignId('zona_wisata_id')->constrained('zona_wisata')->restrictOnDelete();
            $t->primary(['desa_id', 'zona_wisata_id']);
        });
        Schema::create('riwayat_kebakaran', function (Blueprint $t) {
            $t->id();
            $t->string('kode')->unique();
            $t->dateTime('waktu_kejadian')->index();
            $t->string('lokasi');
            $t->foreignId('desa_id')->nullable()->constrained('zona')->restrictOnDelete();
            $t->decimal('latitude', 10, 7)->nullable();
            $t->decimal('longitude', 10, 7)->nullable();
            $t->json('geometri')->nullable();
            $t->text('sumber');
            $t->string('status_verifikasi', 32)->default('belum_diverifikasi');
            $t->decimal('luas_ha', 14, 4)->nullable();
            $t->text('catatan')->nullable();
            $t->timestamps();
        });
        Schema::table('laporan_asap', function (Blueprint $t) {
            $t->string('status_lokasi', 32)->nullable();
            $t->boolean('lokasi_tidak_pasti')->nullable();
        });
        $this->lokasiOpsional(true);
        Schema::create('laporan_zona_wisata', function (Blueprint $t) {
            $t->foreignId('laporan_id')->constrained('laporan_asap')->restrictOnDelete();
            $t->foreignId('zona_wisata_id')->constrained('zona_wisata')->restrictOnDelete();
            $t->boolean('tidak_pasti');
            $t->primary(['laporan_id', 'zona_wisata_id']);
        });
    }

    private function lokasiOpsional(bool $opsional): void
    {
        Schema::table('laporan_asap', fn (Blueprint $t) => $t->dropForeign(['zona_id']));
        Schema::table('laporan_asap', fn (Blueprint $t) => $t->unsignedBigInteger('zona_id')->nullable($opsional)->change());
        Schema::table('laporan_asap', function (Blueprint $t) use ($opsional) {
            $t->foreign('zona_id')->references('id')->on('zona')->onDelete($opsional ? 'restrict' : 'cascade');
        });
    }

    public function down(): void
    {
        if (DB::table('laporan_asap')->whereNull('zona_id')->orWhereNotNull('status_lokasi')->exists()
            || DB::table('riwayat_kebakaran')->exists() || DB::table('zona_wisata')->exists()) {
            throw new RuntimeException('Ada data Phase 2. Hentikan rollback dan gunakan pemulihan dari cadangan setelah rekonsiliasi.');
        }
        Schema::drop('laporan_zona_wisata');
        $this->lokasiOpsional(false);
        Schema::table('laporan_asap', fn (Blueprint $t) => $t->dropColumn(['status_lokasi', 'lokasi_tidak_pasti']));
        Schema::drop('riwayat_kebakaran');
        Schema::drop('desa_zona_wisata');
        Schema::drop('zona_wisata');
        Schema::table('zona', function (Blueprint $t) {
            $t->dropIndex(['jenis_wilayah']);
            $t->dropUnique(['id_sumber']);
            $t->dropColumn(['jenis_wilayah', 'kabupaten', 'kecamatan', 'id_sumber', 'sumber_geografi', 'versi_dataset', 'diimpor_pada']);
        });
    }
};
