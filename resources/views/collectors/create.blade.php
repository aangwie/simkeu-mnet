@extends('layouts.app')

@section('title', 'Tambah Petugas')

@section('content')
    <x-page-header title="Tambah Petugas" subtitle="Buat akun kolektor beserta skema komisi dan tunjangan" icon="user-circle">
        <x-slot:actions>
            <a href="{{ route('collectors.index') }}" class="btn-outline btn-sm">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    @include('collectors.form')
@endsection
