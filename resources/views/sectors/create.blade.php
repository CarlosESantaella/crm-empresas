@extends('layouts.app')

@section('title', 'Nuevo sector')

@section('content')
    <h1 class="mb-6 text-lg font-semibold">Nuevo sector</h1>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-[#161615]">
        <form method="POST" action="{{ route('sectors.store') }}">
            @include('sectors._form', ['submitLabel' => 'Crear'])
        </form>
    </div>
@endsection
