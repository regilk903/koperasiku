<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('simpanans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_id')->constrained('anggotas')->restrictOnDelete();
            $table->string('kode_transaksi', 40)->unique();
            $table->string('jenis_simpanan'); // pokok, wajib, sukarela
            $table->decimal('jumlah', 15, 2);
            $table->date('tanggal');
            $table->text('keterangan')->nullable();
            $table->string('status', 20)->default('menunggu'); // menunggu, terverifikasi, ditolak, dibatalkan
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diverifikasi_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diverifikasi_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->timestamps();

            $table->index(['status', 'jenis_simpanan']);
            $table->index(['anggota_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('simpanans');
    }
};