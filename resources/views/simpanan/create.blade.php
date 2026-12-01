@extends('layouts.app')
@section('title', 'Tambah Simpanan')
@section('page-title', 'Tambah Simpanan')

@section('content')
<div class="card">
    <div class="card-body">
        <p class="text-muted">Transaksi baru akan berstatus <strong>menunggu</strong> verifikasi.</p>
        <form action="{{ route('simpanan.store') }}" method="POST">
            @csrf
            @include('simpanan._form')
        </form>
    </div>
</div>
@endsection