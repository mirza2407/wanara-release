<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('poi_wisata', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 64)->unique();
            $table->string('nama');
            $table->decimal('latitude', 10, 8);
            $table->decimal('longitude', 11, 8);
            $table->text('deskripsi');
            $table->string('sumber');
            $table->string('id_sumber', 191)->unique();
            $table->string('status_verifikasi', 32)->default('belum_diverifikasi');
            $table->boolean('aktif')->default(false);
            $table->index(['aktif', 'status_verifikasi']);
            $table->char('sha256_sumber', 64);
            $table->timestamp('diimpor_pada');
            $table->unsignedInteger('revisi')->default(1);
            $table->timestamps();
        });

        Schema::create('audit_poi_wisata', function (Blueprint $table) {
            $table->id();
            $table->foreignId('poi_id')->constrained('poi_wisata')->restrictOnDelete();
            $table->foreignId('admin_id')->constrained('pengguna')->restrictOnDelete();
            $table->string('aksi', 32);
            $table->string('alasan', 500);
            $table->json('sebelum');
            $table->json('sesudah');
            $table->timestamp('dibuat_pada');
        });
    }

    public function down(): void
    {
        if (DB::table('poi_wisata')->exists() || DB::table('audit_poi_wisata')->exists()) {
            throw new RuntimeException('Rollback dibatalkan untuk melindungi data POI dan riwayat keputusan.');
        }
        Schema::dropIfExists('audit_poi_wisata');
        Schema::dropIfExists('poi_wisata');
    }
};
