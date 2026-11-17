@extends('layouts.app')

@section('content')
<div class="container mx-auto py-8">
    <h1 class="text-2xl font-bold mb-4">Confirm Password</h1>
    <form method="POST" action="{{ route('password.confirm') }}">
        @csrf
        <div class="mb-4">
            <label for="password" class="block text-sm font-medium text-gray-700">Password</label>
            <input id="password" name="password" type="password" required autocomplete="current-password" class="mt-1 block w-full" />
        </div>
        <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded">Confirm</button>
    </form>
</div>
@endsection