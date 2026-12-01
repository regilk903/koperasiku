@extends('layouts.app')
@section('title', 'Detail User')
@section('page-title', 'Detail User')

@section('content')
@php
    $roleBadge = ['admin' => 'danger', 'pengurus' => 'primary', 'user' => 'secondary'];
    $roleLabel = ['admin' => 'Admin', 'pengurus' => 'Pengurus', 'user' => 'User'];
@endphp

<div class="card card-outline card-primary">
    <div class="card-header">
        <h3 class="card-title">Informasi User</h3>
        <div class="card-tools">
            <a href="{{ route('users.edit', $user->id) }}" class="btn btn-sm btn-warning">Edit</a>
            <a href="{{ route('users.index') }}" class="btn btn-sm btn-secondary">Kembali</a>
        </div>
    </div>
    <div class="card-body p-0">
        <table class="table mb-0">
            <tr><th style="width:220px">Nama</th><td>{{ $user->name }}</td></tr>
            <tr><th>Email</th><td>{{ $user->email }}</td></tr>
            <tr>
                <th>Role</th>
                <td><span class="badge badge-{{ $roleBadge[$user->role] ?? 'secondary' }}">{{ $roleLabel[$user->role] ?? ucfirst($user->role) }}</span></td>
            </tr>
            <tr>
                <th>Anggota Terhubung</th>
                <td>
                    @if($user->anggota)
                        {{ $user->anggota->nomor_anggota }} — {{ $user->anggota->nama_anggota }}
                    @else
                        <span class="text-muted">-</span>
                    @endif
                </td>
            </tr>
            <tr>
                <th>Status Akun</th>
                <td>
                    @if($user->is_active)
                        <span class="badge badge-success">Aktif</span>
                    @else
                        <span class="badge badge-secondary">Nonaktif</span>
                    @endif
                </td>
            </tr>
            <tr><th>Dibuat</th><td>{{ $user->created_at?->format('d-m-Y H:i') ?? '-' }}</td></tr>
            <tr><th>Terakhir Diubah</th><td>{{ $user->updated_at?->format('d-m-Y H:i') ?? '-' }}</td></tr>
        </table>
    </div>
</div>
@endsection