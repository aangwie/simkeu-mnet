@extends('layouts.app')

@section('title', 'Ubah Petugas')

@section('content')
    <x-page-header title="Ubah Petugas" :subtitle="$collector->name" icon="pencil">
        <x-slot:actions>
            <a href="{{ route('collectors.index') }}" class="btn-outline btn-sm">Kembali</a>
        </x-slot:actions>
    </x-page-header>

    @include('collectors.form', ['collector' => $collector])
@endsection
