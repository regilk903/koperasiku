@php $p = $pinjaman ?? null; @endphp

<div class="form-group">
    <label>Nama Anggota <span class="text-danger">*</span></label>
    <select name="anggota_id" class="form-control @error('anggota_id') is-invalid @enderror" required>
        <option value="">-- Pilih Anggota --</option>
        @foreach($anggotas as $anggota)
            <option value="{{ $anggota->id }}" @selected((string) old('anggota_id', $p?->anggota_id) === (string) $anggota->id)>
                {{ $anggota->nomor_anggota }} — {{ $anggota->nama_anggota }}
            </option>
        @endforeach
    </select>
    @error('anggota_id') <span class="invalid-feedback">{{ $message }}</span> @enderror
</div>

<div class="form-group">
    <label>Jumlah Pengajuan (Rp)</label>
    <input type="number" name="jumlah_pengajuan" min="1" step="0.01" required
           class="form-control @error('jumlah_pengajuan') is-invalid @enderror"
           value="{{ old('jumlah_pengajuan', $p?->jumlah_pengajuan) }}">
    @error('jumlah_pengajuan') <span class="invalid-feedback">{{ $message }}</span> @enderror
</div>

<div class="row">
    <div class="col-md-6">
        <div class="form-group">
            <label>Bunga per Tahun (%)</label>
            <input type="number" name="bunga_persen" min="0" max="100" step="0.01" required
                   class="form-control @error('bunga_persen') is-invalid @enderror"
                   value="{{ old('bunga_persen', $p?->bunga_persen ?? 0) }}">
            @error('bunga_persen') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
    </div>
    <div class="col-md-6">
        <div class="form-group">
            <label>Tenor (Bulan)</label>
            <input type="number" name="tenor_bulan" min="1" max="120" required
                   class="form-control @error('tenor_bulan') is-invalid @enderror"
                   value="{{ old('tenor_bulan', $p?->tenor_bulan) }}">
            @error('tenor_bulan') <span class="invalid-feedback">{{ $message }}</span> @enderror
        </div>
    </div>
</div>

<div class="form-group">
    <label>Tujuan Pinjaman</label>
    <textarea name="tujuan" rows="4" required class="form-control @error('tujuan') is-invalid @enderror">{{ old('tujuan', $p?->tujuan) }}</textarea>
    @error('tujuan') <span class="invalid-feedback">{{ $message }}</span> @enderror
</div>

<button type="submit" class="btn btn-primary"><i class="fas fa-save"></i> Simpan</button>
<a href="{{ route('pinjaman.index') }}" class="btn btn-secondary">Kembali</a>