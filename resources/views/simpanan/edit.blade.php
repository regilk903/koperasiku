@extends('layouts.app')
@section('title', 'Edit Simpanan')
@section('page-title', 'Edit Simpanan')

@section('content')
<div class="card">
    <div class="card-body">
        <p class="text-muted">Kode transaksi: <strong>{{ $simpanan->kode_transaksi }}</strong></p>
        <form action="{{ route('simpanan.update', $simpanan) }}" method="POST">
            @csrf @method('PUT')
            @include('simpanan._form')
        </form>
    </div>
</div>
@endsection