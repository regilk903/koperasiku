<?php

namespace App\Support;

use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use Illuminate\Support\Facades\DB;

class RingkasanAnggota
{
    public static function untuk(int $anggotaId): array
    {
        $simpanan = Simpanan::where('anggota_id', $anggotaId);

        $berjalan = Angsuran::whereHas('pinjaman', function ($q) use ($anggotaId) {
            $q->where('anggota_id', $anggotaId)->where('status', 'dicairkan');
        });

        $belumLunas = ['belum_bayar', 'sebagian'];

        return [
            'total_simpanan'   => (float) (clone $simpanan)->where('status', 'terverifikasi')->sum('jumlah'),
            'simpanan_menunggu' => (clone $simpanan)->where('status', 'menunggu')->count(),
            'pinjaman_aktif'   => Pinjaman::where('anggota_id', $anggotaId)->where('status', 'dicairkan')->count(),
            'sisa_tagihan'     => (float) (clone $berjalan)->sum(DB::raw('total_tagihan - total_dibayar')),
            'tunggakan'        => (clone $berjalan)
                ->whereIn('status', $belumLunas)
                ->whereDate('jatuh_tempo', '<', today())
                ->count(),
            'berikutnya'       => (clone $berjalan)
                ->with('pinjaman')
                ->whereIn('status', $belumLunas)
                ->orderBy('jatuh_tempo')
                ->first(),
        ];
    }
}