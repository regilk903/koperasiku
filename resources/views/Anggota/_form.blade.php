@php $a = $anggota ?? null; @endphp
<div class="row">
    <div class="col-md-6 form-group">
        <label>Nomor Anggota</label>
        <input type="text" name="nomor_anggota" value="{{ old('nomor_anggota', $a?->nomor_anggota) }}"
               class="form-control @error('nomor_anggota') is-invalid @enderror" required>
        @error('nomor_anggota') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-md-6 form-group">
        <label>Nama Lengkap</label>
        <input type="text" name="nama_anggota" value="{{ old('nama_anggota', $a?->nama_anggota) }}"
               class="form-control @error('nama_anggota') is-invalid @enderror" required>
        @error('nama_anggota') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-md-6 form-group">
        <label>NIK</label>
        <input type="text" name="nik" maxlength="16" value="{{ old('nik', $a?->nik) }}"
               class="form-control @error('nik') is-invalid @enderror">
        @error('nik') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-md-6 form-group">
        <label>Jenis Kelamin</label>
        <select name="jenis_kelamin" class="form-control @error('jenis_kelamin') is-invalid @enderror" required>
            <option value="">-- Pilih --</option>
            <option value="Laki-laki" @selected(old('jenis_kelamin', $a?->jenis_kelamin) === 'Laki-laki')>Laki-laki</option>
            <option value="Perempuan" @selected(old('jenis_kelamin', $a?->jenis_kelamin) === 'Perempuan')>Perempuan</option>
        </select>
        @error('jenis_kelamin') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-md-6 form-group">
        <label>No. Telepon</label>
        <input type="text" name="telepon" value="{{ old('telepon', $a?->telepon) }}"
               class="form-control @error('telepon') is-invalid @enderror">
        @error('telepon') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-md-6 form-group">
        <label>Tanggal Bergabung</label>
        <input type="date" name="tanggal_bergabung"
               value="{{ old('tanggal_bergabung', $a?->tanggal_bergabung ? \Illuminate\Support\Carbon::parse($a->tanggal_bergabung)->format('Y-m-d') : now()->toDateString()) }}"
               class="form-control @error('tanggal_bergabung') is-invalid @enderror" required>
        @error('tanggal_bergabung') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-md-6 form-group">
        <label>Status</label>
        <select name="status" class="form-control @error('status') is-invalid @enderror" required>
            <option value="aktif" @selected(old('status', $a?->status ?? 'aktif') === 'aktif')>Aktif</option>
            <option value="nonaktif" @selected(old('status', $a?->status ?? 'aktif') === 'nonaktif')>Nonaktif</option>
        </select>
        @error('status') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-12 form-group">
        <label>Alamat</label>
        <textarea name="alamat" rows="3" class="form-control @error('alamat') is-invalid @enderror">{{ old('alamat', $a?->alamat) }}</textarea>
        @error('alamat') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
</div>
<button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
<a href="{{ route('anggota.index') }}" class="btn btn-secondary">Batal</a>