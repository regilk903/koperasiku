@extends('layouts.app')
@section('title', 'Detail Simpanan')
@section('page-title', 'Detail Simpanan')

@section('content')
@php
    $canVerify = in_array(auth()->user()->role, ['admin', 'bendahara'], true);
    $rows = [
        'Kode Transaksi' => $simpanan->kode_transaksi,
        'Anggota' => $simpanan->anggota->nama_anggota . ' (' . $simpanan->anggota->nomor_anggota . ')',
        'Jenis Simpanan' => ucfirst($simpanan->jenis_simpanan),
        'Jumlah' => 'Rp ' . number_format((float) $simpanan->jumlah, 0, ',', '.'),
        'Tanggal Transaksi' => $simpanan->tanggal->format('d-m-Y'),
        'Status' => ucfirst($simpanan->status),
        'Keterangan' => $simpanan->keterangan ?: '-',
        'Dibuat oleh' => $simpanan->pembuat->name ?? '-',
        'Diverifikasi oleh' => $simpanan->verifikator->name ?? '-',
        'Waktu verifikasi' => $simpanan->diverifikasi_pada?->format('d-m-Y H:i') ?? '-',
        'Alasan penolakan' => $simpanan->alasan_penolakan ?: '-',
    ];
@endphp

<div class="card">
    <div class="card-header">
        <h3 class="card-title">Informasi Transaksi</h3>
        <div class="card-tools"><a href="{{ route('simpanan.index') }}" class="btn btn-sm btn-secondary">Kembali</a></div>
    </div>
    <div class="card-body p-0">
        <table class="table mb-0">
            @foreach($rows as $label => $value)
                <tr><th style="width:230px">{{ $label }}</th><td>{{ $value }}</td></tr>
            @endforeach
        </table>
    </div>
</div>

@if($simpanan->status === 'menunggu' && $canVerify)
    <div class="card">
        <div class="card-header"><h3 class="card-title">Proses Verifikasi</h3></div>
        <div class="card-body">
            <div class="row">
                <div class="col-md-4 mb-3">
                    <form method="POST" action="{{ route('simpanan.verifikasi', $simpanan) }}" onsubmit="return confirm('Verifikasi transaksi ini?')">
                        @csrf
                        <button type="submit" class="btn btn-success"><i class="fas fa-check"></i> Verifikasi Simpanan</button>
                    </form>
                </div>
                <div class="col-md-8">
                    <form method="POST" action="{{ route('simpanan.tolak', $simpanan) }}">
                        @csrf
                        <div class="form-group">
                            <label>Alasan penolakan</label>
                            <textarea name="alasan_penolakan" rows="2" required minlength="5" maxlength="1000"
                                      class="form-control @error('alasan_penolakan') is-invalid @enderror">{{ old('alasan_penolakan') }}</textarea>
                            @error('alasan_penolakan') <span class="invalid-feedback">{{ $message }}</span> @enderror
                        </div>
                        <button type="submit" class="btn btn-danger" onclick="return confirm('Tolak transaksi ini?')"><i class="fas fa-times"></i> Tolak Simpanan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endif
@endsection