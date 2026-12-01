<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // angsurans dulu karena punya foreign key ke pinjamans
        Schema::dropIfExists('angsurans');
        Schema::dropIfExists('pinjamans');

        Schema::create('pinjamans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('anggota_id')->constrained('anggotas')->restrictOnDelete();

            $table->decimal('jumlah_pengajuan', 15, 2);
            $table->decimal('jumlah_disetujui', 15, 2)->nullable();
            $table->decimal('bunga_persen', 5, 2)->default(0);
            $table->unsignedSmallInteger('tenor_bulan');
            $table->text('tujuan');

            $table->string('status', 20)->default('diajukan');

            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('approved_at')->nullable();
            $table->text('catatan_persetujuan')->nullable();

            $table->timestamp('disbursed_at')->nullable();
            $table->timestamp('lunas_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'anggota_id']);
        });

        // Tabel angsuran dibuat ulang (kosong) agar relasinya tetap valid untuk modul berikutnya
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