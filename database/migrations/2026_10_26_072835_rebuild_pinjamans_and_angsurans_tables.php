<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Kedua tabel masih kosong, jadi aman dibuat ulang (angsurans dulu karena FK)
        Schema::dropIfExists('angsurans');
        Schema::dropIfExists('pinjamans');

        Schema::create('pinjamans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_id')->constrained('anggotas')->restrictOnDelete();
            $table->string('kode_pinjaman', 40)->unique();
            $table->decimal('jumlah_pinjaman', 15, 2);
            $table->decimal('bunga', 5, 2);                 // persen per bulan, flat
            $table->unsignedSmallInteger('lama_angsuran');  // bulan
            $table->decimal('total_tagihan', 15, 2);        // pokok + total bunga
            $table->decimal('angsuran_per_bulan', 15, 2);
            $table->date('tanggal_pinjam');
            $table->text('keterangan')->nullable();
            $table->string('status', 20)->default('menunggu'); // menunggu, disetujui, ditolak, lunas, dibatalkan
            $table->foreignId('dibuat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('diputuskan_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('diputuskan_pada')->nullable();
            $table->text('alasan_penolakan')->nullable();
            $table->timestamps();

            $table->index(['status', 'anggota_id']);
        });

        Schema::create('angsurans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('pinjaman_id')->constrained('pinjamans')->restrictOnDelete();
            $table->unsignedSmallInteger('angsuran_ke');
            $table->date('tanggal_angsuran');
            $table->decimal('jumlah_angsuran', 15, 2);
            $table->decimal('sisa_pinjaman', 15, 2);
            $table->foreignId('dicatat_oleh')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['pinjaman_id', 'angsuran_ke']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('angsurans');
        Schema::dropIfExists('pinjamans');
    }
};