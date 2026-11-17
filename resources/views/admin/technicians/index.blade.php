@extends('layouts.admin')

@section('title', 'Manage Technicians')
@section('top-title', 'Manage Technicians')
@section('breadcrumb', 'Manage Technicians')

@section('content')
    <h2 class="text-xl font-semibold">Manage Technicians</h2>
    @if (session('success'))
        <p role="status" class="mt-4 rounded-md border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-700">{{ session('success') }}</p>
    @endif
@endsection
