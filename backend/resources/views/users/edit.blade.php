@extends('layouts.app')

@section('title', 'Editar usuario')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Usuarios</p>
            <h1 class="page-title">Editar a {{ $user->name }}</h1>
        </div>
    </div>

    @include('users._form', ['action' => route('users.update', $user), 'method' => 'PUT'])
@endsection
