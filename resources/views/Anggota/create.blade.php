@extends('layouts.app')
@section('title', 'Tambah Anggota')
@section('page-title', 'Tambah Anggota')

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('anggota.store') }}" method="POST">
            @csrf
            @include('anggota._form')
        </form>
    </div>
</div>
@endsection