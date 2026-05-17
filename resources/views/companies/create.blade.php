@extends('layouts.app')

@section('title', 'Nueva compañía')

@section('content')
    <h1 class="mb-6 text-lg font-semibold">Nueva compañía</h1>

    <div class="rounded-lg border border-gray-200 bg-white p-6 shadow-sm dark:border-gray-800 dark:bg-[#161615]">
        <form method="POST" action="{{ route('companies.store') }}">
            @include('companies._form', ['submitLabel' => 'Crear'])
        </form>
    </div>
@endsection
