@extends('layouts.app')
@section('title', 'Tambah User')
@section('page-title', 'Tambah User')

@section('content')
<div class="card card-primary card-outline">
    <div class="card-header"><h3 class="card-title">Form Tambah User</h3></div>
    <form action="{{ route('users.store') }}" method="POST">
        @csrf
        <div class="card-body">
            @include('users._form')
        </div>
    </form>
</div>
@endsection