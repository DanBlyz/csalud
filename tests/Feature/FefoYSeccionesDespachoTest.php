<?php

use App\Livewire\Farmacia\DespachosIndex;
use App\Livewire\Proformas\ProformaDetalle;
use App\Models\ConsumoExtra;
use App\Models\DespachoFarmacia;
use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Paciente;
use App\Models\Producto;
use App\Models\Proforma;
use App\Models\Receta;
use App\Models\RecetaDetalle;
use App\Models\Rol;
use App\Models\Seccion;
use App\Models\Sucursal;
use App\Models\User;
use Database\Seeders\PermisoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $rolAdmin = Rol::firstOrCreate(['nombre' => 'Admin'], ['descripcion' => 'Administrador Total']);
    (new PermisoSeeder)->run();

    $this->sucursal = Sucursal::create([
        'nombre' => 'Sede Central',
        'ciudad' => 'La Paz',
        'direccion' => 'Av. Principal #100',
        'telefono' => '22001122',
        'estado' => true,
    ]);

    $this->seccionFarmacia = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'FARMACIA Central',
        'es_almacen_principal' => true,
        'activo' => true,
    ]);

    $this->seccionEmergencia = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Emergencia',
        'es_almacen_principal' => false,
        'activo' => true,
    ]);

    $this->seccionEnfermeria = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Enfermeria',
        'es_almacen_principal' => false,
        'activo' => true,
    ]);

    $this->admin = User::factory()->create([
        'rol_id' => $rolAdmin->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);

    $this->paciente = Paciente::create([
        'nombres' => 'Lucia',
        'apellido_paterno' => 'Torrez',
        'apellido_materno' => 'Quispe',
        'cedula' => '9988776',
        'fecha_nacimiento' => '1993-07-12',
        'genero' => 'Femenino',
    ]);

    $this->proforma = Proforma::create([
        'sucursal_id' => $this->sucursal->id,
        'paciente_id' => $this->paciente->id,
        'tipo_atencion' => 'Internacion',
        'fecha_ingreso' => now(),
        'estado' => 'En Curso',
        'costo_total' => 0,
    ]);

    $this->medicamento = Producto::create([
        'nombre' => 'Ceftriaxona 1g',
        'unidad_medida' => 'Frasco',
        'ultimo_precio_venta' => 20.00,
    ]);

    $this->insumo = Producto::create([
        'nombre' => 'Jeringa 5ml',
        'unidad_medida' => 'Unidad',
        'ultimo_precio_venta' => 5.00,
    ]);
});

test('ProformaDetalle excluye Farmacia principal, selecciona Emergencia por defecto y bloquea descargas desde Farmacia', function () {
    $this->actingAs($this->admin);

    // Stock únicamente en Farmacia principal
    $loteFarmacia = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->insumo->id,
        'codigo_lote' => 'LOT-FAR-01',
        'cantidad_ingresada' => 10,
        'cantidad_actual' => 10,
        'fecha_vencimiento' => now()->addMonths(6),
        'precio_compra' => 2.00,
        'precio_venta' => 5.00,
    ]);

    // Modal Consumos Extras: selecciona Emergencia por defecto y no muestra FARMACIA Central
    Livewire::test(ProformaDetalle::class, ['proforma' => $this->proforma])
        ->call('abrirModalConsumo')
        ->assertSet('consumo_seccion_id', $this->seccionEmergencia->id)
        ->assertSee('Emergencia')
        ->assertSee('Enfermeria')
        ->assertDontSee('FARMACIA Central')
        // Intentar forzar consumo desde FARMACIA Central debe ser rechazado
        ->set('consumo_seccion_id', $this->seccionFarmacia->id)
        ->set('consumo_producto_id', $this->insumo->id)
        ->set('consumo_cantidad', 2)
        ->set('consumo_precio_unitario', '5.00')
        ->call('agregarConsumoACola')
        ->assertCount('cola_consumos', 0)
        ->assertDispatched('swal');

    // Modal Despacho Directo: selecciona Emergencia por defecto y no muestra FARMACIA Central
    Livewire::test(ProformaDetalle::class, ['proforma' => $this->proforma])
        ->call('abrirModalDespacho')
        ->assertSet('despacho_seccion_defecto_id', $this->seccionEmergencia->id)
        ->assertSet('despacho_extra_seccion_id', $this->seccionEmergencia->id)
        ->assertSee('Emergencia')
        ->assertSee('Enfermeria')
        ->assertDontSee('FARMACIA Central');

    expect($loteFarmacia->fresh()->cantidad_actual)->toBe(10);
});

test('ProformaDetalle despacha multi-lote FEFO automaticamente (2 + 8 = 10, despacha 5) desde Emergencia en receta y extra', function () {
    $this->actingAs($this->admin);

    // 2 lotes de medicamento en Emergencia: Lote 1 (2u, vence en 30d) y Lote 2 (8u, vence en 180d) -> Total 10u
    $loteMed1 = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->medicamento->id,
        'codigo_lote' => 'MED-FEFO-1',
        'cantidad_ingresada' => 2,
        'cantidad_actual' => 2,
        'fecha_vencimiento' => now()->addDays(30),
        'precio_compra' => 10.00,
        'precio_venta' => 20.00,
    ]);
    $loteMed1->transferirASeccion($this->seccionFarmacia->id, $this->seccionEmergencia->id, 2, 'Dotación Emergencia', $this->admin->id);

    $loteMed2 = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->medicamento->id,
        'codigo_lote' => 'MED-FEFO-2',
        'cantidad_ingresada' => 8,
        'cantidad_actual' => 8,
        'fecha_vencimiento' => now()->addDays(180),
        'precio_compra' => 10.00,
        'precio_venta' => 20.00,
    ]);
    $loteMed2->transferirASeccion($this->seccionFarmacia->id, $this->seccionEmergencia->id, 8, 'Dotación Emergencia', $this->admin->id);

    // 2 lotes de insumo en Emergencia: 2u + 8u = 10u
    $loteIns1 = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->insumo->id,
        'codigo_lote' => 'INS-FEFO-1',
        'cantidad_ingresada' => 2,
        'cantidad_actual' => 2,
        'fecha_vencimiento' => now()->addDays(20),
        'precio_compra' => 2.00,
        'precio_venta' => 5.00,
    ]);
    $loteIns1->transferirASeccion($this->seccionFarmacia->id, $this->seccionEmergencia->id, 2, 'Dotación Emergencia', $this->admin->id);

    $loteIns2 = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->insumo->id,
        'codigo_lote' => 'INS-FEFO-2',
        'cantidad_ingresada' => 8,
        'cantidad_actual' => 8,
        'fecha_vencimiento' => now()->addDays(150),
        'precio_compra' => 2.00,
        'precio_venta' => 5.00,
    ]);
    $loteIns2->transferirASeccion($this->seccionFarmacia->id, $this->seccionEmergencia->id, 8, 'Dotación Emergencia', $this->admin->id);

    $receta = Receta::create([
        'proforma_id' => $this->proforma->id,
        'user_id' => $this->admin->id,
        'activo' => true,
    ]);
    $det = RecetaDetalle::create([
        'receta_id' => $receta->id,
        'producto_id' => $this->medicamento->id,
        'cantidad' => 5,
        'indicaciones' => '1 cada 8 horas',
        'despachado' => false,
    ]);

    Livewire::test(ProformaDetalle::class, ['proforma' => $this->proforma])
        ->call('abrirModalDespacho')
        ->assertSet("despachosItems.{$det->id}.seccion_id", $this->seccionEmergencia->id)
        ->assertSet("despachosItems.{$det->id}.stock_disponible", 10)
        ->assertSet("despachosItems.{$det->id}.cantidad_lotes", 2)
        // Despachar 5 unidades superando el stock del primer lote (2) usando FEFO multi-lote
        ->set("despachosItems.{$det->id}.cantidad_despachar", 5)
        // Agregar 5 insumos extras en Emergencia superando el primer lote (2)
        ->call('seleccionarDespachoExtraProducto', $this->insumo->id)
        ->set('despacho_extra_cantidad', 5)
        ->set('despacho_extra_observaciones', 'Aplicaciones de emergencia')
        ->call('agregarDespachoExtraItem')
        ->assertCount('despachosExtrasItems', 1)
        ->call('procesarDespacho')
        ->assertSet('modalDespachoProformaOpen', false)
        ->assertDispatched('swal');

    // Verificar descuento FEFO exacto: Lote 1 (2 -> 0) y Lote 2 (8 -> 5) en ambos productos
    expect($loteMed1->fresh()->stockEnSeccion($this->seccionEmergencia->id))->toBe(0);
    expect($loteMed2->fresh()->stockEnSeccion($this->seccionEmergencia->id))->toBe(5);
    expect($loteIns1->fresh()->stockEnSeccion($this->seccionEmergencia->id))->toBe(0);
    expect($loteIns2->fresh()->stockEnSeccion($this->seccionEmergencia->id))->toBe(5);

    // Verificar DespachoFarmacia (2 registros FEFO: 2u + 3u = 5u a Bs. 20) y ConsumoExtra (5u a Bs. 5)
    $despachos = DespachoFarmacia::where('proforma_id', $this->proforma->id)->orderBy('id')->get();
    expect($despachos)->toHaveCount(2);
    expect($despachos[0]->lote_id)->toBe($loteMed1->id);
    expect($despachos[0]->cantidad)->toBe(2);
    expect($despachos[1]->lote_id)->toBe($loteMed2->id);
    expect($despachos[1]->cantidad)->toBe(3);

    expect(ConsumoExtra::where('proforma_id', $this->proforma->id)->first()?->cantidad)->toBe(5);
    expect($det->fresh()->despachado)->toBeTrue();
    expect($receta->fresh()->activo)->toBeFalse();

    // Total proforma: (5 * 20) + (5 * 5) = 125.00
    expect((float) $this->proforma->fresh()->costo_total)->toBe(125.00);
});

test('DespachosIndex selecciona Farmacia por defecto, permite cambiar de area y despacha multi-lote FEFO automaticamente', function () {
    $this->actingAs($this->admin);

    // 2 lotes en FARMACIA Central: 2u (vence primero) + 8u (vence después) = 10u
    $loteMed1 = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->medicamento->id,
        'codigo_lote' => 'FAR-MED-1',
        'cantidad_ingresada' => 2,
        'cantidad_actual' => 2,
        'fecha_vencimiento' => now()->addDays(25),
        'precio_compra' => 10.00,
        'precio_venta' => 20.00,
    ]);
    $loteMed2 = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->medicamento->id,
        'codigo_lote' => 'FAR-MED-2',
        'cantidad_ingresada' => 8,
        'cantidad_actual' => 8,
        'fecha_vencimiento' => now()->addDays(120),
        'precio_compra' => 10.00,
        'precio_venta' => 20.00,
    ]);

    // 2 lotes de insumo en FARMACIA Central: 2u + 8u = 10u
    $loteIns1 = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->insumo->id,
        'codigo_lote' => 'FAR-INS-1',
        'cantidad_ingresada' => 2,
        'cantidad_actual' => 2,
        'fecha_vencimiento' => now()->addDays(15),
        'precio_compra' => 2.00,
        'precio_venta' => 5.00,
    ]);
    $loteIns2 = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->insumo->id,
        'codigo_lote' => 'FAR-INS-2',
        'cantidad_ingresada' => 8,
        'cantidad_actual' => 8,
        'fecha_vencimiento' => now()->addDays(90),
        'precio_compra' => 2.00,
        'precio_venta' => 5.00,
    ]);

    $receta = Receta::create([
        'proforma_id' => $this->proforma->id,
        'user_id' => $this->admin->id,
        'activo' => true,
    ]);
    $det = RecetaDetalle::create([
        'receta_id' => $receta->id,
        'producto_id' => $this->medicamento->id,
        'cantidad' => 5,
        'indicaciones' => '1 cada 12 horas',
        'despachado' => false,
    ]);

    // 1. Modal de despacho directo de insumos extras: Farmacia por defecto
    Livewire::test(DespachosIndex::class)
        ->call('abrirModalDespachoExtraDirecto')
        ->call('seleccionarProformaExtraDirecto', $this->proforma->id)
        ->assertSet('extra_directo_seccion_id', $this->seccionFarmacia->id);

    // 2. Modal de despacho de receta: Farmacia por defecto, muestra todas las secciones, despacha 5u (2 + 3) de receta y 5u (2 + 3) de extra
    Livewire::test(DespachosIndex::class)
        ->call('abrirModalDespacho', $receta->id)
        ->assertSet('seccion_defecto_id', $this->seccionFarmacia->id)
        ->assertSet('extra_seccion_id', $this->seccionFarmacia->id)
        ->assertSet("despachosItems.{$det->id}.seccion_id", $this->seccionFarmacia->id)
        ->assertSet("despachosItems.{$det->id}.stock_disponible", 10)
        ->assertSee('FARMACIA Central')
        ->assertSee('Emergencia')
        ->set("despachosItems.{$det->id}.cantidad_despachar", 5)
        ->call('seleccionarProductoExtra', $this->insumo->id)
        ->set('extra_cantidad', 5)
        ->call('agregarItemExtra')
        ->assertCount('extrasItems', 1)
        ->call('procesarDespacho')
        ->assertSet('modalDespachoOpen', false)
        ->assertDispatched('swal');

    expect($loteMed1->fresh()->stockEnSeccion($this->seccionFarmacia->id))->toBe(0);
    expect($loteMed2->fresh()->stockEnSeccion($this->seccionFarmacia->id))->toBe(5);
    expect($loteIns1->fresh()->stockEnSeccion($this->seccionFarmacia->id))->toBe(0);
    expect($loteIns2->fresh()->stockEnSeccion($this->seccionFarmacia->id))->toBe(5);

    expect(MovimientoInventario::where('proforma_id', $this->proforma->id)->where('tipo_movimiento', 'Salida Receta')->count())->toBe(2);
    expect(MovimientoInventario::where('proforma_id', $this->proforma->id)->where('tipo_movimiento', 'Consumo Extra')->count())->toBe(2);
    expect($det->fresh()->despachado)->toBeTrue();
    expect($receta->fresh()->activo)->toBeFalse();
    expect((float) $this->proforma->fresh()->costo_total)->toBe(125.00);
});
