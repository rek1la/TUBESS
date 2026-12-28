@extends('layouts.panel')

@section('title', 'Tambah Menu')

@section('content')
<div class="mb-6">
    <a href="{{ route('owner.menus.index') }}" class="text-sm text-stone-500 hover:text-stone-800">← Histori Menu</a>
    <h1 class="mt-1 text-2xl font-bold text-stone-900">Tambah menu</h1>
</div>

<form method="POST" action="{{ route('owner.menus.store') }}" enctype="multipart/form-data">
    @csrf
    @include('owner.menus._form')
</form>
@endsection
