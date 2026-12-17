<div>
    <!-- Breadcrumb & Header Title -->
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div>
            <h1 class="text-2xl font-bold tracking-tight text-slate-800 dark:text-slate-100 flex items-center gap-2.5">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-emerald-600 text-white shadow-md shadow-emerald-500/20">
                    <i class="fas fa-tags text-base"></i>
                </span>
                Categorías Ingreso/Salida
            </h1>
            <p class="text-xs sm:text-sm text-slate-500 dark:text-slate-400 mt-1">
                Catálogo dinámico de categorías para clasificar ingresos extraordinarios y salidas de caja.
            </p>
        </div>

        @permiso('categorias-caja.gestionar')
            <button
                wire:click="abrirModalCrear"
                wire:loading.attr="disabled"
                type="button"
                class="inline-flex items-center justify-center gap-2 px-4 py-2.5 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs sm:text-sm font-semibold shadow-md shadow-emerald-500/20 hover:shadow-lg transition-all transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
            >
                <i class="fas fa-plus"></i>
                <span>Nueva Categoría</span>
            </button>
        @endpermiso
    </div>

    <!-- Main Card Container -->
    <div class="rounded-xl border border-slate-200 dark:border-slate-800 bg-white dark:bg-slate-900 shadow-xs overflow-hidden transition-colors duration-200">
        <!-- Card Header: Controles Estándar -->
        <div class="p-4 sm:p-5 border-b border-slate-200 dark:border-slate-800 bg-slate-50/50 dark:bg-slate-900/50">
            <div class="flex flex-col md:flex-row md:items-center justify-between gap-4">
                <!-- Izquierda: Paginación y Filtros -->
                <div class="flex flex-wrap items-center gap-3">
                    <div class="flex items-center gap-2">
                        <label for="perPageCategoriasCaja" class="text-xs font-medium text-slate-600 dark:text-slate-400">Mostrar:</label>
                        <select
                            id="perPageCategoriasCaja"
                            wire:model.live="perPage"
                            class="text-xs rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-teal-500 py-1.5 px-2.5 shadow-2xs"
                        >
                            <option value="10">10</option>
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                        </select>
                        <span class="text-xs text-slate-500 dark:text-slate-400">registros</span>
                    </div>

                    <div class="h-4 w-px bg-slate-300 dark:bg-slate-700 hidden sm:block"></div>

                    <div class="flex items-center gap-2">
                        <label for="filtroTipoCatCaja" class="text-xs font-medium text-slate-600 dark:text-slate-400">Tipo:</label>
                        <select
                            id="filtroTipoCatCaja"
                            wire:model.live="filtroTipo"
                            class="text-xs rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-teal-500 py-1.5 px-2.5 shadow-2xs"
                        >
                            <option value="">Todos</option>
                            <option value="Ingreso">Ingreso</option>
                            <option value="Salida">Salida</option>
                        </select>
                    </div>

                    <div class="h-4 w-px bg-slate-300 dark:bg-slate-700 hidden sm:block"></div>

                    <div class="flex items-center gap-2">
                        <label for="filtroEstadoCatCaja" class="text-xs font-medium text-slate-600 dark:text-slate-400">Estado:</label>
                        <select
                            id="filtroEstadoCatCaja"
                            wire:model.live="filtroEstado"
                            class="text-xs rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-700 dark:text-slate-200 focus:ring-2 focus:ring-teal-500 py-1.5 px-2.5 shadow-2xs"
                        >
                            <option value="">Todos</option>
                            <option value="1">Activas</option>
                            <option value="0">Inactivas</option>
                        </select>
                    </div>
                </div>

                <!-- Derecha: Buscador Debounce -->
                <div class="relative w-full md:w-80">
                    <div class="absolute inset-y-0 left-0 pl-3 flex items-center pointer-events-none text-slate-400">
                        <i class="fas fa-search text-xs"></i>
                    </div>
                    <input
                        type="text"
                        wire:model.live.debounce.300ms="search"
                        placeholder="Buscar por nombre, tipo o descripción..."
                        class="w-full pl-9 pr-8 py-2 text-xs rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-teal-500 shadow-2xs"
                    />
                    @if ($search !== '')
                        <button
                            wire:click="$set('search', '')"
                            type="button"
                            class="absolute inset-y-0 right-0 pr-2.5 flex items-center text-slate-400 hover:text-slate-600 dark:hover:text-slate-200 cursor-pointer"
                        >
                            <i class="fas fa-times-circle text-xs"></i>
                        </button>
                    @endif
                </div>
            </div>
        </div>

        <!-- Tabla Clásica Enmarcada -->
        <div class="overflow-x-auto">
            <table class="w-full text-left text-xs">
                <thead class="bg-slate-50 dark:bg-slate-800/60 text-slate-600 dark:text-slate-300 font-semibold border-b border-slate-200 dark:border-slate-800 uppercase tracking-wider text-[11px]">
                    <tr>
                        <th class="py-3 px-4 w-12 text-center">#</th>
                        <th class="py-3 px-4">Categoría</th>
                        <th class="py-3 px-4 text-center w-36">Tipo</th>
                        <th class="py-3 px-4">Descripción</th>
                        <th class="py-3 px-4 text-center w-32">Estado</th>
                        <th class="py-3 px-4 text-center w-32">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-200 dark:divide-slate-800 text-slate-700 dark:text-slate-300">
                    @forelse ($categoriasCaja as $cat)
                        <tr wire:key="categoria-caja-{{ $cat->id }}" class="hover:bg-slate-50/80 dark:hover:bg-slate-800/40 transition-colors">
                            <td class="py-3.5 px-4 text-center text-slate-400 dark:text-slate-500 font-mono text-[11px]">
                                {{ $cat->id }}
                            </td>
                            <td class="py-3.5 px-4">
                                <div class="font-bold text-slate-900 dark:text-white flex items-center gap-2">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-lg text-xs {{ $cat->tipo === 'Ingreso' ? 'bg-blue-100 dark:bg-blue-950/60 text-blue-600 dark:text-blue-400' : 'bg-rose-100 dark:bg-rose-950/60 text-rose-600 dark:text-rose-400' }}">
                                        <i class="fas {{ $cat->tipo === 'Ingreso' ? 'fa-arrow-down' : 'fa-arrow-up' }}"></i>
                                    </span>
                                    <span>{{ $cat->nombre }}</span>
                                </div>
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @if ($cat->tipo === 'Ingreso')
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-blue-50 dark:bg-blue-950/60 text-blue-700 dark:text-blue-300 border border-blue-200 dark:border-blue-800/60">
                                        <i class="fas fa-arrow-down text-[9px]"></i>
                                        Ingreso
                                    </span>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-bold bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60">
                                        <i class="fas fa-arrow-up text-[9px]"></i>
                                        Salida
                                    </span>
                                @endif
                            </td>
                            <td class="py-3.5 px-4 text-slate-600 dark:text-slate-400">
                                {{ $cat->descripcion ?: 'Sin descripción registrada' }}
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                @permiso('categorias-caja.gestionar')
                                    <button
                                        wire:click="toggleEstado({{ $cat->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="toggleEstado({{ $cat->id }})"
                                        type="button"
                                        class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed {{ $cat->estado ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60 hover:bg-emerald-100 dark:hover:bg-emerald-900/60' : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60 hover:bg-rose-100 dark:hover:bg-rose-900/60' }}"
                                        title="Clic para cambiar estado"
                                    >
                                        <span class="h-1.5 w-1.5 rounded-full {{ $cat->estado ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                        <span>{{ $cat->estado ? 'Activa' : 'Inactiva' }}</span>
                                    </button>
                                @else
                                    <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full text-[11px] font-semibold {{ $cat->estado ? 'bg-emerald-50 dark:bg-emerald-950/60 text-emerald-700 dark:text-emerald-300 border border-emerald-200 dark:border-emerald-800/60' : 'bg-rose-50 dark:bg-rose-950/60 text-rose-700 dark:text-rose-300 border border-rose-200 dark:border-rose-800/60' }}">
                                        <span class="h-1.5 w-1.5 rounded-full {{ $cat->estado ? 'bg-emerald-500' : 'bg-rose-500' }}"></span>
                                        <span>{{ $cat->estado ? 'Activa' : 'Inactiva' }}</span>
                                    </span>
                                @endpermiso
                            </td>
                            <td class="py-3.5 px-4 text-center">
                                <div class="flex items-center justify-center gap-1.5">
                                    @permiso('categorias-caja.gestionar')
                                        <button
                                            wire:click="abrirModalEditar({{ $cat->id }})"
                                            wire:loading.attr="disabled"
                                            type="button"
                                            class="p-1.5 text-blue-600 hover:text-blue-800 dark:text-blue-400 dark:hover:text-blue-300 hover:bg-blue-50 dark:hover:bg-slate-800 rounded-md transition-colors cursor-pointer disabled:opacity-50 disabled:cursor-not-allowed"
                                            title="Editar Categoría"
                                        >
                                            <i class="fas fa-edit text-sm"></i>
                                        </button>

                                        <button
                                            type="button"
                                            @click="$dispatch('swal:confirm', {
                                                title: '¿Eliminar \'{{ addslashes($cat->nombre) }}\'?',
                                                text: 'Se validará que no existan movimientos de caja vinculados a esta categoría.',
                                                icon: 'warning',
                                                confirmButtonText: 'Sí, eliminar',
                                                cancelButtonText: 'Cancelar',
                                                event: 'eliminarCategoriaCaja',
                                                componentId: '{{ $this->getId() }}',
                                                method: 'eliminar',
                                                params: [{{ $cat->id }}]
                                            })"
                                            class="p-1.5 text-rose-600 hover:text-rose-800 dark:text-rose-400 dark:hover:text-rose-300 hover:bg-rose-50 dark:hover:bg-slate-800 rounded-md transition-colors cursor-pointer"
                                            title="Eliminar Categoría"
                                        >
                                            <i class="fas fa-trash-alt text-sm"></i>
                                        </button>
                                    @endpermiso
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="py-12 px-4 text-center">
                                <div class="flex flex-col items-center justify-center">
                                    <div class="h-16 w-16 rounded-full bg-slate-100 dark:bg-slate-800 flex items-center justify-center text-slate-400 text-2xl mb-3">
                                        <i class="fas fa-tags"></i>
                                    </div>
                                    <p class="text-base font-semibold text-slate-700 dark:text-slate-200">No se encontraron registros que coincidan con la búsqueda</p>
                                    <p class="text-xs text-slate-400 max-w-sm mt-1">
                                        No hay categorías de ingreso o salida registradas con los filtros actuales.
                                    </p>
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <!-- Paginación -->
        @if ($categoriasCaja->hasPages())
            <div class="p-4 border-t border-slate-200 dark:border-slate-800">
                {{ $categoriasCaja->links() }}
            </div>
        @endif
    </div>

    <!-- Modal Formulario (Crear / Editar) -->
    @if ($modalOpen)
        <div class="fixed inset-0 z-50 overflow-y-auto" aria-labelledby="modal-categorias-caja" role="dialog" aria-modal="true">
            <div class="fixed inset-0 bg-slate-950/70 backdrop-blur-xs transition-opacity" wire:click="cerrarModal"></div>
            <div class="flex min-h-full items-center justify-center p-4 text-center sm:p-0">
                <div class="relative transform overflow-hidden rounded-2xl bg-white dark:bg-slate-900 border border-slate-200 dark:border-slate-800 text-left shadow-2xl transition-all sm:my-8 w-full sm:max-w-md">
                    <!-- Modal Header (Sobrio y Compacto) -->
                    <div class="px-6 py-4 bg-slate-50 dark:bg-slate-800 border-b border-slate-200 dark:border-slate-800 flex items-center justify-between">
                        <div class="flex items-center gap-2.5">
                            <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-emerald-600 text-white text-sm">
                                <i class="fas {{ $categoriaCajaId ? 'fa-edit' : 'fa-plus' }}"></i>
                            </span>
                            <h3 class="text-base font-bold text-slate-800 dark:text-slate-100" id="modal-categorias-caja">
                                {{ $categoriaCajaId ? 'Editar Categoría' : 'Nueva Categoría de Caja' }}
                            </h3>
                        </div>
                        <button
                            wire:click="cerrarModal"
                            type="button"
                            class="text-slate-400 hover:text-slate-600 dark:hover:text-white p-1 rounded-lg hover:bg-slate-200/60 dark:hover:bg-slate-700 transition-colors cursor-pointer"
                        >
                            <i class="fas fa-times text-base"></i>
                        </button>
                    </div>

                    <!-- Modal Body / Form -->
                    <form wire:submit="guardar" class="p-6 space-y-4">
                        <!-- Selector de Tipo (Ingreso / Salida) -->
                        <div>
                            <label class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                                Tipo de Movimiento <span class="text-rose-500">*</span>
                            </label>
                            <div class="grid grid-cols-2 gap-3">
                                <button
                                    type="button"
                                    wire:click="$set('tipo', 'Ingreso')"
                                    class="p-3 rounded-xl border text-center transition font-bold text-xs flex flex-col items-center gap-1.5 cursor-pointer {{ $tipo === 'Ingreso' ? 'border-blue-600 bg-blue-50 dark:bg-blue-950/40 text-blue-700 dark:text-blue-300 shadow-xs' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-700' }}"
                                >
                                    <i class="fas fa-arrow-down text-sm text-blue-500"></i>
                                    <span>Ingreso</span>
                                </button>
                                <button
                                    type="button"
                                    wire:click="$set('tipo', 'Salida')"
                                    class="p-3 rounded-xl border text-center transition font-bold text-xs flex flex-col items-center gap-1.5 cursor-pointer {{ $tipo === 'Salida' ? 'border-rose-600 bg-rose-50 dark:bg-rose-950/40 text-rose-700 dark:text-rose-300 shadow-xs' : 'border-slate-200 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-600 dark:text-slate-400 hover:bg-slate-50 dark:hover:bg-slate-700' }}"
                                >
                                    <i class="fas fa-arrow-up text-sm text-rose-500"></i>
                                    <span>Salida</span>
                                </button>
                            </div>
                            @error('tipo')
                                <p class="text-[11px] text-rose-500 mt-1 flex items-center gap-1">
                                    <i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Nombre -->
                        <div>
                            <label for="nombreCatCaja" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                                Nombre de la Categoría <span class="text-rose-500">*</span>
                            </label>
                            <input
                                type="text"
                                id="nombreCatCaja"
                                wire:model="nombre"
                                placeholder="Ej. Alquileres, Compra de Insumos, Certificados..."
                                class="w-full text-xs rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 p-2.5 shadow-2xs @error('nombre') border-rose-500 @enderror"
                            />
                            @error('nombre')
                                <p class="text-[11px] text-rose-500 mt-1 flex items-center gap-1">
                                    <i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Descripción -->
                        <div>
                            <label for="descripcionCatCaja" class="block text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-300 mb-1.5">
                                Descripción (Opcional)
                            </label>
                            <textarea
                                id="descripcionCatCaja"
                                wire:model="descripcion"
                                rows="3"
                                placeholder="Detalle o alcance operativo de esta categoría..."
                                class="w-full text-xs rounded-lg border-slate-300 dark:border-slate-700 bg-white dark:bg-slate-800 text-slate-800 dark:text-slate-100 placeholder-slate-400 focus:ring-2 focus:ring-emerald-500 focus:border-emerald-500 p-2.5 shadow-2xs @error('descripcion') border-rose-500 @enderror"
                            ></textarea>
                            @error('descripcion')
                                <p class="text-[11px] text-rose-500 mt-1 flex items-center gap-1">
                                    <i class="fas fa-exclamation-circle text-[10px]"></i> {{ $message }}
                                </p>
                            @enderror
                        </div>

                        <!-- Estado Activa / Inactiva -->
                        <div class="p-3 rounded-xl bg-slate-50 dark:bg-slate-800/60 border border-slate-200 dark:border-slate-700">
                            <label class="flex items-center justify-between gap-3 cursor-pointer">
                                <div>
                                    <span class="text-xs font-bold text-slate-800 dark:text-slate-200 block">
                                        Categoría Activa
                                    </span>
                                    <span class="text-[11px] text-slate-500 dark:text-slate-400">
                                        Disponible para selección al registrar ingresos o salidas en Caja.
                                    </span>
                                </div>
                                <input
                                    type="checkbox"
                                    wire:model="estado"
                                    class="rounded text-emerald-600 focus:ring-emerald-500 h-4 w-4 border-slate-300 dark:border-slate-600 dark:bg-slate-800"
                                >
                            </label>
                        </div>

                        <!-- Modal Actions -->
                        <div class="pt-3 border-t border-slate-200 dark:border-slate-800 flex items-center justify-end gap-2.5">
                            <button
                                wire:click="cerrarModal"
                                type="button"
                                class="px-4 py-2 rounded-lg border border-slate-300 dark:border-slate-700 text-slate-700 dark:text-slate-300 text-xs font-semibold hover:bg-slate-100 dark:hover:bg-slate-800 transition-colors cursor-pointer"
                            >
                                Cancelar
                            </button>
                            <button
                                type="submit"
                                wire:loading.attr="disabled"
                                wire:target="guardar"
                                class="inline-flex items-center gap-2 px-5 py-2 rounded-lg bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-semibold shadow-md shadow-emerald-500/20 hover:shadow-lg transition-all transform active:scale-95 disabled:opacity-50 disabled:cursor-not-allowed cursor-pointer"
                            >
                                <span wire:loading.remove wire:target="guardar">
                                    <i class="fas fa-save me-1"></i> Guardar Categoría
                                </span>
                                <span wire:loading wire:target="guardar" class="inline-flex items-center gap-1.5">
                                    <i class="fas fa-spinner fa-spin"></i> Guardando...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>
