<aside 
    class="fixed inset-y-0 left-0 z-40 w-64 bg-slate-900 text-slate-200 flex flex-col transition-transform duration-300 ease-in-out shadow-xl"
    :class="{ 'translate-x-0': sidebarOpen, '-translate-x-full': !sidebarOpen }"
>
    <!-- Brand / Logo -->
    <div class="h-14 flex items-center justify-between px-4 bg-slate-950 border-b border-slate-800 shrink-0">
        <a href="{{ route('dashboard') }}" class="flex items-center space-x-3 text-white font-bold text-base tracking-wide">
            <span class="flex items-center justify-center w-8 h-8 rounded-lg bg-blue-600 text-white shadow-md">
                <i class="fas fa-heartbeat text-sm"></i>
            </span>
            <span class="truncate">
                <span class="text-blue-400 font-extrabold">CLI.BO.</span><span class="text-white font-light">AMERICANA</span>
            </span>
        </a>
        <!-- Close button on mobile -->
        <button 
            @click="sidebarOpen = false" 
            type="button" 
            class="lg:hidden text-slate-400 hover:text-white p-1 rounded-md"
        >
            <i class="fas fa-times text-lg"></i>
        </button>
    </div>

    <!-- User Info Box (AdminLTE style) -->
    {{-- <div class="px-4 py-3 bg-slate-900/60 border-b border-slate-800 flex items-center space-x-3 shrink-0">
        <div class="relative">
            <div class="h-9 w-9 rounded-full bg-teal-600 text-white flex items-center justify-center font-bold text-xs shadow-inner">
                {{ strtoupper(substr(Auth::user()->name ?? 'U', 0, 2)) }}
            </div>
            <span class="absolute bottom-0 right-0 w-2.5 h-2.5 rounded-full bg-emerald-500 ring-2 ring-slate-900" title="En línea"></span>
        </div>
        <div class="flex-1 min-w-0">
            <p class="text-xs font-semibold text-white truncate">{{ Auth::user()->name ?? 'Usuario' }}</p>
            <p class="text-[11px] text-emerald-400 flex items-center">
                <i class="fas fa-circle text-[7px] me-1.5"></i> En línea
            </p>
        </div>
    </div> --}}

    <!-- Navigation Menu (Scrollable) -->
    <nav 
        id="sidebar-nav"
        x-data="{
            init() {
                this.$nextTick(() => {
                    const nav = this.$el;
                    const savedPos = sessionStorage.getItem('sidebar_scroll_pos');
                    const activeItem = nav.querySelector('[data-sidebar-active=\true\]');

                    if (savedPos !== null) {
                        nav.scrollTop = parseInt(savedPos, 10);
                    }

                    if (activeItem) {
                        const navRect = nav.getBoundingClientRect();
                        const itemRect = activeItem.getBoundingClientRect();
                        if (itemRect.top < navRect.top || itemRect.bottom > navRect.bottom) {
                            activeItem.scrollIntoView({ block: 'center', behavior: 'instant' });
                            sessionStorage.setItem('sidebar_scroll_pos', nav.scrollTop);
                        }
                    }
                });
            }
        }"
        @scroll.passive="sessionStorage.setItem('sidebar_scroll_pos', $el.scrollTop)"
        class="flex-1 overflow-y-auto px-3 py-4 space-y-1 text-xs select-none custom-scrollbar"
    >
        <!-- Section: PRINCIPAL -->
        <div class="px-3 pt-2 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
            Principal
        </div>

        <!-- Dashboard Link -->
        <a 
            href="{{ route('dashboard') }}" 
            {{ request()->routeIs('dashboard') ? 'data-sidebar-active=true' : '' }}
            class="flex items-center px-3 py-2.5 rounded-md font-medium transition-colors {{ request()->routeIs('dashboard') ? 'bg-blue-600 text-white shadow-sm' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
        >
            <i class="fas fa-tachometer-alt w-5 text-sm {{ request()->routeIs('dashboard') ? 'text-white' : 'text-blue-400' }}"></i>
            <span class="ms-2">Dashboard</span>
        </a>

        <!-- Section: ATENCIÓN CLÍNICA -->
        @anypermiso([
            'instituciones.ver', 'instituciones.gestionar',
            'gestion-pacientes', 'pacientes.crear', 'pacientes.editar', 'pacientes.eliminar',
            'crear-proforma',
            'gestionar-proforma', 'proformas.editar', 'proformas.anular', 'proformas.imprimir', 'emitir-receta',
            'proformas.servicios.ver', 'proformas.solicitudes.ver', 'proformas.evolucion.ver',
            'proformas.indicacion.ver', 'proformas.internacion.ver', 'proformas.cronograma.ver',
            'proformas.cirugia.ver', 'proformas.recetas_externas.ver', 'proformas.recetas.ver',
            'proformas.consumos.ver', 'proformas.honorarios.ver',
        ])
            <div class="px-3 pt-3 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                Atención Clínica
            </div>

            <!-- Instituciones y Convenios -->
            @anypermiso(['instituciones.ver', 'instituciones.gestionar'])
                <a 
                    href="{{ route('pacientes.instituciones') }}" 
                    {{ request()->routeIs('pacientes.instituciones*') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('pacientes.instituciones*') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-hospital-alt w-5 text-sm {{ request()->routeIs('pacientes.instituciones*') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Instituciones / Seguros</span>
                </a>
            @endanypermiso

            <!-- Pacientes -->
            @anypermiso(['gestion-pacientes', 'pacientes.crear', 'pacientes.editar', 'pacientes.eliminar'])
                <a 
                    href="{{ route('pacientes.index') }}" 
                    {{ request()->routeIs('pacientes.index') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('pacientes.index') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-user-injured w-5 text-sm {{ request()->routeIs('pacientes.index') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Pacientes</span>
                </a>
            @endanypermiso

            <!-- Proformas / Admisión -->
            @anypermiso([
                'gestionar-proforma', 'proformas.editar', 'proformas.anular', 'proformas.imprimir', 'emitir-receta',
                'proformas.servicios.ver', 'proformas.solicitudes.ver', 'proformas.evolucion.ver',
                'proformas.indicacion.ver', 'proformas.internacion.ver', 'proformas.cronograma.ver',
                'proformas.cirugia.ver', 'proformas.recetas_externas.ver', 'proformas.recetas.ver',
                'proformas.consumos.ver', 'proformas.honorarios.ver',
            ])
                <a 
                    href="{{ route('proformas.index') }}" 
                    {{ request()->routeIs('proformas.index') || request()->routeIs('proformas.show') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('proformas.index') || request()->routeIs('proformas.show') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-file-invoice-dollar w-5 text-sm {{ request()->routeIs('proformas.index') || request()->routeIs('proformas.show') ? 'text-white' : 'text-blue-400' }}"></i>
                    <span class="ms-2">Proformas Clínicas</span>
                </a>
            @endanypermiso

            <!-- Nueva Proforma (Admisión) -->
            @anypermiso(['crear-proforma'])
                <a 
                    href="{{ route('proformas.crear') }}" 
                    {{ request()->routeIs('proformas.crear') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('proformas.crear') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-plus-circle w-5 text-sm {{ request()->routeIs('proformas.crear') ? 'text-white' : 'text-indigo-400' }}"></i>
                    <span class="ms-2">Nueva Admisión</span>
                </a>
            @endanypermiso
        @endanypermiso

        <!-- Section: FARMACIA E INVENTARIO -->
        @anypermiso([
            'despachar-farmacia', 'farmacia.despachos.revertir',
            'farmacia.productos.ver', 'farmacia.productos.crear', 'farmacia.productos.editar', 'farmacia.productos.eliminar',
            'farmacia.lotes.ver', 'farmacia.lotes.crear', 'farmacia.lotes.editar', 'farmacia.lotes.anular',
            'farmacia.secciones.gestionar',
            'farmacia.catalogos.gestionar',
            'farmacia.movimientos.ver', 'farmacia.movimientos.transferir',
            'farmacia.bajas.ver',
            'farmacia.reintegros.ver', 'farmacia.reintegros.crear',
        ])
            <div class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                Farmacia e Inventario
            </div>

            <!-- Despacho de Recetas -->
            @anypermiso(['despachar-farmacia', 'farmacia.despachos.revertir'])
                <a 
                    href="{{ route('farmacia.despachos') }}" 
                    {{ request()->routeIs('farmacia.despachos') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('farmacia.despachos') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-hand-holding-medical w-5 text-sm {{ request()->routeIs('farmacia.despachos') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Despacho de Recetas</span>
                </a>
            @endanypermiso

            <!-- Catálogo de Medicamentos e Insumos -->
            @anypermiso(['farmacia.productos.ver', 'farmacia.productos.crear', 'farmacia.productos.editar', 'farmacia.productos.eliminar'])
                <a 
                    href="{{ route('farmacia.productos') }}" 
                    {{ request()->routeIs('farmacia.productos') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('farmacia.productos') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-pills w-5 text-sm {{ request()->routeIs('farmacia.productos') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Catálogo de Fármacos</span>
                </a>
            @endanypermiso

            <!-- Control de Lotes y Abastecimiento -->
            @anypermiso(['farmacia.lotes.ver', 'farmacia.lotes.crear', 'farmacia.lotes.editar', 'farmacia.lotes.anular'])
                <a 
                    href="{{ route('farmacia.lotes') }}" 
                    {{ request()->routeIs('farmacia.lotes') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('farmacia.lotes') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-boxes w-5 text-sm {{ request()->routeIs('farmacia.lotes') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Lotes y Stock</span>
                </a>
            @endanypermiso

            <!-- Secciones y Áreas Hospitalarias -->
            @anypermiso(['farmacia.secciones.gestionar'])
                <a 
                    href="{{ route('farmacia.secciones') }}" 
                    {{ request()->routeIs('farmacia.secciones') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('farmacia.secciones') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-layer-group w-5 text-sm {{ request()->routeIs('farmacia.secciones') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Secciones y Áreas</span>
                </a>
            @endanypermiso

            <!-- Marcas y Laboratorios -->
            @anypermiso(['farmacia.catalogos.gestionar'])
                <a 
                    href="{{ route('farmacia.marcas') }}" 
                    {{ request()->routeIs('farmacia.marcas') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('farmacia.marcas') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-trademark w-5 text-sm {{ request()->routeIs('farmacia.marcas') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Marcas y Laboratorios</span>
                </a>
            @endanypermiso

            <!-- Proveedores y Droguerías -->
            @anypermiso(['farmacia.catalogos.gestionar'])
                <a 
                    href="{{ route('farmacia.proveedores') }}" 
                    {{ request()->routeIs('farmacia.proveedores') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('farmacia.proveedores') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-truck w-5 text-sm {{ request()->routeIs('farmacia.proveedores') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Proveedores y Droguerías</span>
                </a>
            @endanypermiso

            <!-- Kardex de Movimientos -->
            @anypermiso(['farmacia.movimientos.ver', 'farmacia.movimientos.transferir', 'farmacia.despachos.revertir'])
                <a 
                    href="{{ route('farmacia.movimientos') }}" 
                    {{ request()->routeIs('farmacia.movimientos') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('farmacia.movimientos') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-clipboard-list w-5 text-sm {{ request()->routeIs('farmacia.movimientos') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Kardex de Movimientos</span>
                </a>
            @endanypermiso

            <!-- Baja de Medicamentos -->
            @anypermiso(['farmacia.bajas.ver'])
                <a 
                    href="{{ route('farmacia.bajas') }}" 
                    {{ request()->routeIs('farmacia.bajas*') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('farmacia.bajas*') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-calendar-times w-5 text-sm {{ request()->routeIs('farmacia.bajas*') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Baja de Medicamentos</span>
                </a>
            @endanypermiso

            <!-- Reintegro por Institución -->
            @anypermiso(['farmacia.reintegros.ver', 'farmacia.reintegros.crear'])
                <a 
                    href="{{ route('farmacia.reintegros') }}" 
                    {{ request()->routeIs('farmacia.reintegros*') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('farmacia.reintegros*') ? 'bg-teal-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-exchange-alt w-5 text-sm {{ request()->routeIs('farmacia.reintegros*') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Reintegro por Institución</span>
                </a>
            @endanypermiso
        @endanypermiso

        <!-- Section: CAJA Y FACTURACIÓN -->
        @anypermiso([
            'cobro-caja', 'caja.aperturar', 'caja.cerrar', 'caja.cobrar', 'caja.cobro.anular', 'caja.movimientos.extra',
            'caja.cierres.ver', 'caja.cierres.crear', 'caja.cierres.sincronizar', 'caja.cierres.partidas', 'caja.cierres.finalizar', 'caja.cierres.eliminar',
        ])
            <div class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                Cobros y Recibos
            </div>

            <!-- Caja y Pagos -->
            @anypermiso(['cobro-caja', 'caja.aperturar', 'caja.cerrar', 'caja.cobrar', 'caja.cobro.anular', 'caja.movimientos.extra'])
                <a 
                    href="{{ route('caja.index') }}" 
                    {{ request()->routeIs('caja.index') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('caja.index') ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-cash-register w-5 text-sm {{ request()->routeIs('caja.index') ? 'text-white' : 'text-emerald-400' }}"></i>
                    <span class="ms-2">Cobros y Liquidaciones</span>
                </a>
            @endanypermiso

            <!-- Cierres Mensuales y Utilidades -->
            @anypermiso(['caja.cierres.ver', 'caja.cierres.crear', 'caja.cierres.sincronizar', 'caja.cierres.partidas', 'caja.cierres.finalizar', 'caja.cierres.eliminar'])
                <a 
                    href="{{ route('caja.cierres') }}" 
                    {{ request()->routeIs('caja.cierres') ? 'data-sidebar-active=true' : '' }}
                    class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('caja.cierres') ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}"
                >
                    <i class="fas fa-chart-pie w-5 text-sm {{ request()->routeIs('caja.cierres') ? 'text-white' : 'text-emerald-400' }}"></i>
                    <span class="ms-2">Cierres y Utilidades</span>
                </a>
            @endanypermiso
        @endanypermiso

        <!-- Section: SISTEMA -->
        @anypermiso([
            'gestion-sucursales', 'sucursales.crear', 'sucursales.editar', 'sucursales.eliminar',
            'gestion-roles', 'roles.gestionar',
            'gestion-usuarios', 'usuarios.crear', 'usuarios.editar', 'usuarios.eliminar', 'usuarios.permisos',
            'gestion-catalogos', 'catalogos.gestionar',
            'tipos-solicitudes.ver', 'tipos-solicitudes.gestionar',
            'categorias-caja.ver', 'categorias-caja.gestionar',
            'reportes.ver', 'reportes.exportar', 'reportes.kardex.ver', 'reportes.pacientes.ver', 'reportes.convenios.ver', 'reportes.flujo_caja.ver', 'reportes.resumen_anual.ver', 'reportes.recetas.ver',
        ])
            <div class="px-3 pt-4 pb-1 text-[10px] font-bold uppercase tracking-wider text-slate-400">
                Administración
            </div>

            <!-- Sedes / Sucursales -->
            @anypermiso(['gestion-sucursales', 'sucursales.crear', 'sucursales.editar', 'sucursales.eliminar'])
                <a href="{{ route('administracion.sucursales') }}" {{ request()->routeIs('administracion.sucursales') ? 'data-sidebar-active=true' : '' }} class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('administracion.sucursales') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fas fa-hospital w-5 text-sm {{ request()->routeIs('administracion.sucursales') ? 'text-white' : 'text-blue-400' }}"></i>
                    <span class="ms-2">Sedes y Sucursales</span>
                </a>
            @endanypermiso

            <!-- Roles y Permisos -->
            @anypermiso(['gestion-roles', 'roles.gestionar'])
                <a href="{{ route('administracion.roles') }}" {{ request()->routeIs('administracion.roles') ? 'data-sidebar-active=true' : '' }} class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('administracion.roles') ? 'bg-purple-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fas fa-user-tag w-5 text-sm {{ request()->routeIs('administracion.roles') ? 'text-white' : 'text-purple-400' }}"></i>
                    <span class="ms-2">Roles de Acceso</span>
                </a>
            @endanypermiso

            <!-- Usuarios y Personal -->
            @anypermiso(['gestion-usuarios', 'usuarios.crear', 'usuarios.editar', 'usuarios.eliminar', 'usuarios.permisos'])
                <a href="{{ route('administracion.usuarios') }}" {{ request()->routeIs('administracion.usuarios') ? 'data-sidebar-active=true' : '' }} class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('administracion.usuarios') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fas fa-users-cog w-5 text-sm {{ request()->routeIs('administracion.usuarios') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Personal y Usuarios</span>
                </a>
            @endanypermiso

            <!-- Especialidades -->
            @anypermiso(['gestion-catalogos', 'catalogos.gestionar'])
                <a href="{{ route('administracion.especialidades') }}" {{ request()->routeIs('administracion.especialidades') ? 'data-sidebar-active=true' : '' }} class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('administracion.especialidades') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fas fa-stethoscope w-5 text-sm {{ request()->routeIs('administracion.especialidades') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Especialidades</span>
                </a>
            @endanypermiso

            <!-- Servicios -->
            @anypermiso(['gestion-catalogos', 'catalogos.gestionar'])
                <a href="{{ route('administracion.servicios') }}" {{ request()->routeIs('administracion.servicios') ? 'data-sidebar-active=true' : '' }} class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('administracion.servicios') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fas fa-clinic-medical w-5 text-sm {{ request()->routeIs('administracion.servicios') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Servicios</span>
                </a>
            @endanypermiso

            <!-- Tipos de Solicitud y Exámenes -->
            @anypermiso(['tipos-solicitudes.ver', 'tipos-solicitudes.gestionar'])
                <a href="{{ route('administracion.tipos-solicitudes') }}" {{ request()->routeIs('administracion.tipos-solicitudes') ? 'data-sidebar-active=true' : '' }} class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('administracion.tipos-solicitudes') ? 'bg-indigo-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fas fa-file-medical-alt w-5 text-sm {{ request()->routeIs('administracion.tipos-solicitudes') ? 'text-white' : 'text-indigo-400' }}"></i>
                    <span class="ms-2">Tipos de Solicitud</span>
                </a>
            @endanypermiso

            <!-- Categorías Ingreso/Salida de Caja -->
            @anypermiso(['categorias-caja.ver', 'categorias-caja.gestionar'])
                <a href="{{ route('administracion.categorias-caja') }}" {{ request()->routeIs('administracion.categorias-caja') ? 'data-sidebar-active=true' : '' }} class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('administracion.categorias-caja') ? 'bg-emerald-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fas fa-tags w-5 text-sm {{ request()->routeIs('administracion.categorias-caja') ? 'text-white' : 'text-emerald-400' }}"></i>
                    <span class="ms-2">Categorías Ingreso/Salida</span>
                </a>
            @endanypermiso

            <!-- Reportes del Sistema -->
            @anypermiso(['reportes.ver', 'reportes.exportar', 'reportes.kardex.ver', 'reportes.pacientes.ver', 'reportes.convenios.ver', 'reportes.flujo_caja.ver', 'reportes.resumen_anual.ver', 'reportes.recetas.ver'])
                <a href="{{ route('administracion.reportes') }}" {{ request()->routeIs('administracion.reportes*') ? 'data-sidebar-active=true' : '' }} class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('administracion.reportes*') ? 'bg-blue-600 text-white shadow-xs' : 'text-slate-300 hover:bg-slate-800 hover:text-white' }}">
                    <i class="fas fa-file-invoice w-5 text-sm {{ request()->routeIs('administracion.reportes*') ? 'text-white' : 'text-teal-400' }}"></i>
                    <span class="ms-2">Reportes</span>
                </a>
            @endanypermiso
        @endanypermiso

        <!-- Configuración de Perfil -->
        {{-- <a href="{{ route('profile.edit') }}" class="flex items-center px-3 py-2 rounded-md font-medium text-xs transition-colors {{ request()->routeIs('profile.edit') ? 'bg-slate-800 text-white' : 'text-slate-400 hover:bg-slate-800 hover:text-white' }}">
            <i class="fas fa-cog w-5 text-sm text-slate-400"></i>
            <span class="ms-2">Mi Perfil</span>
        </a> --}}
    </nav>

    <!-- Sidebar Footer / Status -->
    <div class="p-3 bg-slate-950 border-t border-slate-800 text-[11px] text-slate-400 flex items-center justify-between shrink-0">
        <span class="flex items-center">
            <i class="fas fa-shield-alt text-blue-500 me-1.5"></i> v1.0.0
        </span>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="text-slate-400 hover:text-red-400 transition-colors" title="Cerrar Sesión">
                <i class="fas fa-sign-out-alt text-xs"></i>
            </button>
        </form>
    </div>
</aside>

<script>
    (function () {
        function restoreSidebarScroll() {
            var nav = document.getElementById('sidebar-nav');
            if (!nav) return;

            var savedPos = sessionStorage.getItem('sidebar_scroll_pos');
            if (savedPos !== null) {
                nav.scrollTop = parseInt(savedPos, 10);
            }

            var active = nav.querySelector('[data-sidebar-active="true"]');
            if (active) {
                var navRect = nav.getBoundingClientRect();
                var activeRect = active.getBoundingClientRect();
                // Si el elemento no está completamente dentro del área visible del sidebar
                if (activeRect.top < navRect.top || activeRect.bottom > navRect.bottom) {
                    active.scrollIntoView({ block: 'center', behavior: 'instant' });
                    sessionStorage.setItem('sidebar_scroll_pos', nav.scrollTop);
                }
            }

            // Al hacer clic en cualquier link del sidebar, persistir el scroll actual
            nav.addEventListener('click', function (e) {
                if (e.target.closest('a')) {
                    sessionStorage.setItem('sidebar_scroll_pos', nav.scrollTop);
                }
            });
        }

        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', restoreSidebarScroll);
        } else {
            restoreSidebarScroll();
        }
    })();
</script>
