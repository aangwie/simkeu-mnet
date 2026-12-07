@extends('layouts.app')

@section('title', 'Tambah Pelanggan')

@section('content')
    <x-page-header title="Tambah Pelanggan" subtitle="Daftarkan pelanggan baru beserta paket dan petugas penagihnya" icon="users">
        <x-slot:actions>
            <a href="{{ route('customers.index') }}" class="btn-outline btn-sm">
                <x-icon name="chevron-right" class="h-4 w-4 rotate-180" /> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('customers.form')
@endsection
