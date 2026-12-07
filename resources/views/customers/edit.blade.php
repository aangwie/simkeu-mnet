@extends('layouts.app')

@section('title', 'Ubah Pelanggan')

@section('content')
    <x-page-header title="Ubah Pelanggan" :subtitle="$customer->name . ' · ' . $customer->customer_code" icon="pencil">
        <x-slot:actions>
            <a href="{{ route('customers.show', $customer) }}" class="btn-outline btn-sm">
                <x-icon name="chevron-right" class="h-4 w-4 rotate-180" /> Kembali
            </a>
        </x-slot:actions>
    </x-page-header>

    @include('customers.form', ['customer' => $customer])
@endsection
