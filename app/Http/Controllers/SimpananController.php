<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\Simpanan;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class SimpananController extends Controller
{
    private const JENIS = ['pokok', 'wajib', 'sukarela'];

    public function index(Request $request)
    {
        $simpanans = Simpanan::with(['anggota', 'pembuat'])
            ->when($request->filled('search'), function ($q) use ($request) {
                $keyword = $request->search;
                $q->where(function ($sub) use ($keyword) {
                    $sub->where('kode_transaksi', 'like', "%{$keyword}%")
                        ->orWhereHas('anggota', function ($a) use ($keyword) {
                            $a->where('nama_anggota', 'like', "%{$keyword}%")
                              ->orWhere('nomor_anggota', 'like', "%{$keyword}%");
                        });
                });
            })
            ->when($request->filled('jenis'), fn ($q) => $q->where('jenis_simpanan', $request->jenis))
            ->when($request->filled('status'), fn ($q) => $q->where('status', $request->status))
            ->when($request->filled('dari'), fn ($q) => $q->whereDate('tanggal', '>=', $request->dari))
            ->when($request->filled('sampai'), fn ($q) => $q->whereDate('tanggal', '<=', $request->sampai))
            ->latest('id')
            ->paginate(10)
            ->withQueryString();

        // Rekap resmi: hanya transaksi terverifikasi, tidak terpengaruh filter tabel
        $rekap = Simpanan::where('status', 'terverifikasi')
            ->selectRaw('jenis_simpanan, SUM(jumlah) as total')
            ->groupBy('jenis_simpanan')
            ->pluck('total', 'jenis_simpanan');

        return view('simpanan.index', compact('simpanans', 'rekap'));
    }

    public function create()
    {
        $anggotas = Anggota::orderBy('nama_anggota')->get();
        return view('simpanan.create', compact('anggotas'));
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        $simpanan = Simpanan::create($validated + [
            'kode_transaksi' => 'SMP-' . now()->format('YmdHis') . '-' . Str::upper(Str::random(5)),
            'status' => 'menunggu',
            'dibuat_oleh' => $request->user()->id,
        ]);

        return redirect()
            ->route('simpanan.show', $simpanan)
            ->with('success', 'Transaksi dicatat dan menunggu verifikasi.');
    }

    public function show(Simpanan $simpanan)
    {
        $simpanan->load(['anggota', 'pembuat', 'verifikator']);
        return view('simpanan.show', compact('simpanan'));
    }

    public function edit(Simpanan $simpanan)
    {
        abort_unless($simpanan->status === 'menunggu', 403,
            'Hanya transaksi yang menunggu verifikasi yang dapat diedit.');

        $anggotas = Anggota::orderBy('nama_anggota')->get();
        return view('simpanan.edit', compact('simpanan', 'anggotas'));
    }

    public function update(Request $request, Simpanan $simpanan)
    {
        abort_unless($simpanan->status === 'menunggu', 403,
            'Transaksi yang sudah diproses tidak dapat diedit.');

        $validated = $request->validate($this->rules());

        DB::transaction(function () use ($simpanan, $validated) {
            $locked = Simpanan::whereKey($simpanan->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'menunggu', 403, 'Status transaksi sudah berubah.');
            $locked->update($validated);
        });

        return redirect()
            ->route('simpanan.show', $simpanan)
            ->with('success', 'Transaksi berhasil diperbarui.');
    }

    // Tidak menghapus baris: hanya mengubah status agar jejak transaksi tetap ada
    public function destroy(Simpanan $simpanan)
    {
        DB::transaction(function () use ($simpanan) {
            $locked = Simpanan::whereKey($simpanan->id)->lockForUpdate()->firstOrFail();
            abort_unless($locked->status === 'menunggu', 403,
                'Hanya transaksi menunggu yang dapat dibatalkan.');
            $locked->update(['status' => 'dibatalkan']);
        });

        return redirect()
            ->route('simpanan.index')
            ->with('success', 'Transaksi berhasil dibatalkan.');
    }

    public function verifikasi(Request $request, Simpanan $simpanan)
    {
        DB::transaction(function () use ($simpanan, $request) {
            $trx = Simpanan::whereKey($simpanan->id)->lockForUpdate()->firstOrFail();
            abort_unless($trx->status === 'menunggu', 422, 'Transaksi sudah pernah diproses.');

            $trx->update([
                'status' => 'terverifikasi',
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_pada' => now(),
                'alasan_penolakan' => null,
            ]);
        });

        return redirect()
            ->route('simpanan.show', $simpanan)
            ->with('success', 'Transaksi berhasil diverifikasi.');
    }

    public function tolak(Request $request, Simpanan $simpanan)
    {
        $validated = $request->validate([
            'alasan_penolakan' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        DB::transaction(function () use ($simpanan, $validated, $request) {
            $trx = Simpanan::whereKey($simpanan->id)->lockForUpdate()->firstOrFail();
            abort_unless($trx->status === 'menunggu', 422, 'Transaksi sudah pernah diproses.');

            $trx->update([
                'status' => 'ditolak',
                'diverifikasi_oleh' => $request->user()->id,
                'diverifikasi_pada' => now(),
                'alasan_penolakan' => $validated['alasan_penolakan'],
            ]);
        });

        return redirect()
            ->route('simpanan.show', $simpanan)
            ->with('success', 'Transaksi ditolak.');
    }

    private function rules(): array
    {
        return [
            'anggota_id' => ['required', 'exists:anggotas,id'],
            'jenis_simpanan' => ['required', Rule::in(self::JENIS)],
            'jumlah' => ['required', 'numeric', 'gt:0', 'max:9999999999999'],
            'tanggal' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:2000'],
        ];
    }
}