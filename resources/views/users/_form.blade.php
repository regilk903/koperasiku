@php
    $u = $user ?? null;
    $isEdit = $u !== null;
@endphp

<div class="row">
    <div class="col-md-6 form-group">
        <label>Nama</label>
        <input type="text" name="name" value="{{ old('name', $u?->name) }}" required
               class="form-control @error('name') is-invalid @enderror">
        @error('name') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>

    <div class="col-md-6 form-group">
        <label>Email</label>
        <input type="email" name="email" value="{{ old('email', $u?->email) }}" required
               class="form-control @error('email') is-invalid @enderror">
        @error('email') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>

    <div class="col-md-6 form-group">
        <label>Role</label>
        <select name="role" id="role-select" required class="form-control @error('role') is-invalid @enderror">
            <option value="">-- Pilih role --</option>
            @foreach(['admin' => 'Admin', 'pengurus' => 'Pengurus', 'user' => 'User (Anggota)'] as $key => $label)
                <option value="{{ $key }}" @selected(old('role', $u?->role ?? 'user') === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('role') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>

    <div class="col-md-6 form-group">
        <label>Status Akun</label>
        <select name="is_active" required class="form-control @error('is_active') is-invalid @enderror">
            <option value="1" @selected((string) old('is_active', $u ? (int) $u->is_active : 1) === '1')>Aktif</option>
            <option value="0" @selected((string) old('is_active', $u ? (int) $u->is_active : 1) === '0')>Nonaktif</option>
        </select>
        @error('is_active') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>

    <div class="col-md-12 form-group" id="box-anggota">
        <label>Terhubung ke Anggota <small class="text-muted">(wajib untuk role User)</small></label>
        <select name="anggota_id" class="form-control @error('anggota_id') is-invalid @enderror">
            <option value="">-- Pilih anggota --</option>
            @foreach(($anggotas ?? []) as $a)
                <option value="{{ $a->id }}" @selected((string) old('anggota_id', $u?->anggota_id) === (string) $a->id)>
                    {{ $a->nomor_anggota }} — {{ $a->nama_anggota }}
                </option>
            @endforeach
        </select>
        @error('anggota_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
        <small class="text-muted">Akun User hanya bisa melihat simpanan, pinjaman, dan angsuran milik anggota ini. Satu anggota hanya boleh punya satu akun.</small>
    </div>

    <div class="col-md-6 form-group">
        <label>Password @if($isEdit)<small class="text-muted">(kosongkan jika tidak diubah)</small>@endif</label>
        <input type="password" name="password" autocomplete="new-password" @required(! $isEdit)
               class="form-control @error('password') is-invalid @enderror">
        @error('password') <span class="invalid-feedback">{{ $message }}</span> @enderror
        <small class="text-muted">Minimal 8 karakter.</small>
    </div>

    <div class="col-md-6 form-group">
        <label>Konfirmasi Password</label>
        <input type="password" name="password_confirmation" autocomplete="new-password" @required(! $isEdit)
               class="form-control">
    </div>
</div>

<button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
<a href="{{ route('users.index') }}" class="btn btn-secondary">Batal</a>

@push('scripts')
<script>
    (function () {
        var role = document.getElementById('role-select');
        var box = document.getElementById('box-anggota');
        if (!role || !box) return;
        function tampil() { box.style.display = role.value === 'user' ? '' : 'none'; }
        role.addEventListener('change', tampil);
        tampil();
    })();
</script>
@endpush