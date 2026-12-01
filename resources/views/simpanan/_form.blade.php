@php $s = $simpanan ?? null; @endphp
<div class="row">
    <div class="col-md-6 form-group">
        <label>Anggota</label>
        <select name="anggota_id" required class="form-control @error('anggota_id') is-invalid @enderror">
            <option value="">-- Pilih anggota --</option>
            @foreach($anggotas as $a)
                <option value="{{ $a->id }}" @selected((string) old('anggota_id', $s?->anggota_id) === (string) $a->id)>
                    {{ $a->nomor_anggota }} — {{ $a->nama_anggota }}
                </option>
            @endforeach
        </select>
        @error('anggota_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-md-6 form-group">
        <label>Jenis Simpanan</label>
        <select name="jenis_simpanan" required class="form-control @error('jenis_simpanan') is-invalid @enderror">
            <option value="">-- Pilih jenis --</option>
            @foreach(['pokok' => 'Simpanan Pokok', 'wajib' => 'Simpanan Wajib', 'sukarela' => 'Simpanan Sukarela'] as $key => $label)
                <option value="{{ $key }}" @selected(old('jenis_simpanan', $s?->jenis_simpanan) === $key)>{{ $label }}</option>
            @endforeach
        </select>
        @error('jenis_simpanan') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-md-6 form-group">
        <label>Jumlah (Rp)</label>
        <input type="number" name="jumlah" min="1" step="0.01" required value="{{ old('jumlah', $s?->jumlah) }}"
               class="form-control @error('jumlah') is-invalid @enderror">
        @error('jumlah') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-md-6 form-group">
        <label>Tanggal Transaksi</label>
        <input type="date" name="tanggal" required max="{{ now()->toDateString() }}"
               value="{{ old('tanggal', $s ? $s->tanggal->format('Y-m-d') : now()->toDateString()) }}"
               class="form-control @error('tanggal') is-invalid @enderror">
        @error('tanggal') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
    <div class="col-12 form-group">
        <label>Keterangan</label>
        <textarea name="keterangan" rows="3" class="form-control @error('keterangan') is-invalid @enderror"
                  placeholder="Contoh: Simpanan wajib bulan Oktober">{{ old('keterangan', $s?->keterangan) }}</textarea>
        @error('keterangan') <span class="invalid-feedback">{{ $message }}</span> @enderror
    </div>
</div>
<button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan Transaksi</button>
<a href="{{ route('simpanan.index') }}" class="btn btn-secondary">Batal</a>