<?php

use App\Livewire\Administracion\ReportesIndex;
use App\Models\Lote;
use App\Models\LoteSeccion;
use App\Models\Marca;
use App\Models\MovimientoInventario;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Seccion;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\ReporteMovimientosService;
use Carbon\Carbon;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->rolAdmin = Rol::firstOrCreate(
        ['nombre' => 'Admin'],
        ['descripcion' => 'Administrador Total']
    );

    $this->rolUsuario = Rol::firstOrCreate(
        ['nombre' => 'Personal'],
        ['descripcion' => 'Personal Clínico']
    );

    DB::table('permisos')->insertOrIgnore([
        'id' => 1,
        'nombre' => 'gestion-usuarios',
        'descripcion' => 'Administración general del sistema',
        'created_at' => now(),
        'updated_at' => now(),
    ]);

    $this->sucursal = Sucursal::create([
        'nombre' => 'Sede Central',
        'ciudad' => 'La Paz',
        'direccion' => 'Av. 6 de Agosto #100',
        'telefono' => '22114455',
        'es_matriz' => true,
        'activo' => true,
    ]);

    $this->admin = User::factory()->create([
        'rol_id' => $this->rolAdmin->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);

    $this->usuarioSinPermiso = User::factory()->create([
        'rol_id' => $this->rolUsuario->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);

    $this->marca = Marca::create([
        'nombre' => 'Laboratorio Bagó',
        'descripcion' => 'Farmacéutica',
        'activo' => true,
    ]);

    $this->producto = Producto::create([
        'marca_id' => $this->marca->id,
        'nombre' => 'Paracetamol 500mg',
        'descripcion' => 'Analgésico y antipirético',
        'unidad_medida' => 'Caja x 20',
        'ultimo_precio_venta' => 15.00,
        'stock_minimo' => 10,
    ]);

    $this->lote = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'codigo_lote' => 'LOT-TEST-001',
        'cantidad_ingresada' => 100,
        'cantidad_actual' => 55,
        'fecha_vencimiento' => Carbon::now()->addYear()->toDateString(),
        'precio_compra' => 10.00,
        'precio_venta' => 15.00,
    ]);
});

test('usuario administrador puede acceder al centro de reportes', function () {
    $this->actingAs($this->admin);

    $response = $this->get(route('administracion.reportes'));

    $response->assertOk()
        ->assertSeeLivewire(ReportesIndex::class);
});

test('usuario sin permiso no puede acceder al centro de reportes', function () {
    $this->actingAs($this->usuarioSinPermiso);

    $response = $this->get(route('administracion.reportes'));

    $response->assertForbidden();
});

test('calcula correctamente el saldo inicial, movimientos y valorizaciones en el rango de fechas', function () {
    // 1. Movimiento previo a la fecha de inicio (Saldo Inicial)
    // 50 unidades de Entrada antes del 01 de Septiembre
    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'lote_id' => $this->lote->id,
        'cantidad' => 50,
        'tipo_movimiento' => 'Entrada Compra',
        'user_id' => $this->admin->id,
        'created_at' => Carbon::parse('2026-08-20 10:00:00'),
    ]);

    // 2. Movimientos dentro del período evaluado (01/09/2026 al 30/09/2026)
    // Salida de 15 unidades el 05 de Septiembre
    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'lote_id' => $this->lote->id,
        'cantidad' => 15,
        'tipo_movimiento' => 'Salida Receta',
        'user_id' => $this->admin->id,
        'created_at' => Carbon::parse('2026-09-05 14:00:00'),
    ]);

    // Entrada adicional de 20 unidades el 15 de Septiembre
    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'lote_id' => $this->lote->id,
        'cantidad' => 20,
        'tipo_movimiento' => 'Entrada Compra',
        'user_id' => $this->admin->id,
        'created_at' => Carbon::parse('2026-09-15 09:30:00'),
    ]);

    $service = new ReporteMovimientosService;
    $reporte = $service->generar(
        fechaInicio: '2026-09-01',
        fechaFin: '2026-09-30',
        productoId: $this->producto->id,
        sucursalId: $this->sucursal->id
    );

    expect($reporte['items'])->toHaveCount(1);
    $item = $reporte['items'][0];

    // Saldo Inicial = 50
    expect($item['saldo_inicial'])->toBe(50);
    // Entradas en el período = 20, Salidas en el período = 15
    expect($item['total_entradas'])->toBe(20)
        ->and($item['total_salidas'])->toBe(15);
    // Saldo Final = 50 + 20 - 15 = 55
    expect($item['saldo_final'])->toBe(55);

    // Precios: Compra 10.00, Venta 15.00
    expect($item['ultimo_precio_compra'])->toBe(10.0)
        ->and($item['ultimo_precio_venta'])->toBe(15.0);

    // Valorizaciones:
    // Compra: 55 * 10 = 550.00 Bs
    // Venta: 55 * 15 = 825.00 Bs
    expect($item['valor_total_compra'])->toBe(550.0)
        ->and($item['valor_total_venta'])->toBe(825.0);

    // Movimientos cronológicos
    expect($item['movimientos'])->toHaveCount(2);
    expect($item['movimientos'][0]['cantidad_salida'])->toBe(15)
        ->and($item['movimientos'][0]['saldo_acumulado'])->toBe(35); // 50 - 15 = 35
    expect($item['movimientos'][1]['cantidad_entrada'])->toBe(20)
        ->and($item['movimientos'][1]['saldo_acumulado'])->toBe(55); // 35 + 20 = 55
});

test('componente livewire previsualiza el reporte y responde a los filtros', function () {
    $this->actingAs($this->admin);

    // Crear movimiento
    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'lote_id' => $this->lote->id,
        'cantidad' => 30,
        'tipo_movimiento' => 'Entrada Compra',
        'user_id' => $this->admin->id,
        'created_at' => Carbon::now(),
    ]);

    Livewire::test(ReportesIndex::class)
        ->set('fecha_inicio', Carbon::now()->startOfMonth()->toDateString())
        ->set('fecha_fin', Carbon::now()->toDateString())
        ->set('producto_id', $this->producto->id)
        ->call('previsualizarReporte')
        ->assertSet('reporteGenerado', true)
        ->assertSee('Paracetamol 500mg')
        ->assertSee('LOT-TEST-001')
        ->assertSee('Previsualizar Reporte');
});

test('puede generar y descargar el pdf del kardex de movimientos', function () {
    $this->actingAs($this->admin);

    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'lote_id' => $this->lote->id,
        'cantidad' => 40,
        'tipo_movimiento' => 'Entrada Compra',
        'user_id' => $this->admin->id,
        'created_at' => Carbon::now(),
    ]);

    $response = $this->get(route('administracion.reportes.movimientos.pdf', [
        'fecha_inicio' => Carbon::now()->startOfMonth()->toDateString(),
        'fecha_fin' => Carbon::now()->toDateString(),
        'producto_id' => $this->producto->id,
    ]));

    $response->assertOk();
    $response->assertHeader('content-type', 'application/pdf');
});

test('reporte de movimientos incluye la columna de seccion de origen en el servicio, en la vista y en el pdf', function () {
    $this->actingAs($this->admin);

    $seccionQuirofano = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Quirófano Central',
        'activo' => true,
    ]);

    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'lote_id' => $this->lote->id,
        'cantidad' => 5,
        'tipo_movimiento' => 'Salida Receta',
        'seccion_origen_id' => $seccionQuirofano->id,
        'user_id' => $this->admin->id,
        'created_at' => Carbon::now(),
    ]);

    $service = new ReporteMovimientosService;
    $reporte = $service->generar(
        fechaInicio: Carbon::now()->startOfMonth()->toDateString(),
        fechaFin: Carbon::now()->toDateString(),
        productoId: $this->producto->id,
        sucursalId: $this->sucursal->id
    );

    expect($reporte['items'][0]['movimientos'][0]['seccion_nombre'])->toBe('Quirófano Central');

    Livewire::test(ReportesIndex::class)
        ->set('fecha_inicio', Carbon::now()->startOfMonth()->toDateString())
        ->set('fecha_fin', Carbon::now()->toDateString())
        ->set('producto_id', $this->producto->id)
        ->call('previsualizarReporte')
        ->assertSee('Área / Sección')
        ->assertSee('Quirófano Central');

    $response = $this->get(route('administracion.reportes.movimientos.pdf', [
        'fecha_inicio' => Carbon::now()->startOfMonth()->toDateString(),
        'fecha_fin' => Carbon::now()->toDateString(),
        'producto_id' => $this->producto->id,
    ]));

    $response->assertOk();
});

test('reporte de movimientos muestra el desglose de existencias por seccion y el total general tanto por producto como consolidado', function () {
    $this->actingAs($this->admin);

    $farmaciaCentral = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Farmacia Central',
        'es_almacen_principal' => true,
        'activo' => true,
    ]);

    $quirofano = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Quirófano',
        'es_almacen_principal' => false,
        'activo' => true,
    ]);

    // Asignar existencias al lote en lote_secciones: 25 en Farmacia Central y 15 en Quirófano = 40 total
    LoteSeccion::create([
        'lote_id' => $this->lote->id,
        'seccion_id' => $farmaciaCentral->id,
        'cantidad_actual' => 25,
    ]);

    LoteSeccion::create([
        'lote_id' => $this->lote->id,
        'seccion_id' => $quirofano->id,
        'cantidad_actual' => 15,
    ]);

    $service = new ReporteMovimientosService;
    $reporte = $service->generar(
        fechaInicio: Carbon::now()->startOfMonth()->toDateString(),
        fechaFin: Carbon::now()->toDateString(),
        productoId: $this->producto->id,
        sucursalId: $this->sucursal->id
    );

    $item = $reporte['items'][0];
    expect($item['total_stock_secciones'])->toBe(40);

    $seccionesNombres = collect($item['secciones_stock'])->pluck('cantidad', 'seccion_nombre');
    expect($seccionesNombres['Farmacia Central'])->toBe(25)
        ->and($seccionesNombres['Quirófano'])->toBe(15);

    expect($reporte['resumen_general']['stock_por_seccion']['Farmacia Central'])->toBe(25)
        ->and($reporte['resumen_general']['stock_por_seccion']['Quirófano'])->toBe(15);

    Livewire::test(ReportesIndex::class)
        ->set('fecha_inicio', Carbon::now()->startOfMonth()->toDateString())
        ->set('fecha_fin', Carbon::now()->toDateString())
        ->set('producto_id', $this->producto->id)
        ->call('previsualizarReporte')
        ->assertSee('Existencias por Sección')
        ->assertSee('Farmacia Central')
        ->assertSee('Quirófano')
        ->assertSee('Total Producto:');

    $response = $this->get(route('administracion.reportes.movimientos.pdf', [
        'fecha_inicio' => Carbon::now()->startOfMonth()->toDateString(),
        'fecha_fin' => Carbon::now()->toDateString(),
        'producto_id' => $this->producto->id,
    ]));

    $response->assertOk();
});

test('reporte de kardex muestra saldo inicial desglosado por seccion y registra tanto salida como ingreso en transferencias internas', function () {
    $this->actingAs($this->admin);

    $farmacia = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Farmacia Central',
        'es_almacen_principal' => true,
        'activo' => true,
    ]);

    $emergencias = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Emergencias',
        'es_almacen_principal' => false,
        'activo' => true,
    ]);

    // 1. Movimiento previo al rango: 50 a Farmacia y 20 a Emergencias
    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'lote_id' => $this->lote->id,
        'cantidad' => 50,
        'tipo_movimiento' => 'Entrada Compra',
        'seccion_destino_id' => $farmacia->id,
        'user_id' => $this->admin->id,
        'created_at' => Carbon::parse('2026-08-15 10:00:00'),
    ]);

    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'lote_id' => $this->lote->id,
        'cantidad' => 20,
        'tipo_movimiento' => 'Entrada Compra',
        'seccion_destino_id' => $emergencias->id,
        'user_id' => $this->admin->id,
        'created_at' => Carbon::parse('2026-08-20 10:00:00'),
    ]);

    // 2. Movimiento en el rango (Septiembre): Transferencia de 15 unidades de Farmacia a Emergencias
    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->producto->id,
        'lote_id' => $this->lote->id,
        'cantidad' => 15,
        'tipo_movimiento' => 'Transferencia Interna',
        'seccion_origen_id' => $farmacia->id,
        'seccion_destino_id' => $emergencias->id,
        'user_id' => $this->admin->id,
        'created_at' => Carbon::parse('2026-09-10 11:00:00'),
    ]);

    // Reflejar existencias físicas actuales en lote_secciones (35 en Farmacia, 35 en Emergencias = 70 total)
    $this->lote->update(['cantidad_actual' => 70]);
    LoteSeccion::create([
        'lote_id' => $this->lote->id,
        'seccion_id' => $farmacia->id,
        'cantidad_actual' => 35,
    ]);
    LoteSeccion::create([
        'lote_id' => $this->lote->id,
        'seccion_id' => $emergencias->id,
        'cantidad_actual' => 35,
    ]);

    $service = new ReporteMovimientosService;
    $reporte = $service->generar(
        fechaInicio: '2026-09-01',
        fechaFin: '2026-09-30',
        productoId: $this->producto->id,
        sucursalId: $this->sucursal->id
    );

    $item = $reporte['items'][0];

    // Saldo Inicial = 70 (50 en Farmacia + 20 en Emergencias)
    expect($item['saldo_inicial'])->toBe(70);
    $iniSecMap = collect($item['secciones_saldo_inicial'])->pluck('cantidad', 'seccion_nombre');
    expect($iniSecMap['Farmacia Central'])->toBe(50);
    expect($iniSecMap['Emergencias'])->toBe(20);

    // Movimientos del período: La transferencia debe generar DOS filas (Salida e Ingreso)
    expect($item['movimientos'])->toHaveCount(2);

    // Fila 1: Transferencia Salida de Farmacia Central
    expect($item['movimientos'][0]['tipo_movimiento'])->toBe('Transferencia (Salida)');
    expect($item['movimientos'][0]['seccion_nombre'])->toBe('Farmacia Central');
    expect($item['movimientos'][0]['cantidad_salida'])->toBe(15);
    expect($item['movimientos'][0]['cantidad_entrada'])->toBe(0);

    // Fila 2: Transferencia Ingreso a Emergencias
    expect($item['movimientos'][1]['tipo_movimiento'])->toBe('Transferencia (Ingreso)');
    expect($item['movimientos'][1]['seccion_nombre'])->toBe('Emergencias');
    expect($item['movimientos'][1]['cantidad_entrada'])->toBe(15);
    expect($item['movimientos'][1]['cantidad_salida'])->toBe(0);

    // El saldo acumulado final del producto no se altera por la transferencia interna
    expect($item['movimientos'][1]['saldo_acumulado'])->toBe(70);
    expect($item['saldo_final'])->toBe(70);
});

test('reporte consolida valorizaciones de compra y venta tomando en cuenta todas las secciones del producto', function () {
    $this->actingAs($this->admin);

    $central = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Farmacia Central',
        'es_almacen_principal' => true,
        'activo' => true,
    ]);

    $quirofano = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Quirófano',
        'es_almacen_principal' => false,
        'activo' => true,
    ]);

    // Asignar 30 en Central y 20 en Quirófano = 50 total en todas las secciones
    LoteSeccion::create([
        'lote_id' => $this->lote->id,
        'seccion_id' => $central->id,
        'cantidad_actual' => 30,
    ]);
    LoteSeccion::create([
        'lote_id' => $this->lote->id,
        'seccion_id' => $quirofano->id,
        'cantidad_actual' => 20,
    ]);

    $service = new ReporteMovimientosService;
    $reporte = $service->generar(
        fechaInicio: Carbon::now()->startOfMonth()->toDateString(),
        fechaFin: Carbon::now()->toDateString(),
        productoId: $this->producto->id,
        sucursalId: $this->sucursal->id
    );

    $item = $reporte['items'][0];
    expect($item['total_stock_secciones'])->toBe(50);
    expect($item['saldo_final'])->toBe(50);

    // Val. Compra: 50 * 10 = 500 Bs. (todas las secciones)
    // Val. Venta: 50 * 15 = 750 Bs. (todas las secciones)
    expect($item['valor_total_compra'])->toBe(500.0);
    expect($item['valor_total_venta'])->toBe(750.0);

    // Resumen General
    expect($reporte['resumen_general']['gran_total_saldo_final'])->toBe(50);
    expect($reporte['resumen_general']['gran_total_valor_compra'])->toBe(500.0);
    expect($reporte['resumen_general']['gran_total_valor_venta'])->toBe(750.0);
});

test('usuario con permiso solo de un reporte visualiza unicamente su pestana autorizada y bloquea los demas reportes', function () {
    $this->seed(PermisoSeeder::class);

    // Otorgar únicamente permiso de ver el reporte de Flujo de Caja (102)
    $this->usuarioSinPermiso->permisos()->sync([102]);
    $this->actingAs($this->usuarioSinPermiso);

    // Puede acceder a /administracion/reportes y el sidebar muestra Reportes pero no Personal y Usuarios
    $response = $this->get(route('administracion.reportes'));
    $response->assertOk()
        ->assertSee('Flujo Mensual de Caja (Excel)')
        ->assertDontSee('Kardex y Movimientos de Inventario')
        ->assertDontSee('Ingresos, Salidas y Habitaciones de Pacientes')
        ->assertDontSee('Planilla de Pacientes por Convenio (Excel)')
        ->assertDontSee('Resumen Anual de Ingresos y Gastos (Excel)')
        ->assertDontSee('<span class="ms-2">Personal y Usuarios</span>', false);

    // Al montar ReportesIndex selecciona automáticamente la pestaña autorizada (flujo_caja)
    Livewire::test(ReportesIndex::class)
        ->assertSet('reporteActivo', 'flujo_caja')
        ->call('cambiarTipoReporte', 'kardex')
        ->assertSet('reporteActivo', 'flujo_caja')
        ->assertDispatched('swal')
        ->call('previsualizarReporte')
        ->assertSet('reporteGenerado', false);

    // No puede exportar PDF de otro reporte ni Excel sin reportes.exportar
    $this->get(route('administracion.reportes.movimientos.pdf'))->assertForbidden();
    $this->get(route('administracion.reportes.flujo_caja.excel', ['mes' => 1, 'anio' => 2026]))->assertForbidden();
});

test('usuario con permiso especifico de reporte y reportes.exportar puede descargar su pdf pero no otros reportes', function () {
    $this->seed(PermisoSeeder::class);

    // Otorgar permiso de Kardex (99) + Exportar (21)
    $this->usuarioSinPermiso->permisos()->sync([99, 21]);
    $this->actingAs($this->usuarioSinPermiso);

    $this->get(route('administracion.reportes.movimientos.pdf', [
        'fecha_inicio' => Carbon::now()->startOfMonth()->toDateString(),
        'fecha_fin' => Carbon::now()->toDateString(),
        'producto_id' => $this->producto->id,
    ]))->assertOk();

    // No tiene permiso para reporte de pacientes (100) ni flujo de caja (102)
    $this->get(route('administracion.reportes.pacientes.pdf'))->assertForbidden();
    $this->get(route('administracion.reportes.flujo_caja.excel', ['mes' => 1, 'anio' => 2026]))->assertForbidden();
});

test('usuario con permiso de gestion de usuarios pero sin permisos de reportes recibe 403 en centro de reportes', function () {
    $this->seed(PermisoSeeder::class);

    // Solo permiso 11 (usuarios.crear), sin permisos de reportes
    $this->usuarioSinPermiso->permisos()->sync([11]);
    $this->actingAs($this->usuarioSinPermiso);

    $this->get(route('administracion.reportes'))->assertForbidden();
});
