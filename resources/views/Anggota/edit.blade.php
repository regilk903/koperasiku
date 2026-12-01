@extends('layouts.app')
@section('title', 'Edit Anggota')
@section('page-title', 'Edit Anggota')

@section('content')
<div class="card">
    <div class="card-body">
        <form action="{{ route('anggota.update', $anggota) }}" method="POST">
            @csrf @method('PUT')
            @include('anggota._form')
        </form>
    </div>
</div>
@endsection