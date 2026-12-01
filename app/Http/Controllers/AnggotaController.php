<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use Illuminate\Http\Request;

class AnggotaController extends Controller
{
    public function index(Request $request)
    {
        $lihatLengkap = in_array($request->user()->role, ['admin', 'bendahara'], true);

        $anggotas = Anggota::query()
            ->when($request->filled('search'), function ($query) use ($request, $lihatLengkap) {
                $keyword = $request->search;

                $query->where(function ($q) use ($keyword, $lihatLengkap) {
                    $q->where('nama_anggota', 'like', "%{$keyword}%")
                      ->orWhere('nomor_anggota', 'like', "%{$keyword}%");

                    if ($lihatLengkap) {
                        $q->orWhere('nik', 'like', "%{$keyword}%")
                          ->orWhere('telepon', 'like', "%{$keyword}%");
                    }
                });
            })
            ->orderBy('nama_anggota')
            ->paginate(10)
            ->withQueryString();

        return view('anggota.index', compact('anggotas'));
    }

    public function create()
    {
        return view('anggota.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());

        Anggota::create($validated);

        return redirect()
            ->route('anggota.index')
            ->with('success', 'Data anggota berhasil ditambahkan.');
    }

    public function show(Anggota $anggota)
    {
        $simpanans = $anggota->simpanans()->latest('tanggal')->get();
        $pinjamans = $anggota->pinjamans()->latest('id')->get();
        $totalSimpanan = $anggota->simpanans()->where('status', 'terverifikasi')->sum('jumlah');

        return view('anggota.show', compact('anggota', 'simpanans', 'pinjamans', 'totalSimpanan'));
    }

    public function edit(Anggota $anggota)
    {
        return view('anggota.edit', compact('anggota'));
    }

    public function update(Request $request, Anggota $anggota)
    {
        $validated = $request->validate($this->rules($anggota->id));

        $anggota->update($validated);

        return redirect()
            ->route('anggota.index')
            ->with('success', 'Data anggota berhasil diperbarui.');
    }

    public function destroy(Anggota $anggota)
    {
        // Anggota yang punya riwayat transaksi tidak boleh dihapus
        if ($anggota->simpanans()->exists() || $anggota->pinjamans()->exists()) {
            return redirect()->route('anggota.index')
                ->with('error', 'Anggota memiliki riwayat simpanan/pinjaman, tidak dapat dihapus.');
        }

        $anggota->delete();

        return redirect()->route('anggota.index')
            ->with('success', 'Data anggota berhasil dihapus.');
    }

    private function rules(?int $ignoreId = null): array
    {
        return [
            'nomor_anggota'     => ['required', 'string', 'unique:anggotas,nomor_anggota' . ($ignoreId ? ',' . $ignoreId : '')],
            'nama_anggota'      => ['required', 'string', 'max:255'],
            'jenis_kelamin'     => ['required', 'in:Laki-laki,Perempuan'],
            'nik'               => ['nullable', 'string', 'max:20'],
            'alamat'            => ['nullable', 'string'],
            'telepon'           => ['nullable', 'string', 'max:15'],
            'tanggal_bergabung' => ['required', 'date'],
            'status'            => ['required', 'in:aktif,nonaktif'],
        ];
    }
}