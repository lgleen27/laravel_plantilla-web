@extends('layouts.admin-layout')

@section('title', 'Nueva Tarjeta de Inicio')
@section('header', 'Nueva Tarjeta de Inicio')

@section('content')
<div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6">
    <form action="{{ route('admin.home-cards.store') }}" method="POST" enctype="multipart/form-data">
        @csrf
        @include('admin.home-cards._form')
    </form>
</div>
@endsection
