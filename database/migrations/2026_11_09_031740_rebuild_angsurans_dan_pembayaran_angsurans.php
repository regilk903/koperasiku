<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Tabel angsurans lama (modul sebelumnya) masih kosong, jadi aman dibuat ulang.
        // pembayaran_angsurans dihapus dulu karena punya foreign key ke angsurans.
        Schema::dropIfExists('pembayaran_angsurans');
        Schema::dropIfExists('angsurans');

        Schema::create('angsurans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('pinjaman_id')
                ->constrained('pinjamans')
                ->restrictOnDelete();

            $table->unsignedSmallInteger('angsuran_ke');
            $table->date('jatuh_tempo');

            $table->decimal('pokok', 15, 2);
            $table->decimal('bunga', 15, 2);
            $table->decimal('total_tagihan', 15, 2);
            $table->decimal('total_dibayar', 15, 2)->default(0);

            $table->string('status', 20)->default('belum_bayar'); // belum_bayar, sebagian, lunas
            $table->timestamp('paid_at')->nullable();

            $table->timestamps();

            $table->unique(['pinjaman_id', 'angsuran_ke']);
            $table->index(['status', 'jatuh_tempo']);
        });

        Schema::create('pembayaran_angsurans', function (Blueprint $table) {
            $table->id();

            $table->foreignId('angsuran_id')
                ->constrained('angsurans')
                ->restrictOnDelete();

            $table->string('kode_pembayaran', 50)->unique();
            $table->date('tanggal_bayar');
            $table->decimal('jumlah_bayar', 15, 2);

            $table->foreignId('dibayar_oleh')
                ->nullable()
                ->constrained('users')
                ->nullOnDelete();

            $table->text('keterangan')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pembayaran_angsurans');
        Schema::dropIfExists('angsurans');
    }
};