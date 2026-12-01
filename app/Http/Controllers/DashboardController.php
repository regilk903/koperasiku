<?php

namespace App\Http\Controllers;

use App\Support\RingkasanAnggota;

use App\Models\Anggota;
use App\Models\Angsuran;
use App\Models\Pinjaman;
use App\Models\Simpanan;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
                $user = $request->user();

        if ($user->role === 'user') {
            $anggota = $user->anggota;
            $ringkasan = $anggota ? RingkasanAnggota::untuk($anggota->id) : null;
            $simpananTerbaru = $anggota
                ? Simpanan::where('anggota_id', $anggota->id)->latest('tanggal')->latest('id')->limit(5)->get()
                : collect();

            return view('dashboard-user', compact('anggota', 'ringkasan', 'simpananTerbaru'));
        }

        $lihatKeuangan = in_array($user->role, ['admin', 'pengurus'], true);

        $data = [
            'lihatKeuangan' => $lihatKeuangan,
            'totalAnggota'  => Anggota::count(),
            'totalUser'     => $user->role === 'admin' ? User::count() : null,
        ];

        if (! $lihatKeuangan) {
            return view('dashboard', $data);
        }

        // ===== Simpanan per jenis (terverifikasi) =====
        $jenis = ['Pokok' => 0.0, 'Wajib' => 0.0, 'Sukarela' => 0.0];
        $rows = DB::table('simpanans')
            ->where('status', 'terverifikasi')
            ->selectRaw('jenis_simpanan, SUM(jumlah) AS t')
            ->groupBy('jenis_simpanan')
            ->get();

        foreach ($rows as $r) {
            $k = ucfirst(strtolower(trim(preg_replace('/^simpanan\s*/i', '', (string) $r->jenis_simpanan))));
            $jenis[$k] = ($jenis[$k] ?? 0) + (float) $r->t;
        }
        $totalSimpanan = array_sum($jenis);

        // ===== Pinjaman =====
        $statusList = ['diajukan', 'disetujui', 'dicairkan', 'lunas', 'ditolak', 'dibatalkan'];
        $perStatus = DB::table('pinjamans')
            ->selectRaw('status, COUNT(*) AS n')
            ->groupBy('status')
            ->pluck('n', 'status');

        $statusPinjaman = [];
        foreach ($statusList as $st) {
            $statusPinjaman[ucfirst($st)] = (int) ($perStatus[$st] ?? 0);
        }

        $berjalan = DB::table('pinjamans')
            ->where('status', 'dicairkan')
            ->selectRaw('COUNT(*) AS n, COALESCE(SUM(COALESCE(jumlah_disetujui, jumlah_pengajuan)), 0) AS t')
            ->first();

        $sisaPiutang = (float) DB::table('angsurans')
            ->join('pinjamans', 'pinjamans.id', '=', 'angsurans.pinjaman_id')
            ->where('pinjamans.status', 'dicairkan')
            ->sum(DB::raw('angsurans.total_tagihan - angsurans.total_dibayar'));

        // ===== Perlu tindakan =====
        $menungguSimpanan = Simpanan::where('status', 'menunggu')->count();
        $menungguPinjaman = Pinjaman::where('status', 'diajukan')->count();
        $menungguCair     = Pinjaman::where('status', 'disetujui')->count();
        $tunggakanCount   = Angsuran::whereIn('status', ['belum_bayar', 'sebagian'])
            ->whereDate('jatuh_tempo', '<', today())
            ->count();

        // ===== Tren 6 bulan: simpanan vs angsuran =====
        $namaBulan = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];
        $mulai = now()->startOfMonth()->subMonths(5);

        $labels = [];
        $simp = [];
        $angs = [];
        for ($i = 0; $i < 6; $i++) {
            $m = $mulai->copy()->addMonths($i);
            $key = $m->format('Y-m');
            $labels[] = $namaBulan[$m->month - 1] . ' ' . $m->format('y');
            $simp[$key] = 0.0;
            $angs[$key] = 0.0;
        }

        $simpananRows = DB::table('simpanans')
            ->where('status', 'terverifikasi')
            ->whereDate('tanggal', '>=', $mulai->toDateString())
            ->get(['tanggal', 'jumlah']);
        foreach ($simpananRows as $r) {
            $key = \Carbon\Carbon::parse($r->tanggal)->format('Y-m');
            if (isset($simp[$key])) {
                $simp[$key] += (float) $r->jumlah;
            }
        }

        $bayarRows = DB::table('pembayaran_angsurans')
            ->whereDate('tanggal_bayar', '>=', $mulai->toDateString())
            ->get(['tanggal_bayar', 'jumlah_bayar']);
        foreach ($bayarRows as $r) {
            $key = \Carbon\Carbon::parse($r->tanggal_bayar)->format('Y-m');
            if (isset($angs[$key])) {
                $angs[$key] += (float) $r->jumlah_bayar;
            }
        }

        $tren = [
            'labels'   => $labels,
            'simpanan' => array_values($simp),
            'angsuran' => array_values($angs),
        ];

        // ===== Daftar =====
        $jatuhTempo = Angsuran::with('pinjaman.anggota')
            ->whereIn('status', ['belum_bayar', 'sebagian'])
            ->whereDate('jatuh_tempo', '<=', today()->addDays(7))
            ->orderBy('jatuh_tempo')
            ->limit(6)
            ->get();

        $simpananTerbaru = Simpanan::with('anggota')->latest('id')->limit(5)->get();
        $anggotaBaru = Anggota::latest('id')->limit(5)->get();

        return view('dashboard', $data + compact(
            'jenis', 'totalSimpanan', 'statusPinjaman', 'berjalan', 'sisaPiutang',
            'menungguSimpanan', 'menungguPinjaman', 'menungguCair', 'tunggakanCount',
            'tren', 'jatuhTempo', 'simpananTerbaru', 'anggotaBaru'
        ));
    }
}