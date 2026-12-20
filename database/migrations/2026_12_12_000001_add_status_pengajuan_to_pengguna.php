<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::table('pengguna')->exists()) {
            throw new \RuntimeException('Hanya untuk instalasi baru.');
        }

        Schema::table('pengguna', function (Blueprint $table) {
            $table->enum('status_pengajuan', ['pending', 'approved', 'rejected'])->nullable()->index();
        });
    }

    public function down(): void
    {
        Schema::table('pengguna', fn (Blueprint $table) => $table->dropColumn('status_pengajuan'));
    }
};
