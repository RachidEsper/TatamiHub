@extends('layouts.app')

@section('title', 'Nuevo usuario')

@section('content')
    <div class="page-head">
        <div>
            <p class="eyebrow">Usuarios</p>
            <h1 class="page-title">Nuevo usuario</h1>
        </div>
    </div>

    @include('users._form', ['action' => route('users.store'), 'method' => 'POST'])
@endsection
