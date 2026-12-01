<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pembayaran_angsurans', function (Blueprint $table) {
            $table->decimal('pokok_dibayar', 15, 2)->default(0)->after('jumlah_bayar');
            $table->decimal('bunga_dibayar', 15, 2)->default(0)->after('pokok_dibayar');
        });

        // Rekonsiliasi data lama: bunga dilunasi lebih dulu, sisanya pokok
        foreach (DB::table('angsurans')->get(['id', 'bunga']) as $a) {
            $sisaBunga = (int) round((float) $a->bunga * 100);

            $rows = DB::table('pembayaran_angsurans')
                ->where('angsuran_id', $a->id)
                ->orderBy('id')
                ->get(['id', 'jumlah_bayar']);

            foreach ($rows as $r) {
                $bayar = (int) round((float) $r->jumlah_bayar * 100);
                $bunga = min($bayar, $sisaBunga);
                $sisaBunga -= $bunga;

                DB::table('pembayaran_angsurans')->where('id', $r->id)->update([
                    'bunga_dibayar' => number_format($bunga / 100, 2, '.', ''),
                    'pokok_dibayar' => number_format(($bayar - $bunga) / 100, 2, '.', ''),
                ]);
            }
        }
    }

    public function down(): void
    {
        Schema::table('pembayaran_angsurans', function (Blueprint $table) {
            $table->dropColumn(['pokok_dibayar', 'bunga_dibayar']);
        });
    }
};