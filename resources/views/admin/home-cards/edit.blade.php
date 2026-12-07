@extends('layouts.admin-layout')

@section('title', 'Editar Tarjeta de Inicio')
@section('header', 'Editar Tarjeta de Inicio')

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
    <form action="{{ route('admin.home-cards.update', $homeCard) }}" method="POST" enctype="multipart/form-data">
        @csrf
        @method('PUT')
        @include('admin.home-cards._form')
    </form>
</div>
@endsection
