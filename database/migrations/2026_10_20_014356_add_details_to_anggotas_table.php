<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggotas', function (Blueprint $table) {
            if (!Schema::hasColumn('anggotas', 'nomor_anggota')) {
                $table->string('nomor_anggota')->unique()->nullable();
            }
            if (!Schema::hasColumn('anggotas', 'nama')) {
                $table->string('nama')->nullable();
            }
            if (!Schema::hasColumn('anggotas', 'nik')) {
                $table->string('nik', 20)->nullable();
            }
            if (!Schema::hasColumn('anggotas', 'alamat')) {
                $table->text('alamat')->nullable();
            }
            if (!Schema::hasColumn('anggotas', 'telepon')) {
                $table->string('telepon', 15)->nullable();
            }
            if (!Schema::hasColumn('anggotas', 'tanggal_bergabung')) {
                $table->date('tanggal_bergabung')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('anggotas', function (Blueprint $table) {
            $table->dropColumn(['nomor_anggota', 'nama', 'nik', 'alamat', 'telepon', 'tanggal_bergabung']);
        });
    }
};