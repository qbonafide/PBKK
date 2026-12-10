<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('presensi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('karyawan_id')->constrained('karyawan')->restrictOnDelete();
            $table->date('tanggal')->index();
            $table->dateTime('jam_masuk');
            $table->dateTime('jam_keluar')->nullable();
            $table->enum('status_masuk', ['tepat_waktu', 'terlambat']);
            $table->unsignedSmallInteger('menit_terlambat')->default(0);
            $table->enum('status_keluar', ['normal', 'pulang_cepat'])->nullable();
            $table->string('ip_masuk', 45)->nullable();
            $table->string('ip_keluar', 45)->nullable();
            $table->string('user_agent', 255)->nullable();
            $table->decimal('lat_masuk', 10, 7)->nullable();
            $table->decimal('lng_masuk', 10, 7)->nullable();
            $table->foreignId('dikoreksi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->string('alasan_koreksi', 255)->nullable();
            $table->dateTime('dikoreksi_pada')->nullable();
            $table->timestamps();

            // R-1: satu baris per karyawan per tanggal.
            $table->unique(['karyawan_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('presensi');
    }
};
