@extends('layouts.app')

@section('content')
<div>
    <h1>Dashboard</h1>
    <p>Welcome, {{ Auth::user()->name }}</p>
</div>
@endsection
