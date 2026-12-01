<?php

namespace App\Services;

use App\Models\Angsuran;
use App\Models\Pinjaman;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AngsuranService
{
    /**
     * Membuat seluruh jadwal angsuran (bunga flat) saat pinjaman dicairkan.
     * Semua hitungan memakai satuan sen (integer) agar tidak ada selisih pembulatan.
     */
    public function generate(Pinjaman $pinjaman): void
    {
        DB::transaction(function () use ($pinjaman) {
            $data = Pinjaman::whereKey($pinjaman->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($data->status !== 'disetujui') {
                throw ValidationException::withMessages([
                    'status' => 'Pinjaman harus disetujui sebelum pencairan.',
                ]);
            }

            if ((float) $data->jumlah_disetujui <= 0) {
                throw ValidationException::withMessages([
                    'jumlah_disetujui' => 'Jumlah pinjaman tidak valid.',
                ]);
            }

            if ($data->angsurans()->exists()) {
                throw ValidationException::withMessages([
                    'angsuran' => 'Jadwal angsuran sudah pernah dibuat.',
                ]);
            }

            $jumlah = (int) round((float) $data->jumlah_disetujui * 100);
            $tenor = (int) $data->tenor_bulan;
            $bungaTahunan = (float) $data->bunga_persen;

            // Bunga flat per bulan (sen)
            $bunga = (int) round($jumlah * $bungaTahunan / 100 / 12);

            // Pokok per bulan (sen); sisa pembulatan masuk ke angsuran terakhir
            $pokokDasar = intdiv($jumlah, $tenor);
            $sisaPokok = $jumlah;

            // Angsuran pertama jatuh tempo satu bulan setelah pencairan
            $tanggalAwal = now()->startOfDay();

            for ($i = 1; $i <= $tenor; $i++) {
                $pokok = $i === $tenor ? $sisaPokok : $pokokDasar;
                $sisaPokok -= $pokok;

                $total = $pokok + $bunga;

                Angsuran::create([
                    'pinjaman_id' => $data->id,
                    'angsuran_ke' => $i,
                    'jatuh_tempo' => $tanggalAwal->copy()->addMonthsNoOverflow($i),
                    'pokok' => $this->rupiah($pokok),
                    'bunga' => $this->rupiah($bunga),
                    'total_tagihan' => $this->rupiah($total),
                    'total_dibayar' => 0,
                    'status' => 'belum_bayar',
                ]);
            }
        });
    }

    // Sen -> string desimal "12345.67" (aman dari noise floating point)
    private function rupiah(int $sen): string
    {
        return number_format($sen / 100, 2, '.', '');
    }
}