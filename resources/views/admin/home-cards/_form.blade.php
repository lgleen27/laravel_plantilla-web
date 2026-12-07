@php
    $isEdit = isset($homeCard);
    $initialColor = old('color', $homeCard->color ?? 'sky');
    $initialCustomColor = old('custom_color', $homeCard->custom_color ?? '');
    $initialTitle = old('title', $homeCard->title ?? '');
    $initialTag = old('tag', $homeCard->tag ?? '');
    $initialImageUrl = $isEdit ? $homeCard->resolveImageUrl() : null;
@endphp

@if($errors->any())
    <div class="mb-6 p-4 bg-rose-50 border border-rose-200 text-rose-700 rounded-lg text-sm">
        <p class="font-bold mb-1">Revisa los siguientes campos:</p>
        <ul class="list-disc list-inside space-y-0.5">
            @foreach($errors->all() as $error)
                <li>{{ $error }}</li>
            @endforeach
        </ul>
    </div>
@endif

<div
    x-data="{
        title: @js($initialTitle),
        tag: @js($initialTag),
        color: @js($initialColor),
        customColor: @js($initialCustomColor),
        previewImage: @js($initialImageUrl),
        gradients: {
            sky: 'radial-gradient(circle at 80% 20%, rgba(255,255,255,0.22), transparent 50%), linear-gradient(135deg, #38bdf8 0%, #0284c7 48%, #0369a1 100%)',
            emerald: 'radial-gradient(circle at 80% 20%, rgba(255,255,255,0.22), transparent 50%), linear-gradient(135deg, #34d399 0%, #10b981 48%, #047857 100%)',
            orange: 'radial-gradient(circle at 80% 20%, rgba(255,255,255,0.22), transparent 50%), linear-gradient(135deg, #fb923c 0%, #f97316 48%, #c2410c 100%)',
            purple: 'radial-gradient(circle at 80% 20%, rgba(255,255,255,0.22), transparent 50%), linear-gradient(135deg, #c084fc 0%, #9333ea 48%, #6b21a8 100%)',
            rose: 'radial-gradient(circle at 80% 20%, rgba(255,255,255,0.22), transparent 50%), linear-gradient(135deg, #fb7185 0%, #e11d48 48%, #9f1239 100%)',
            navy: 'radial-gradient(circle at 80% 20%, rgba(255,255,255,0.22), transparent 50%), linear-gradient(135deg, #3b82f6 0%, #1d4ed8 48%, #1e3a8a 100%)',
            teal: 'radial-gradient(circle at 80% 20%, rgba(255,255,255,0.22), transparent 50%), linear-gradient(135deg, #2dd4bf 0%, #0d9488 48%, #115e59 100%)',
            amber: 'radial-gradient(circle at 80% 20%, rgba(255,255,255,0.22), transparent 50%), linear-gradient(135deg, #fbbf24 0%, #d97706 48%, #92400e 100%)'
        },
        get cardBackground() {
            if (this.color === 'custom' && this.customColor.trim() !== '') {
                return this.customColor;
            }
            return this.gradients[this.color] || this.gradients.sky;
        },
        handleFileChange(event) {
            const file = event.target.files[0];
            if (!file) return;
            const reader = new FileReader();
            reader.onload = (e) => { this.previewImage = e.target.result; };
            reader.readAsDataURL(file);
        }
    }"
    class="grid grid-cols-1 lg:grid-cols-3 gap-8"
>
    <!-- Campos del Formulario -->
    <div class="lg:col-span-2 space-y-6">
        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="title" class="block text-sm font-semibold text-slate-700 mb-1">
                    Título del Recuadro <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="title" name="title" x-model="title" required
                       placeholder="Ej. Congeladores Comerciales"
                       class="w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm text-sm">
            </div>

            <div>
                <label for="tag" class="block text-sm font-semibold text-slate-700 mb-1">
                    Etiqueta / Badge (Opcional)
                </label>
                <input type="text" id="tag" name="tag" x-model="tag"
                       placeholder="Ej. Calidad garantizada"
                       class="w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm text-sm">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="color" class="block text-sm font-semibold text-slate-700 mb-1">Color / Fondo</label>
                <select id="color" name="color" x-model="color" class="w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm text-sm">
                    @foreach($colorOptions as $value => $label)
                        <option value="{{ $value }}">{{ $label }}</option>
                    @endforeach
                </select>
            </div>

            <div x-show="color === 'custom'" x-cloak>
                <label for="custom_color" class="block text-sm font-semibold text-slate-700 mb-1">
                    CSS o Hex Personalizado <span class="text-rose-500">*</span>
                </label>
                <input type="text" id="custom_color" name="custom_color" x-model="customColor"
                       placeholder="Ej. #2563eb o linear-gradient(135deg, #0ea5e9, #1e3a8a)"
                       class="w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm text-sm font-mono">
            </div>
        </div>

        <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
            <div>
                <label for="category_id" class="block text-sm font-semibold text-slate-700 mb-1">Categoría de Destino</label>
                <select id="category_id" name="category_id" class="w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm text-sm">
                    <option value="">-- Catálogo general (sin filtro) --</option>
                    @foreach($categories as $category)
                        <option value="{{ $category->id }}" {{ old('category_id', $homeCard->category_id ?? '') == $category->id ? 'selected' : '' }}>
                            {{ $category->name }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div>
                <label for="custom_url" class="block text-sm font-semibold text-slate-700 mb-1">
                    O URL Personalizada (Opcional)
                </label>
                <input type="text" id="custom_url" name="custom_url" value="{{ old('custom_url', $homeCard->custom_url ?? '') }}"
                       placeholder="Ej. /catalogo?search=torrey"
                       class="w-full rounded-lg border-slate-300 focus:border-sky-500 focus:ring-sky-500 shadow-sm text-sm">
                <p class="text-xs text-slate-400 mt-1">Si se llena, tiene prioridad sobre la categoría seleccionada.</p>
            </div>
        </div>

        <div>
            <label for="image" class="block text-sm font-semibold text-slate-700 mb-1">
                Imagen del Producto (PNG sin fondo recomendado)
            </label>
            <input type="file" id="image" name="image" accept="image/png,image/jpeg,image/webp" @change="handleFileChange($event)"
                   class="block w-full text-sm text-slate-500 file:mr-4 file:py-2 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-sky-50 file:text-sky-700 hover:file:bg-sky-100 cursor-pointer">
            <p class="text-xs text-slate-400 mt-1">Formatos permitidos: PNG, JPG o WebP (máx. 4 MB).</p>

            @if($isEdit && $homeCard->image_path)
                <label class="inline-flex items-center gap-2 mt-3 text-xs text-rose-600 cursor-pointer">
                    <input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-rose-600 focus:ring-rose-500">
                    <span>Quitar la imagen actual de esta tarjeta</span>
                </label>
            @endif
        </div>

        <div class="pt-2">
            <label class="inline-flex items-center gap-2.5 cursor-pointer">
                <input type="checkbox" name="is_active" value="1"
                       {{ old('is_active', $homeCard->is_active ?? true) ? 'checked' : '' }}
                       class="rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                <span class="text-sm font-medium text-slate-700">Mostrar tarjeta en la página de inicio</span>
            </label>
        </div>

        <div class="pt-4 border-t border-slate-200 flex items-center justify-end gap-3">
            <a href="{{ route('admin.home-cards.index') }}" class="px-4 py-2 text-sm font-medium text-slate-600 bg-slate-100 hover:bg-slate-200 rounded-lg transition">
                Cancelar
            </a>
            <button type="submit" class="px-6 py-2 bg-sky-600 hover:bg-sky-700 text-white text-sm font-semibold rounded-lg shadow-sm transition">
                {{ $isEdit ? 'Guardar cambios' : 'Crear tarjeta' }}
            </button>
        </div>
    </div>

    <!-- Vista Previa en Vivo -->
    <div class="space-y-3">
        <p class="text-sm font-semibold text-slate-700">Vista previa aproximada</p>
        <div class="relative flex items-stretch justify-between min-h-[190px] rounded-2xl overflow-hidden text-white shadow-lg border border-white/20 p-5"
             :style="'background: ' + cardBackground">
            <div class="relative z-10 flex flex-col justify-between w-3/5">
                <div>
                    <span x-show="tag.trim() !== ''" x-text="tag"
                          class="inline-flex items-center px-3 py-1 rounded-full text-[11px] font-extrabold uppercase tracking-wider bg-white/20 border border-white/35 backdrop-blur-sm">
                    </span>
                </div>
                <div class="mt-8">
                    <h3 class="text-lg font-extrabold leading-tight drop-shadow" x-text="title.trim() !== '' ? title : 'Título de la tarjeta'"></h3>
                    <span class="inline-flex items-center gap-1 mt-1.5 text-xs font-bold text-white/95">
                        Explorar categoría →
                    </span>
                </div>
            </div>

            <div class="w-2/5 flex items-center justify-center">
                <template x-if="previewImage">
                    <img :src="previewImage" alt="Vista previa" class="max-h-36 max-w-full object-contain drop-shadow-xl">
                </template>
                <template x-if="!previewImage">
                    <div class="text-xs text-white/75 border border-dashed border-white/40 rounded-lg px-3 py-6 text-center">
                        Sin imagen
                    </div>
                </template>
            </div>
        </div>
        <p class="text-xs text-slate-400">
            Así se verá aproximadamente en el inicio público dentro de la cuadrícula de 2 columnas.
        </p>
    </div>
</div>
