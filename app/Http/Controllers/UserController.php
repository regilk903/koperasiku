<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    private const ROLES = ['admin', 'pengurus', 'user'];

    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->filled('search'), function ($query) use ($request) {
                $keyword = $request->search;
                $query->where(function ($q) use ($keyword) {
                    $q->where('name', 'like', "%{$keyword}%")
                      ->orWhere('email', 'like', "%{$keyword}%");
                });
            })
            ->when($request->filled('role'), function ($query) use ($request) {
                $query->where('role', $request->role);
            })
            ->orderBy('name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create', [
            'anggotas' => $this->anggotaTersedia(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', Rule::in(self::ROLES)],
            'anggota_id' => $this->aturanAnggota($request),
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ], $this->pesan());

        $user = User::create([
            'name' => $data['name'],
            'email' => $data['email'],
            'password' => $data['password'],
        ]);

        $user->role = $data['role'];
        $user->is_active = (bool) $data['is_active'];
        $user->anggota_id = $data['role'] === 'user' ? ($data['anggota_id'] ?? null) : null;
        $user->save();

        return redirect()
            ->route('users.index')
            ->with('success', 'User berhasil ditambahkan.');
    }

    public function show(User $user)
    {
        $user->load('anggota');

        return view('users.show', compact('user'));
    }

    public function edit(User $user)
    {
        return view('users.edit', [
            'user' => $user,
            'anggotas' => $this->anggotaTersedia($user),
        ]);
    }

    public function update(Request $request, User $user)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'email',
                'max:255',
                Rule::unique('users', 'email')->ignore($user->id),
            ],
            'role' => ['required', Rule::in(self::ROLES)],
            'anggota_id' => $this->aturanAnggota($request, $user),
            'password' => ['nullable', 'string', 'min:8', 'confirmed'],
            'is_active' => ['required', 'boolean'],
        ], $this->pesan());

        $demotingLastAdmin =
            $user->role === 'admin'
            && $user->is_active
            && ($data['role'] !== 'admin' || ! (bool) $data['is_active']);

        if ($demotingLastAdmin) {
            $otherActiveAdmins = User::where('role', 'admin')
                ->where('is_active', true)
                ->whereKeyNot($user->id)
                ->exists();

            if (! $otherActiveAdmins) {
                return back()
                    ->withInput($request->except('password', 'password_confirmation'))
                    ->withErrors([
                        'role' => 'Tidak dapat menonaktifkan atau menurunkan role admin terakhir.',
                    ]);
            }
        }

        $user->name = $data['name'];
        $user->email = $data['email'];
        $user->role = $data['role'];
        $user->is_active = (bool) $data['is_active'];
        $user->anggota_id = $data['role'] === 'user' ? ($data['anggota_id'] ?? null) : null;

        if (! empty($data['password'])) {
            $user->password = $data['password'];
        }

        $user->save();

        if ($request->user()->is($user) && ! $user->is_active) {
            auth()->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')
                ->with('success', 'Akun dinonaktifkan dan Anda telah logout.');
        }

        return redirect()
            ->route('users.index')
            ->with('success', 'Data user berhasil diperbarui.');
    }

    public function destroy(Request $request, User $user)
    {
        if ($request->user()->is($user)) {
            return back()->with('error', 'Anda tidak dapat menghapus akun sendiri.');
        }

        if (
            $user->role === 'admin'
            && $user->is_active
            && ! User::where('role', 'admin')
                ->where('is_active', true)
                ->whereKeyNot($user->id)
                ->exists()
        ) {
            return back()->with('error', 'Admin terakhir tidak boleh dihapus.');
        }

        if (
            $user->simpananDibuat()->exists()
            || $user->simpananDiverifikasi()->exists()
        ) {
            return back()->with(
                'error',
                'User memiliki riwayat transaksi. Nonaktifkan akun, jangan hapus.'
            );
        }

        $user->delete();

        return redirect()
            ->route('users.index')
            ->with('success', 'User berhasil dihapus.');
    }

    /**
     * Anggota yang belum punya akun (plus anggota milik user yang sedang diedit).
     */
    private function anggotaTersedia(?User $user = null)
    {
        $dipakai = User::whereNotNull('anggota_id')
            ->when($user, fn ($q) => $q->whereKeyNot($user->id))
            ->pluck('anggota_id');

        return Anggota::whereNotIn('id', $dipakai)
            ->orderBy('nama_anggota')
            ->get(['id', 'nomor_anggota', 'nama_anggota']);
    }

    /**
     * Role "user" wajib terhubung ke satu anggota yang belum dipakai akun lain.
     */
    private function aturanAnggota(Request $request, ?User $user = null): array
    {
        return [
            Rule::requiredIf($request->input('role') === 'user'),
            'nullable',
            'exists:anggotas,id',
            Rule::unique('users', 'anggota_id')->ignore($user?->id),
        ];
    }

    private function pesan(): array
    {
        return [
            'anggota_id.required' => 'Pilih anggota yang terhubung dengan akun ini.',
            'anggota_id.unique' => 'Anggota ini sudah terhubung dengan akun lain.',
            'anggota_id.exists' => 'Anggota yang dipilih tidak ditemukan.',
        ];
    }
}