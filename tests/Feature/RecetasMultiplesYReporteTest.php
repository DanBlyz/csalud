<?php

use App\Livewire\Administracion\ReportesIndex;
use App\Livewire\Farmacia\DespachosIndex;
use App\Livewire\Proformas\ProformaDetalle;
use App\Models\ConsumoExtra;
use App\Models\Lote;
use App\Models\LoteSeccion;
use App\Models\MovimientoInventario;
use App\Models\Paciente;
use App\Models\Permiso;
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
    $this->rolAdmin = Rol::firstOrCreate(['nombre' => 'Admin'], ['descripcion' => 'Administrador Total']);
    $this->rolOperador = Rol::firstOrCreate(['nombre' => 'Farmacia'], ['descripcion' => 'Operador de Farmacia']);

    (new PermisoSeeder)->run();

    $this->sucursal = Sucursal::create([
        'nombre' => 'Sede Central',
        'ciudad' => 'La Paz',
        'direccion' => 'Av. Arce #123',
        'telefono' => '22112233',
        'estado' => true,
    ]);

    $this->seccion = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Farmacia Central',
        'es_almacen_principal' => true,
        'activo' => true,
    ]);

    $this->admin = User::factory()->create([
        'rol_id' => $this->rolAdmin->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);

    $this->paciente = Paciente::create([
        'nombres' => 'Roberto',
        'apellido_paterno' => 'Vargas',
        'apellido_materno' => 'Mamani',
        'cedula' => '8877665',
        'fecha_nacimiento' => '1988-03-20',
        'genero' => 'Masculino',
    ]);

    $this->proforma = Proforma::create([
        'sucursal_id' => $this->sucursal->id,
        'paciente_id' => $this->paciente->id,
        'tipo_atencion' => 'Internacion',
        'fecha_ingreso' => now(),
        'estado' => 'En Curso',
        'costo_total' => 0,
    ]);

    $this->productoA = Producto::create([
        'nombre' => 'Amoxicilina 500mg',
        'unidad_medida' => 'Cápsula',
        'ultimo_precio_venta' => 4.50,
    ]);

    $this->productoB = Producto::create([
        'nombre' => 'Omeprazol 20mg',
        'unidad_medida' => 'Cápsula',
        'ultimo_precio_venta' => 3.25,
    ]);

    $this->loteA = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->productoA->id,
        'codigo_lote' => 'LOT-AMOX-01',
        'cantidad_ingresada' => 50,
        'cantidad_actual' => 50,
        'fecha_vencimiento' => now()->addYear(),
        'precio_compra' => 2.00,
        'precio_venta' => 4.50,
    ]);
    LoteSeccion::updateOrCreate(
        ['lote_id' => $this->loteA->id, 'seccion_id' => $this->seccion->id],
        ['cantidad_actual' => 50]
    );

    $this->loteB = Lote::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->productoB->id,
        'codigo_lote' => 'LOT-OME-01',
        'cantidad_ingresada' => 50,
        'cantidad_actual' => 50,
        'fecha_vencimiento' => now()->addYear(),
        'precio_compra' => 1.50,
        'precio_venta' => 3.25,
    ]);
    LoteSeccion::updateOrCreate(
        ['lote_id' => $this->loteB->id, 'seccion_id' => $this->seccion->id],
        ['cantidad_actual' => 50]
    );
});

test('la vista pdf de receta incluye precio unitario por producto y totales calculados desde ultimo_precio_venta', function () {
    $this->actingAs($this->admin);

    $receta = Receta::create([
        'proforma_id' => $this->proforma->id,
        'user_id' => $this->admin->id,
        'activo' => true,
        'observaciones' => 'Tomar con agua',
    ]);

    RecetaDetalle::create([
        'receta_id' => $receta->id,
        'producto_id' => $this->productoA->id,
        'cantidad' => 4,
        'indicaciones' => '1 cada 8 horas',
        'despachado' => false,
    ]);

    RecetaDetalle::create([
        'receta_id' => $receta->id,
        'producto_id' => $this->productoB->id,
        'cantidad' => 2,
        'indicaciones' => '1 en ayunas',
        'despachado' => false,
    ]);

    // 4 * 4.50 = 18.00; 2 * 3.25 = 6.50; Total = 24.50
    $receta->load(['detalles.producto.marca', 'doctor.especialidad']);
    $this->proforma->load(['paciente.institucion', 'sucursal']);

    $html = view('pdf.proforma-receta', [
        'proforma' => $this->proforma,
        'receta' => $receta,
        'fechaEmision' => now()->format('d/m/Y H:i'),
    ])->render();

    expect($html)
        ->toContain('Precio Unit.')
        ->toContain('Total')
        ->toContain('Bs. 4.50')
        ->toContain('Bs. 18.00')
        ->toContain('Bs. 3.25')
        ->toContain('Bs. 6.50')
        ->toContain('Bs. 24.50');

    $response = $this->get(route('proformas.pdf.receta', [$this->proforma->id, $receta->id]));
    $response->assertStatus(200);
    $response->assertHeader('content-type', 'application/pdf');
});

test('multiples recetas permanecen activas y despachables en ProformaDetalle y DespachosIndex hasta completar el 100% de su despacho', function () {
    $this->actingAs($this->admin);

    $receta1 = Receta::create([
        'proforma_id' => $this->proforma->id,
        'user_id' => $this->admin->id,
        'activo' => true,
        'observaciones' => 'Primera receta',
    ]);
    $det1 = RecetaDetalle::create([
        'receta_id' => $receta1->id,
        'producto_id' => $this->productoA->id,
        'cantidad' => 4,
        'indicaciones' => '1 cada 8 horas',
        'despachado' => false,
    ]);

    $receta2 = Receta::create([
        'proforma_id' => $this->proforma->id,
        'user_id' => $this->admin->id,
        'activo' => true,
        'observaciones' => 'Segunda receta complementaria',
    ]);
    $det2 = RecetaDetalle::create([
        'receta_id' => $receta2->id,
        'producto_id' => $this->productoB->id,
        'cantidad' => 2,
        'indicaciones' => '1 cada 12 horas',
        'despachado' => false,
    ]);

    // Ambas recetas permanecen activas simultáneamente
    expect($receta1->fresh()->activo)->toBeTrue();
    expect($receta2->fresh()->activo)->toBeTrue();

    // Ambas se ven como activas en ProformaDetalle y en DespachosIndex
    Livewire::test(ProformaDetalle::class, ['proforma' => $this->proforma])
        ->call('cambiarTab', 'recetas')
        ->assertSee("Receta Médica Activa #{$receta1->id}")
        ->assertSee("Receta Médica Activa #{$receta2->id}");

    Livewire::test(DespachosIndex::class)
        ->assertSee('#'.$receta1->id)
        ->assertSee('#'.$receta2->id);

    // Despacho parcial de Receta 1 (2 de 4): sigue activa
    Livewire::test(DespachosIndex::class)
        ->call('abrirModalDespacho', $receta1->id)
        ->set("despachosItems.{$det1->id}.cantidad_despachar", 2)
        ->call('procesarDespacho')
        ->assertDispatched('swal');

    expect($det1->fresh()->despachado)->toBeFalse();
    expect($receta1->fresh()->activo)->toBeTrue();

    // Despacho restante de Receta 1 (2 de 4 -> 4/4): se completa y pasa a activo = false, mientras Receta 2 sigue activa
    Livewire::test(DespachosIndex::class)
        ->call('abrirModalDespacho', $receta1->id)
        ->set("despachosItems.{$det1->id}.cantidad_despachar", 2)
        ->call('procesarDespacho')
        ->assertDispatched('swal');

    expect($det1->fresh()->despachado)->toBeTrue();
    expect($receta1->fresh()->activo)->toBeFalse();
    expect($receta2->fresh()->activo)->toBeTrue();

    // En DespachosIndex filtro 'pendientes' solo queda Receta 2; en filtro 'completadas' aparece Receta 1
    Livewire::test(DespachosIndex::class)
        ->set('filtroEstadoDespacho', 'pendientes')
        ->assertDontSee("Rec. #{$receta1->id}")
        ->assertSee('#'.$receta2->id)
        ->set('filtroEstadoDespacho', 'completadas')
        ->assertSee('#'.$receta1->id);
});

test('pestana de recetas en ReportesIndex respeta permiso granular reportes.recetas.ver, permite buscar y abrir detalle e imprimir PDF', function () {
    $permisoRecetas = Permiso::find(104);
    expect($permisoRecetas)->not->toBeNull();
    expect($permisoRecetas->nombre)->toBe('reportes.recetas.ver');
    expect($permisoRecetas->modulo)->toBe('Administración y Sistema');

    $receta = Receta::create([
        'proforma_id' => $this->proforma->id,
        'user_id' => $this->admin->id,
        'activo' => true,
        'observaciones' => 'Receta buscable en reportes',
    ]);
    RecetaDetalle::create([
        'receta_id' => $receta->id,
        'producto_id' => $this->productoA->id,
        'cantidad' => 3,
        'indicaciones' => '1 cada 8 horas',
        'despachado' => false,
    ]);

    // Usuario con SOLO permiso reportes.recetas.ver puede entrar a /administracion/reportes y ver únicamente esta pestaña
    $usuarioSoloRecetas = User::factory()->create([
        'rol_id' => $this->rolOperador->id,
        'sucursal_id' => $this->sucursal->id,
        'activo' => true,
    ]);
    $usuarioSoloRecetas->permisos()->sync([104]);

    $this->actingAs($usuarioSoloRecetas);
    $this->get(route('administracion.reportes'))->assertStatus(200);

    // Al montar, selecciona automáticamente 'recetas' como primera pestaña permitida
    Livewire::test(ReportesIndex::class)
        ->assertSet('reporteActivo', 'recetas')
        ->assertSee('Listado y Buscador General de Recetas Médicas')
        ->assertSee('Roberto Vargas Mamani')
        ->assertSee('Bs. 13.50')
        // No puede cambiar a kardex sin permiso
        ->call('cambiarTipoReporte', 'kardex')
        ->assertSet('reporteActivo', 'recetas')
        // Buscar por paciente (una palabra y nombre completo)
        ->set('rec_search', 'Vargas')
        ->assertSee('Roberto Vargas Mamani')
        ->set('rec_search', 'Roberto Mamani')
        ->assertSee('Roberto Vargas Mamani')
        // Buscar por número de proforma
        ->set('rec_search', (string) $this->proforma->id)
        ->assertSee('Roberto Vargas Mamani')
        // Buscar por número de receta
        ->set('rec_search', '#'.$receta->id)
        ->assertSee('Roberto Vargas Mamani')
        // Buscar inexistente
        ->set('rec_search', 'INEXISTENTE-99999')
        ->assertDontSee('Roberto Vargas Mamani')
        ->set('rec_search', '')
        // Abrir modal de detalle de receta
        ->call('abrirModalVerReceta', $receta->id)
        ->assertSet('modalVerRecetaOpen', true)
        ->assertSee('Amoxicilina 500mg')
        ->assertSee('Bs. 4.50')
        ->assertSee('Bs. 13.50');

    // Imprimir PDF desde el enlace de la receta
    $this->get(route('proformas.pdf.receta', [$this->proforma->id, $receta->id]))
        ->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');
});

test('el pdf de detalle de proforma muestra la columna Area para medicamentos despachados e insumos extras', function () {
    $this->actingAs($this->admin);

    $seccionEnfermeria = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Enfermería',
        'es_almacen_principal' => false,
        'activo' => true,
    ]);

    $seccionQuirofano = Seccion::create([
        'sucursal_id' => $this->sucursal->id,
        'nombre' => 'Quirófano',
        'es_almacen_principal' => false,
        'activo' => true,
    ]);

    $receta = Receta::create([
        'proforma_id' => $this->proforma->id,
        'user_id' => $this->admin->id,
        'activo' => true,
    ]);

    // 1. Despacho de medicamento desde Farmacia Central
    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->productoA->id,
        'lote_id' => $this->loteA->id,
        'cantidad' => 2,
        'tipo_movimiento' => 'Salida Receta',
        'receta_id' => $receta->id,
        'proforma_id' => $this->proforma->id,
        'seccion_origen_id' => $this->seccion->id,
        'user_id' => $this->admin->id,
    ]);

    // 2. Consumo extra con etiqueta [Enfermería]
    $consumoEnf = ConsumoExtra::create([
        'proforma_id' => $this->proforma->id,
        'producto_id' => $this->productoB->id,
        'cantidad' => 1,
        'precio_unitario' => 3.25,
        'user_id' => $this->admin->id,
        'observaciones' => '[Enfermería] Colocación de vía',
    ]);

    // 3. Consumo extra resuelto mediante MovimientoInventario (Quirófano) sin corchetes en observaciones
    MovimientoInventario::create([
        'sucursal_id' => $this->sucursal->id,
        'producto_id' => $this->productoA->id,
        'lote_id' => $this->loteA->id,
        'cantidad' => 1,
        'tipo_movimiento' => 'Consumo Extra',
        'proforma_id' => $this->proforma->id,
        'seccion_origen_id' => $seccionQuirofano->id,
        'user_id' => $this->admin->id,
    ]);
    $consumoQuir = ConsumoExtra::create([
        'proforma_id' => $this->proforma->id,
        'producto_id' => $this->productoA->id,
        'cantidad' => 1,
        'precio_unitario' => 4.50,
        'user_id' => $this->admin->id,
        'observaciones' => 'Uso en sala operatoria',
    ]);

    $this->proforma->load([
        'paciente',
        'sucursal',
        'servicios.servicio.categoria',
        'consumosExtras.producto',
        'despachosFarmacia.producto',
        'despachosFarmacia.seccion',
        'movimientosInventario' => function ($query) {
            $query->whereIn('tipo_movimiento', ['Salida Receta', 'Salida Farmacia', 'Devolución', 'Devolucion'])
                ->with(['producto', 'lote', 'seccionOrigen', 'seccionDestino', 'despachoFarmacia.seccion'])
                ->orderBy('created_at', 'asc');
        },
    ]);

    $html = view('pdf.proforma-detalle', [
        'proforma' => $this->proforma,
        'areasConsumosExtras' => [
            $consumoEnf->id => $seccionEnfermeria->nombre,
            $consumoQuir->id => $seccionQuirofano->nombre,
        ],
        'fechaEmision' => now()->format('d/m/Y H:i'),
    ])->render();

    expect($html)
        ->toContain('Área')
        ->toContain('Farmacia Central')
        ->toContain('Enfermería')
        ->toContain('Quirófano');

    $this->get(route('proformas.pdf.detalle', $this->proforma->id))
        ->assertStatus(200)
        ->assertHeader('content-type', 'application/pdf');
});
