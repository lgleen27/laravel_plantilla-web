@extends('layouts.admin-layout')

@section('title', 'Tarjetas de Inicio')
@section('header', 'Tarjetas de Categorías en Inicio')

@php
    $canManage = auth()->user()->hasAnyRole(['super-admin', 'admin', 'editor']);
    $activeCount = $cards->where('is_active', true)->count();

    $swatchMap = [
        'sky' => 'from-sky-400 to-sky-700',
        'emerald' => 'from-emerald-400 to-emerald-700',
        'orange' => 'from-orange-400 to-orange-700',
        'purple' => 'from-purple-400 to-purple-700',
        'rose' => 'from-rose-400 to-rose-700',
        'navy' => 'from-blue-600 to-slate-900',
        'teal' => 'from-teal-400 to-teal-700',
        'amber' => 'from-amber-400 to-amber-700',
    ];
@endphp

@section('content')
<div class="space-y-6">

    <!-- Barra Superior -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 p-6 flex flex-col md:flex-row gap-4 justify-between items-start md:items-center">
        <div>
            <h2 class="text-lg font-bold text-slate-800">Accesos visuales de la página principal</h2>
            <p class="text-sm text-slate-500 mt-1">
                Activas actualmente: <span class="font-semibold text-slate-700">{{ $activeCount }}</span>
                @if($activeCount > 0 && $activeCount % 2 !== 0)
                    · <span class="text-sky-700 font-medium">Al ser número impar, la última tarjeta se centrará automáticamente en escritorio.</span>
                @endif
            </p>
        </div>

        <div class="flex flex-wrap items-center gap-3">
            @if(auth()->user()->hasRole('super-admin'))
                <a href="{{ route('admin.settings.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                    Título de sección
                </a>
            @endif
            @if($canManage)
                <a href="{{ route('admin.home-cards.create') }}" class="inline-flex items-center px-4 py-2 bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                    + Nueva Tarjeta
                </a>
            @endif
        </div>
    </div>

    <!-- Tabla Ordenable -->
    <div class="bg-white rounded-xl shadow-sm border border-slate-200 overflow-hidden">
        <div class="p-4 border-b border-slate-100 flex items-center justify-between bg-slate-50/50">
            <span class="text-xs text-slate-500 flex items-center gap-1.5 font-medium">
                <svg class="w-4 h-4 text-sky-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 16V4m0 0L3 8m4-4l4 4m6 0v12m0 0l4-4m-4 4l-4-4"></path></svg>
                @if($canManage)
                    Arrastra el ícono <span class="font-bold text-slate-700">≡</span> para cambiar el orden en que aparecen en la página de inicio. Se guarda automáticamente.
                @else
                    Orden actual en la página de inicio.
                @endif
            </span>
            <div id="reorder-status" class="hidden text-xs font-semibold px-2.5 py-1 rounded-full bg-emerald-100 text-emerald-800 transition">
                ¡Orden guardado! ✅
            </div>
        </div>

        <div class="overflow-x-auto w-full">
            <table class="w-full text-left border-collapse min-w-[760px]">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-sm font-semibold text-slate-600">
                        <th class="p-4 w-12 text-center text-slate-400">≡</th>
                        <th class="p-4 whitespace-nowrap">Vista previa</th>
                        <th class="p-4 whitespace-nowrap">Título y Etiqueta</th>
                        <th class="p-4 whitespace-nowrap">Destino</th>
                        <th class="p-4 text-center whitespace-nowrap">Estado</th>
                        @if($canManage)
                            <th class="p-4 text-right whitespace-nowrap">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody id="home-cards-sortable-list" class="divide-y divide-slate-100">
                    @forelse($cards as $card)
                        @php
                            $imageUrl = $card->resolveImageUrl();
                            $swatchClass = $swatchMap[$card->color] ?? 'from-slate-400 to-slate-700';
                        @endphp
                        <tr class="hover:bg-slate-50/50 transition bg-white" data-id="{{ $card->id }}">
                            <td class="p-4 text-center align-middle text-slate-300 {{ $canManage ? 'cursor-move hover:text-sky-600 drag-handle' : '' }}" title="Arrastra para reordenar">
                                <svg class="w-5 h-5 inline-block" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 8h16M4 16h16"></path></svg>
                            </td>

                            <td class="p-4 align-middle">
                                <div class="flex items-center gap-3">
                                    <div class="w-16 h-12 rounded-lg border border-slate-200 flex items-center justify-end p-1.5 overflow-hidden relative {{ $card->color === 'custom' && $card->custom_color ? '' : 'bg-gradient-to-br ' . $swatchClass }}"
                                         @if($card->color === 'custom' && $card->custom_color) style="background: {{ $card->custom_color }};" @endif>
                                        @if($imageUrl)
                                            <img src="{{ $imageUrl }}" alt="{{ $card->title }}" class="max-h-full max-w-full object-contain drop-shadow">
                                        @else
                                            <span class="text-[10px] text-white/80 font-medium px-1">Sin img</span>
                                        @endif
                                    </div>
                                </div>
                            </td>

                            <td class="p-4 align-middle">
                                <div class="font-semibold text-slate-800">{{ $card->title }}</div>
                                @if($card->tag)
                                    <span class="inline-block mt-1 px-2 py-0.5 text-[11px] font-semibold uppercase tracking-wide rounded-full bg-slate-100 text-slate-600">
                                        {{ $card->tag }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400 italic">Sin etiqueta</span>
                                @endif
                            </td>

                            <td class="p-4 align-middle text-sm text-slate-600">
                                @if($card->custom_url)
                                    <span class="inline-flex items-center gap-1 text-xs font-mono bg-sky-50 text-sky-700 px-2 py-1 rounded">
                                        URL: {{ $card->custom_url }}
                                    </span>
                                @elseif($card->category)
                                    <span class="inline-flex items-center gap-1 text-xs font-medium bg-slate-100 text-slate-700 px-2.5 py-1 rounded">
                                        Categoría: {{ $card->category->name }}
                                    </span>
                                @else
                                    <span class="text-xs text-slate-400">Catálogo general</span>
                                @endif
                            </td>

                            <td class="p-4 text-center align-middle">
                                @if($canManage)
                                    <form action="{{ route('admin.home-cards.toggle', $card) }}" method="POST" class="inline">
                                        @csrf
                                        @method('PATCH')
                                        <button type="submit"
                                                title="Clic para cambiar estado"
                                                class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold transition {{ $card->is_active ? 'bg-emerald-100 text-emerald-800 hover:bg-emerald-200' : 'bg-slate-100 text-slate-600 hover:bg-slate-200' }}">
                                            {{ $card->is_active ? 'Activa' : 'Inactiva' }}
                                        </button>
                                    </form>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold {{ $card->is_active ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-600' }}">
                                        {{ $card->is_active ? 'Activa' : 'Inactiva' }}
                                    </span>
                                @endif
                            </td>

                            @if($canManage)
                                <td class="p-4 text-right align-middle">
                                    <div class="flex items-center justify-end gap-3">
                                        <a href="{{ route('admin.home-cards.edit', $card) }}" class="text-sky-600 hover:text-sky-800 text-sm font-medium">
                                            Editar
                                        </a>
                                        <form action="{{ route('admin.home-cards.destroy', $card) }}" method="POST" onsubmit="return confirm('¿Seguro que deseas eliminar esta tarjeta de inicio?');">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="text-rose-500 hover:text-rose-700 text-sm font-medium">
                                                Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            @endif
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $canManage ? 6 : 5 }}" class="p-10 text-center text-slate-500">
                                No hay tarjetas registradas todavía.
                                @if($canManage)
                                    <a href="{{ route('admin.home-cards.create') }}" class="text-sky-600 hover:underline font-medium ml-1">Crear la primera tarjeta</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

</div>

@if($canManage)
    @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const list = document.getElementById('home-cards-sortable-list');
            const statusEl = document.getElementById('reorder-status');

            if (list) {
                new Sortable(list, {
                    handle: '.drag-handle',
                    animation: 150,
                    ghostClass: 'bg-sky-50',
                    onEnd: function () {
                        const order = [];
                        list.querySelectorAll('tr[data-id]').forEach((row, index) => {
                            order.push({
                                id: row.dataset.id,
                                position: index + 1
                            });
                        });

                        fetch('{{ route('admin.home-cards.reorder') }}', {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                            },
                            body: JSON.stringify({ order: order })
                        }).then(res => res.json())
                          .then(data => {
                              if (data.success && statusEl) {
                                  statusEl.classList.remove('hidden');
                                  setTimeout(() => statusEl.classList.add('hidden'), 2500);
                              }
                          });
                    }
                });
            }
        });
    </script>
    @endpush
@endif
@endsection
